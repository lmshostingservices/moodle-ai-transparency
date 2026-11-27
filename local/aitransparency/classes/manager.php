<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_aitransparency;

use stdClass;

/**
 * Core API: assessment AI settings, declarations, statements, undo and poll.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** Marker that wraps a statement written into an activity description. */
    const MARK_START = '<div class="aitransparency-statement" data-aitransparency="1">';
    /** End marker. */
    const MARK_END = '</div><!--/aitransparency-->';

    /** Item type for declarations made on an activity page (quizzes and other assessments): itemid is the cmid. */
    const ITEM_MODULE = 'module';

    /**
     * Module types treated as assessments.
     *
     * @return string[]
     */
    public static function assessment_modules(): array {
        $cfg = get_config('local_aitransparency', 'modules');
        if ($cfg === false || $cfg === null) {
            $cfg = 'assign,quiz,workshop';
        }
        return array_values(array_filter(array_map('trim', explode(',', (string)$cfg))));
    }

    /**
     * Is this module type an assessment?
     *
     * @param string $modname
     * @return bool
     */
    public static function is_assessment(string $modname): bool {
        return in_array($modname, self::assessment_modules(), true);
    }

    /**
     * Site default level for new assessments.
     *
     * @return string
     */
    public static function default_level(): string {
        $level = get_config('local_aitransparency', 'defaultlevel');
        return in_array($level, vocab::LEVELS, true) ? $level : 'restricted';
    }

    /**
     * New id for a batch of changes that can be undone together.
     *
     * @return string
     */
    public static function new_batchid(): string {
        return time() . '-' . random_string(12);
    }

    /**
     * Get the AI setting for an assessment.
     *
     * @param int $cmid
     * @return stdClass|null with allowed decoded to an array
     */
    public static function get_setting(int $cmid): ?stdClass {
        global $DB;
        $rec = $DB->get_record('local_aitransparency_setting', ['cmid' => $cmid]);
        if (!$rec) {
            return null;
        }
        $rec->allowed = json_decode((string)$rec->allowed, true) ?: [];
        return $rec;
    }

    /**
     * Create or update the AI setting for an assessment.
     *
     * @param int $courseid
     * @param int $cmid
     * @param array $fields level, allowed, markingmode, declrequired, evidencerequired, pollenabled, displaymode
     * @param string $batchid when set, the change is logged for undo
     * @return stdClass
     */
    public static function save_setting(int $courseid, int $cmid, array $fields, string $batchid = ''): stdClass {
        global $DB, $USER;
        $now = time();
        $old = $DB->get_record('local_aitransparency_setting', ['cmid' => $cmid]);
        $rec = $old ? clone($old) : (object)[
            'courseid' => $courseid,
            'cmid' => $cmid,
            'level' => self::default_level(),
            'allowed' => json_encode(vocab::default_allowed(self::default_level())),
            'markingmode' => 'none',
            'declrequired' => 1,
            'evidencerequired' => 1,
            'pollenabled' => (int)(get_config('local_aitransparency', 'polldefault') ?? 1),
            'displaymode' => get_config('local_aitransparency', 'displaymode') ?: 'banner',
            'timecreated' => $now,
        ];
        if (isset($fields['level']) && $fields['level'] !== $rec->level && !array_key_exists('allowed', $fields)) {
            // A level change resets allowed uses to that level's defaults.
            $fields['allowed'] = vocab::default_allowed($fields['level']);
        }
        foreach (['level', 'markingmode', 'displaymode'] as $f) {
            if (isset($fields[$f])) {
                $rec->$f = (string)$fields[$f];
            }
        }
        foreach (['declrequired', 'evidencerequired', 'pollenabled'] as $f) {
            if (isset($fields[$f])) {
                $rec->$f = (int)!empty($fields[$f]);
            }
        }
        if (array_key_exists('allowed', $fields)) {
            $allowed = array_values(array_intersect(vocab::PURPOSES, (array)$fields['allowed']));
            $rec->allowed = json_encode($allowed);
        }
        $rec->usermodified = $USER->id ?? 0;
        $rec->timemodified = $now;
        if ($old) {
            $DB->update_record('local_aitransparency_setting', $rec);
        } else {
            $rec->id = $DB->insert_record('local_aitransparency_setting', $rec);
        }
        if ($batchid !== '') {
            self::log_change($courseid, $cmid, $batchid, 'setting', $old ? json_encode($old) : null, json_encode($rec));
        }
        if ($rec->displaymode === 'written') {
            self::write_statement($cmid, $batchid);
        } else if ($old && $old->displaymode === 'written') {
            self::remove_statement($cmid, $batchid);
        }
        return self::get_setting($cmid);
    }

    /**
     * Record a change for the audit trail and undo.
     *
     * @param int $courseid
     * @param int $cmid
     * @param string $batchid
     * @param string $area setting, disclosure or a module text field name
     * @param string|null $old
     * @param string|null $new
     */
    public static function log_change(
        int $courseid,
        int $cmid,
        string $batchid,
        string $area,
        ?string $old,
        ?string $new
    ): void {
        global $DB, $USER;
        $DB->insert_record('local_aitransparency_change', (object)[
            'courseid' => $courseid, 'cmid' => $cmid, 'batchid' => $batchid, 'area' => $area,
            'oldvalue' => $old, 'newvalue' => $new, 'userid' => $USER->id ?? 0, 'reverted' => 0,
            'timecreated' => time(),
        ]);
    }

    /**
     * The latest batch of changes in a course that can still be undone.
     *
     * @param int $courseid
     * @return stdClass|null batchid, count, timecreated
     */
    public static function last_batch(int $courseid): ?stdClass {
        global $DB;
        $sql = "SELECT batchid, COUNT(DISTINCT cmid) AS items, MAX(timecreated) AS timecreated
                   FROM {local_aitransparency_change}
                  WHERE courseid = :courseid AND reverted = 0
               GROUP BY batchid
               ORDER BY MAX(id) DESC";
        $recs = $DB->get_records_sql($sql, ['courseid' => $courseid], 0, 1);
        return $recs ? reset($recs) : null;
    }

    /**
     * Undo one batch of changes, newest first.
     *
     * @param int $courseid
     * @param string $batchid
     * @return int number of assessments restored
     */
    public static function undo_batch(int $courseid, string $batchid): int {
        global $DB;
        $changes = $DB->get_records(
            'local_aitransparency_change',
            ['courseid' => $courseid, 'batchid' => $batchid, 'reverted' => 0],
            'id DESC'
        );
        $cmids = [];
        foreach ($changes as $c) {
            if ($c->area === 'setting') {
                if ($c->oldvalue === null) {
                    $DB->delete_records('local_aitransparency_setting', ['cmid' => $c->cmid]);
                } else {
                    $old = json_decode($c->oldvalue);
                    $current = $DB->get_record('local_aitransparency_setting', ['cmid' => $c->cmid]);
                    if ($current) {
                        $old->id = $current->id;
                        $DB->update_record('local_aitransparency_setting', $old);
                    }
                }
            } else if ($c->area === 'disclosure') {
                self::delete_teacher_decl((int)$c->cmid);
                if ($c->oldvalue !== null) {
                    $old = json_decode($c->oldvalue, true);
                    $uses = $old['uses'] ?? [];
                    unset($old['uses'], $old['id']);
                    $declid = $DB->insert_record('local_aitransparency_decl', (object)$old);
                    foreach ($uses as $u) {
                        unset($u['id']);
                        $u['declid'] = $declid;
                        $DB->insert_record('local_aitransparency_use', (object)$u);
                    }
                }
            } else {
                self::set_module_text((int)$c->cmid, $c->area, (string)$c->oldvalue);
            }
            $DB->set_field('local_aitransparency_change', 'reverted', 1, ['id' => $c->id]);
            // Reopen suggestions for this assessment so the course page shows them again.
            $DB->delete_records_select('local_aitransparency_sugg', 'cmid = ? AND ' .
                $DB->sql_like('type', '?', true, true, true), [$c->cmid, smart::TYPE_PREFIX . '%']);
            $cmids[$c->cmid] = true;
        }
        rebuild_course_cache($courseid, true);
        return count($cmids);
    }

    /**
     * Text fields that hold assessment instructions for a module type.
     *
     * @param string $modname
     * @return string[]
     */
    public static function text_fields(string $modname): array {
        $fields = ['intro'];
        if ($modname === 'assign') {
            $fields[] = 'activity';
        } else if ($modname === 'workshop') {
            $fields[] = 'instructauthors';
        }
        return $fields;
    }

    /**
     * Read the instruction texts of an assessment.
     *
     * @param \cm_info|stdClass $cm with modname and instance
     * @return array field => text
     */
    public static function module_texts($cm): array {
        global $DB;
        $fields = self::text_fields($cm->modname);
        $columns = $DB->get_columns($cm->modname);
        $fields = array_values(array_filter($fields, fn($f) => isset($columns[$f])));
        if (!$fields) {
            return [];
        }
        $rec = $DB->get_record($cm->modname, ['id' => $cm->instance], implode(',', $fields));
        $out = [];
        foreach ($fields as $f) {
            $out[$f] = (string)($rec->$f ?? '');
        }
        return $out;
    }

    /**
     * Update one instruction text field of an assessment.
     *
     * @param int $cmid
     * @param string $field
     * @param string $text
     */
    protected static function set_module_text(int $cmid, string $field, string $text): void {
        global $DB;
        $cm = get_coursemodule_from_id('', $cmid, 0, false, IGNORE_MISSING);
        if (!$cm || !in_array($field, self::text_fields($cm->modname), true)) {
            return;
        }
        $DB->set_field($cm->modname, $field, $text, ['id' => $cm->instance]);
        $DB->set_field($cm->modname, 'timemodified', time(), ['id' => $cm->instance]);
    }

    /**
     * Write (or refresh) the UC statement into the activity description.
     *
     * @param int $cmid
     * @param string $batchid
     */
    public static function write_statement(int $cmid, string $batchid = ''): void {
        $cm = get_coursemodule_from_id('', $cmid, 0, false, IGNORE_MISSING);
        $setting = self::get_setting($cmid);
        if (!$cm || !$setting) {
            return;
        }
        $texts = self::module_texts($cm);
        $old = $texts['intro'] ?? '';
        $statement = self::MARK_START . self::statement_html($setting, self::get_teacher_decl($cmid)) . self::MARK_END;
        $new = self::strip_statement($old);
        $new = $statement . $new;
        if ($new === $old) {
            return;
        }
        self::set_module_text($cmid, 'intro', $new);
        if ($batchid !== '') {
            self::log_change((int)$cm->course, $cmid, $batchid, 'intro', $old, $new);
        }
        rebuild_course_cache((int)$cm->course, true);
    }

    /**
     * Remove a written statement from the activity description.
     *
     * @param int $cmid
     * @param string $batchid
     */
    public static function remove_statement(int $cmid, string $batchid = ''): void {
        $cm = get_coursemodule_from_id('', $cmid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            return;
        }
        $old = self::module_texts($cm)['intro'] ?? '';
        $new = self::strip_statement($old);
        if ($new !== $old) {
            self::set_module_text($cmid, 'intro', $new);
            if ($batchid !== '') {
                self::log_change((int)$cm->course, $cmid, $batchid, 'intro', $old, $new);
            }
            rebuild_course_cache((int)$cm->course, true);
        }
    }

    /**
     * Remove the plugin's own statement from a text.
     *
     * @param string $text
     * @return string
     */
    public static function strip_statement(string $text): string {
        $start = preg_quote(self::MARK_START, '~');
        $end = preg_quote(self::MARK_END, '~');
        return preg_replace('~' . $start . '.*?' . $end . '~s', '', $text);
    }

    /**
     * Does a text already carry the plugin's statement?
     *
     * @param string $text
     * @return bool
     */
    public static function has_statement(string $text): bool {
        return strpos($text, 'data-aitransparency="1"') !== false;
    }

    /**
     * Plain-language sentences for the level and allowed uses.
     *
     * @param stdClass $setting
     * @return array [allowed labels, not allowed labels]
     */
    public static function allowed_lists(stdClass $setting): array {
        $allowed = [];
        $notallowed = [];
        foreach (vocab::PURPOSES as $p) {
            $label = get_string('purpose_' . $p, 'local_aitransparency');
            if (in_array($p, $setting->allowed, true)) {
                $allowed[] = $label;
            } else {
                $notallowed[] = $label;
            }
        }
        return [$allowed, $notallowed];
    }

    /**
     * HTML for the UC statement (used when written into the description).
     *
     * @param stdClass $setting
     * @param stdClass|null $teacherdecl
     * @return string
     */
    public static function statement_html(stdClass $setting, ?stdClass $teacherdecl): string {
        [$allowed, $notallowed] = self::allowed_lists($setting);
        $html = '<p><strong>' . get_string(
            'statement_heading',
            'local_aitransparency',
            get_string('level_' . $setting->level, 'local_aitransparency')
        ) . '</strong> ' .
            get_string('leveldesc_' . $setting->level, 'local_aitransparency') . '</p>';
        if ($setting->level !== 'permitted') {
            $html .= '<p>' . get_string('allowed', 'local_aitransparency') . ': ' . s(implode(', ', $allowed)) . '.</p>';
        }
        $sentences = self::teacher_sentences($teacherdecl, $setting);
        if ($sentences) {
            $html .= '<p>' . s(implode(' ', $sentences)) . '</p>';
        }
        if ($setting->declrequired) {
            $html .= '<p>' . get_string('statement_declare', 'local_aitransparency') . '</p>';
        }
        return $html;
    }

    /**
     * The teacher's declaration for an assessment, with its records.
     *
     * @param int $cmid
     * @return stdClass|null
     */
    public static function get_teacher_decl(int $cmid): ?stdClass {
        global $DB;
        $decl = $DB->get_record('local_aitransparency_decl', ['cmid' => $cmid, 'role' => 'teacher']);
        if (!$decl) {
            return null;
        }
        $decl->uses = self::get_uses((int)$decl->id);
        return $decl;
    }

    /**
     * Records of a declaration with JSON fields decoded.
     *
     * @param int $declid
     * @return array
     */
    public static function get_uses(int $declid): array {
        global $DB;
        $uses = array_values($DB->get_records('local_aitransparency_use', ['declid' => $declid], 'sortorder ASC, id ASC'));
        foreach ($uses as $u) {
            $u->purposes = json_decode((string)$u->purposes, true) ?: [];
            $u->checks = json_decode((string)$u->checks, true) ?: [];
        }
        return $uses;
    }

    /**
     * All student declarations for an assessment, keyed by user id, loaded in two queries.
     *
     * @param int $cmid
     * @param string $itemtype
     * @param int[] $userids only these users; an empty list returns nothing
     * @return stdClass[] declarations with uses and contribution decoded, like get_item_decl()
     */
    public static function get_student_decls(int $cmid, string $itemtype, array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        $result = [];
        foreach (array_chunk(array_values($userids), 1000) as $chunk) {
            [$usql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'u');
            $params += ['cmid' => $cmid, 'itemtype' => $itemtype, 'role' => 'student'];
            $decls = $DB->get_records_select(
                'local_aitransparency_decl',
                "cmid = :cmid AND itemtype = :itemtype AND role = :role AND userid $usql",
                $params,
                'id ASC'
            );
            if (!$decls) {
                continue;
            }
            [$dsql, $dparams] = $DB->get_in_or_equal(array_keys($decls), SQL_PARAMS_NAMED, 'd');
            $uses = $DB->get_records_select('local_aitransparency_use', "declid $dsql", $dparams, 'sortorder ASC, id ASC');
            foreach ($decls as $d) {
                $d->uses = [];
                $d->contribution = json_decode((string)$d->contribution, true) ?: [];
            }
            foreach ($uses as $u) {
                $u->purposes = json_decode((string)$u->purposes, true) ?: [];
                $u->checks = json_decode((string)$u->checks, true) ?: [];
                $decls[$u->declid]->uses[] = $u;
            }
            foreach ($decls as $d) {
                // The latest declaration wins when a student has more than one (a reopened attempt).
                $result[(int)$d->userid] = $d;
            }
        }
        return $result;
    }

    /**
     * Delete the teacher's declaration for an assessment.
     *
     * @param int $cmid
     */
    protected static function delete_teacher_decl(int $cmid): void {
        global $DB;
        foreach ($DB->get_records('local_aitransparency_decl', ['cmid' => $cmid, 'role' => 'teacher']) as $d) {
            $DB->delete_records('local_aitransparency_use', ['declid' => $d->id]);
            $DB->delete_records('local_aitransparency_decl', ['id' => $d->id]);
        }
    }

    /**
     * Apply a teacher disclosure template.
     *
     * @param int $courseid
     * @param int $cmid
     * @param string $template key of vocab::TEMPLATES
     * @param string $tool tool key used for the record
     * @param string $batchid
     */
    public static function apply_template(
        int $courseid,
        int $cmid,
        string $template,
        string $tool = 'copilot',
        string $batchid = ''
    ): void {
        global $DB, $USER;
        if (!array_key_exists($template, vocab::TEMPLATES)) {
            return;
        }
        if (!array_key_exists($tool, vocab::tools())) {
            $tool = 'copilot';
        }
        $old = self::get_teacher_decl($cmid);
        $oldjson = null;
        if ($old) {
            $copy = (array)$old;
            $copy['uses'] = array_map(function ($u) {
                $u = (array)$u;
                $u['purposes'] = json_encode($u['purposes']);
                $u['checks'] = json_encode($u['checks']);
                return $u;
            }, $old->uses);
            $oldjson = json_encode($copy);
        }
        self::delete_teacher_decl($cmid);
        $now = time();
        $spec = vocab::TEMPLATES[$template];
        $declid = $DB->insert_record('local_aitransparency_decl', (object)[
            'courseid' => $courseid, 'cmid' => $cmid, 'userid' => $USER->id, 'role' => 'teacher',
            'itemtype' => 'course_modules', 'itemid' => $cmid, 'usedai' => $spec ? 1 : 0, 'contribution' => '[]',
            'confirmed' => 1, 'levelsnapshot' => '', 'status' => 'submitted', 'flagged' => 0,
            'timecreated' => $now, 'timemodified' => $now,
        ]);
        if ($spec) {
            $DB->insert_record('local_aitransparency_use', (object)[
                'declid' => $declid, 'tool' => $tool, 'toolother' => '', 'stage' => $spec['stage'],
                'purposes' => json_encode($spec['purposes']), 'extent' => $spec['extent'], 'location' => '',
                'cited' => 0, 'checks' => json_encode($spec['checks']), 'evidence' => '', 'evidenceurl' => '',
                'withinrules' => 1, 'sortorder' => 0,
            ]);
            if (!empty($spec['markingmode'])) {
                $setting = self::get_setting($cmid);
                if ($setting && $setting->markingmode === 'none') {
                    self::save_setting($courseid, $cmid, ['markingmode' => $spec['markingmode']], $batchid);
                }
            }
        }
        if ($batchid !== '') {
            self::log_change($courseid, $cmid, $batchid, 'disclosure', $oldjson, $template);
        }
        $setting = self::get_setting($cmid);
        if ($setting && $setting->displaymode === 'written') {
            self::write_statement($cmid, $batchid);
        }
    }

    /**
     * Sentences students see about how the teacher used AI.
     *
     * @param stdClass|null $decl
     * @param stdClass|null $setting
     * @return string[]
     */
    public static function teacher_sentences(?stdClass $decl, ?stdClass $setting): array {
        $out = [];
        if ($decl) {
            if (!$decl->usedai || !$decl->uses) {
                $out[] = get_string('teacher_noai', 'local_aitransparency');
            }
            foreach ($decl->uses as $u) {
                $a = (object)[
                    'tool' => vocab::tool_name($u->tool, $u->toolother),
                    'purposes' => implode(', ', array_map(
                        fn($p) => get_string('tpurpose_' . $p, 'local_aitransparency'),
                        $u->purposes
                    )),
                    'stage' => get_string('tstage_' . $u->stage, 'local_aitransparency'),
                    'extent' => get_string('textent_' . $u->extent, 'local_aitransparency'),
                    'checks' => implode(' ' . get_string('and', 'local_aitransparency') . ' ', array_map(
                        fn($c) => get_string('tcheck_' . $c, 'local_aitransparency'),
                        $u->checks
                    )),
                ];
                $out[] = get_string($u->checks ? 'teacher_used' : 'teacher_used_nocheck', 'local_aitransparency', $a);
            }
        }
        if ($setting && $setting->markingmode !== 'none') {
            $out[] = get_string('marking_sentence_' . $setting->markingmode, 'local_aitransparency');
        }
        if ($setting) {
            $out[] = get_string('humangrades', 'local_aitransparency');
        }
        return $out;
    }

    /**
     * Is a student's AI use record within the assessment's rules?
     *
     * @param stdClass $setting
     * @param string $tool
     * @param array $purposes
     * @return bool
     */
    public static function within_rules(stdClass $setting, string $tool, array $purposes): bool {
        $tools = vocab::tools();
        if (!empty($tools[$tool][3])) {
            return true; // Exempt tools such as Studiosity.
        }
        foreach ($purposes as $p) {
            if (!in_array($p, $setting->allowed, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * A student's declaration for an item (for example an assign submission).
     *
     * @param string $itemtype
     * @param int $itemid
     * @param int $userid needed for declarations made on an activity page
     * @return stdClass|null with uses
     */
    public static function get_item_decl(string $itemtype, int $itemid, int $userid = 0): ?stdClass {
        global $DB;
        $params = ['itemtype' => $itemtype, 'itemid' => $itemid, 'role' => 'student'];
        if ($itemtype === self::ITEM_MODULE) {
            $params['userid'] = $userid;
        }
        $decl = $DB->get_record('local_aitransparency_decl', $params);
        if (!$decl) {
            return null;
        }
        $decl->uses = self::get_uses((int)$decl->id);
        $decl->contribution = json_decode((string)$decl->contribution, true) ?: [];
        return $decl;
    }

    /**
     * Save a student's declaration for an item.
     *
     * @param int $courseid
     * @param int $cmid
     * @param int $userid
     * @param string $itemtype
     * @param int $itemid
     * @param bool $usedai
     * @param array $uses list of arrays: tool, toolother, stage, purposes, extent, location, cited, checks, evidence,
     *     evidenceurl
     * @param array $contribution
     * @param bool $confirmed
     * @return stdClass the saved declaration
     */
    public static function save_student_decl(
        int $courseid,
        int $cmid,
        int $userid,
        string $itemtype,
        int $itemid,
        bool $usedai,
        array $uses,
        array $contribution,
        bool $confirmed
    ): stdClass {
        global $DB;
        $setting = self::get_setting($cmid) ?? (object)['level' => '', 'allowed' => vocab::PURPOSES];
        $now = time();
        $params = ['itemtype' => $itemtype, 'itemid' => $itemid, 'role' => 'student'];
        if ($itemtype === self::ITEM_MODULE) {
            $params['userid'] = $userid;
        }
        $decl = $DB->get_record('local_aitransparency_decl', $params);
        if (!$decl) {
            $decl = (object)['courseid' => $courseid, 'cmid' => $cmid, 'userid' => $userid, 'role' => 'student',
                'itemtype' => $itemtype, 'itemid' => $itemid, 'status' => 'draft', 'timecreated' => $now];
        }
        $decl->usedai = (int)$usedai;
        $decl->contribution = json_encode(array_values(array_intersect(vocab::CONTRIBUTIONS, $contribution)));
        $decl->confirmed = (int)$confirmed;
        $decl->levelsnapshot = (string)$setting->level;
        $decl->timemodified = $now;
        $decl->flagged = 0;
        if (empty($decl->id)) {
            $decl->id = $DB->insert_record('local_aitransparency_decl', $decl);
        } else {
            $DB->update_record('local_aitransparency_decl', $decl);
        }
        $DB->delete_records('local_aitransparency_use', ['declid' => $decl->id]);
        $flagged = false;
        if ($usedai) {
            foreach (array_values($uses) as $i => $u) {
                $purposes = array_values(array_intersect(vocab::PURPOSES, (array)($u['purposes'] ?? [])));
                $tool = array_key_exists($u['tool'] ?? '', vocab::tools()) ? $u['tool'] : 'other';
                $within = self::within_rules($setting, $tool, $purposes);
                $flagged = $flagged || !$within;
                $DB->insert_record('local_aitransparency_use', (object)[
                    'declid' => $decl->id,
                    'tool' => $tool,
                    'toolother' => \core_text::substr(trim((string)($u['toolother'] ?? '')), 0, 255),
                    'stage' => in_array($u['stage'] ?? '', vocab::STUDENT_STAGES, true) ? $u['stage'] : 'planning',
                    'purposes' => json_encode($purposes),
                    'extent' => max(0, min(3, (int)($u['extent'] ?? 0))),
                    'location' => \core_text::substr(trim((string)($u['location'] ?? '')), 0, 255),
                    'cited' => (int)!empty($u['cited']),
                    'checks' => json_encode(array_values(array_intersect(vocab::STUDENT_CHECKS, (array)($u['checks'] ?? [])))),
                    'evidence' => (string)($u['evidence'] ?? ''),
                    'evidenceurl' => \core_text::substr(clean_param(trim((string)($u['evidenceurl'] ?? '')), PARAM_URL), 0, 1333),
                    'withinrules' => (int)$within,
                    'sortorder' => $i,
                ]);
            }
        }
        $DB->set_field('local_aitransparency_decl', 'flagged', (int)$flagged, ['id' => $decl->id]);
        return self::get_item_decl($itemtype, $itemid, $userid);
    }

    /**
     * Lock a student's declaration when the work is submitted for grading.
     *
     * @param string $itemtype
     * @param int $itemid
     * @param string $status submitted or draft
     * @param int $userid the student, or 0 for all students on the item
     */
    public static function set_item_status(string $itemtype, int $itemid, string $status, int $userid = 0): void {
        global $DB;
        $params = ['itemtype' => $itemtype, 'itemid' => $itemid, 'role' => 'student'];
        if ($itemtype === self::ITEM_MODULE) {
            $params['userid'] = $userid;
        }
        $DB->set_field('local_aitransparency_decl', 'status', $status, $params);
    }

    /**
     * Delete a student's declaration for an item.
     *
     * @param string $itemtype
     * @param int $itemid
     */
    public static function delete_item_decl(string $itemtype, int $itemid): void {
        global $DB;
        foreach ($DB->get_records('local_aitransparency_decl', ['itemtype' => $itemtype, 'itemid' => $itemid]) as $d) {
            $DB->delete_records('local_aitransparency_use', ['declid' => $d->id]);
            $DB->delete_records('local_aitransparency_decl', ['id' => $d->id]);
        }
    }

    /**
     * Problems that stop a declaration being submitted.
     *
     * @param stdClass|null $decl
     * @param stdClass|null $setting
     * @return string[] error messages, empty when complete
     */
    public static function declaration_problems(?stdClass $decl, ?stdClass $setting): array {
        $errors = [];
        if (!$decl) {
            return [get_string('err_nodeclaration', 'local_aitransparency')];
        }
        if ($decl->usedai && !$decl->uses) {
            $errors[] = get_string('err_norecords', 'local_aitransparency');
        }
        foreach ($decl->uses as $i => $u) {
            $n = $i + 1;
            if (!$u->purposes) {
                $errors[] = get_string('err_nopurpose', 'local_aitransparency', $n);
            }
            if ($u->tool === 'other' && trim($u->toolother) === '') {
                $errors[] = get_string('err_toolname', 'local_aitransparency', $n);
            }
            if ($u->extent >= 2 && !$u->cited) {
                $errors[] = get_string('err_cite', 'local_aitransparency', $n);
            }
            if (
                $u->extent >= 2 && $setting && $setting->evidencerequired && trim((string)$u->evidence) === ''
                    && trim((string)$u->evidenceurl) === ''
            ) {
                $errors[] = get_string('err_evidence', 'local_aitransparency', $n);
            }
        }
        if (!$decl->confirmed) {
            $errors[] = get_string('err_confirm', 'local_aitransparency');
        }
        return $errors;
    }

    /**
     * UC acknowledgement text built from a declaration.
     *
     * @param stdClass $decl
     * @return string
     */
    public static function acknowledgement(stdClass $decl): string {
        if (!$decl->usedai || !$decl->uses) {
            return get_string('ack_notused', 'local_aitransparency');
        }
        $tools = vocab::tools();
        $parts = [];
        foreach ($decl->uses as $u) {
            $name = vocab::tool_name($u->tool, $u->toolother);
            $url = $tools[$u->tool][2] ?? '';
            $ways = implode(', ', array_map(fn($p) => \core_text::strtolower(get_string(
                'purpose_' . $p,
                'local_aitransparency'
            )), $u->purposes));
            $parts[] = trim($name . ($url ? ', ' . $url : '')) . ': ' . $ways;
        }
        return get_string('ack_used', 'local_aitransparency', implode('; ', $parts));
    }

    /**
     * APA 7 reference for each distinct tool in a declaration.
     *
     * @param stdClass $decl
     * @return string[]
     */
    public static function apa_references(stdClass $decl): array {
        $tools = vocab::tools();
        $out = [];
        $year = userdate($decl->timemodified ?: time(), '%Y');
        foreach ($decl->uses as $u) {
            if ($u->tool === 'other' || !empty($tools[$u->tool][3])) {
                continue;
            }
            [$name, $vendor, $url] = $tools[$u->tool];
            $out[$u->tool] = "{$vendor}. ({$year}). {$name} [Large language model]. {$url}";
        }
        return array_values($out);
    }

    // Student voice poll.

    /**
     * Has this user answered the poll?
     *
     * @param int $cmid
     * @param int $userid
     * @return bool
     */
    public static function has_voted(int $cmid, int $userid): bool {
        global $DB;
        return $DB->record_exists('local_aitransparency_pollvote', ['cmid' => $cmid, 'userid' => $userid]);
    }

    /**
     * Save anonymous poll answers. The vote row and the answer row are not linked.
     *
     * @param int $cmid
     * @param int $userid
     * @param array $answers level, clear, comfortcreate, comfortmarking, want[]
     * @return bool false when the user has already voted
     */
    public static function record_vote(int $cmid, int $userid, array $answers): bool {
        global $DB;
        if (self::has_voted($cmid, $userid)) {
            return false;
        }
        $clean = [
            'level' => in_array($answers['level'] ?? '', poll::LEVEL_OPTIONS, true) ? $answers['level'] : '',
            'clear' => in_array($answers['clear'] ?? '', poll::CLEAR_OPTIONS, true) ? $answers['clear'] : '',
            'comfortcreate' => max(0, min(5, (int)($answers['comfortcreate'] ?? 0))),
            'comfortmarking' => max(0, min(5, (int)($answers['comfortmarking'] ?? 0))),
            'want' => array_values(array_intersect(vocab::PURPOSES, (array)($answers['want'] ?? []))),
        ];
        $now = time();
        // Day-level timestamp so answer order cannot be matched to vote order.
        $DB->insert_record(
            'local_aitransparency_pollans',
            (object)['cmid' => $cmid, 'answers' => json_encode($clean),
            'timecreated' => $now - ($now % DAYSECS)]
        );
        $DB->insert_record(
            'local_aitransparency_pollvote',
            (object)['cmid' => $cmid, 'userid' => $userid,
            'timecreated' => $now]
        );
        return true;
    }

    /**
     * Latest teacher response for an assessment.
     *
     * @param int $cmid
     * @return stdClass|null
     */
    public static function latest_response(int $cmid): ?stdClass {
        global $DB;
        $recs = $DB->get_records('local_aitransparency_resp', ['cmid' => $cmid], 'timecreated DESC, id DESC', '*', 0, 1);
        return $recs ? reset($recs) : null;
    }
}
