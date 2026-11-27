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
 * AI-smart assessment check.
 *
 * Reads an assessment's instructions and checks them against design criteria that make students
 * learn more with AI, instead of blocking AI or inviting students to outsource the task. Each
 * missing criterion comes with student-facing wording the teacher can add in one click.
 *
 * The criteria draw on the UC "GenAI for Students" guide (critical evaluation, acknowledgement,
 * keeping prompts, Learning Validation Conversations), the AI Assessment Scale (Perkins, Furze,
 * Roe and MacVaugh, 2024), TEQSA's "Assessment reform for the age of artificial intelligence"
 * (2023: process over product, secure points of validation) and UNESCO's AI competency framework
 * for students (2024).
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class smart {
    /** Start marker of the block of added wording. */
    const MARK_START = '<div class="aitransparency-smart" data-aitransparency-smart="1">';

    /** End marker of the block of added wording. */
    const MARK_END = '</div><!--/aitransparency-smart-->';

    /** Prefix for rejected criteria in the suggestions table. */
    const TYPE_PREFIX = 'smart_';

    /**
     * Criteria in display order: key => [pattern that shows the instructions already do this, levels it applies to].
     *
     * An empty levels list means every level. Patterns run on plain text, case-insensitive.
     */
    const CRITERIA = [
        'purpose' => ['/\b(learning\s+outcomes?|this\s+(task|assessment|assignment)\s+(will\s+)?(build|develop|help|assess)|'
            . 'you\s+will\s+(learn|develop|build|practise|practice|demonstrate)|why\s+this\s+(task|assessment)\s+matters|'
            . 'purpose\s+of\s+this)/i', []],
        'rules' => ['', []],
        'process' => ['/\b(drafts?|plan(ning)?\s+(document|notes)|version\s+history|prompt\s+log|process\s+(log|evidence|journal)|'
            . 'show\s+(your|how\s+you)\s+(process|working|work)|work\s+in\s+progress|annotated\s+(bibliography|draft))/i', []],
        'critique' => ['/\b(critique|critically\s+(evaluate|assess|review)|evaluate\s+(the\s+)?(ai|genai|output|response|answer)|'
            . 'fact[\s-]?check|errors?,\s+gaps|identify\s+(errors|weaknesses|bias)|verify\s+(the\s+)?(ai|output|claims))/i', []],
        'context' => ['/\b(your\s+own\s+(experience|workplace|context|community|practice|data)|your\s+(placement|workplace|'
            . 'community|local\s+area)|local\s+(context|organisation|organization|business|community)|personal\s+experience|'
            . 'interview(ed)?\s+(a|an|someone)|fieldwork|site\s+visit|class\s+(discussion|activity))/i', []],
        'reflection' => ['/\b(reflect(ion|ive)?|what\s+you\s+learned|what\s+you\s+would\s+do\s+differently)/i', []],
        'sources' => ['/\b(reference|referencing|cite|citation|apa|harvard|bibliography|check\s+(every|each)\s+source|'
            . 'confirm\s+(each|every|that)\s+(source|reference))/i', []],
        'explain' => ['/\b(viva|oral|present(ation)?|talk\s+(it\s+)?through|explain\s+your\s+(work|choices|reasoning|thinking)|'
            . 'learning\s+validation\s+conversation|in[\s-]class|q\s*&\s*a|questions\s+from\s+your\s+teacher)/i', []],
        'aiskill' => ['/\b(your\s+best\s+prompt|prompt(ing)?\s+(skills|strategy|design)|improve(d)?\s+(your|the)\s+prompts?|'
            . 'ai\s+literacy|compare\s+(two\s+)?ai\s+tools|use\s+(a\s+)?(gen)?ai\s+tool\s+to)/i', ['permitted', 'guided']],
    ];

    /**
     * Which criteria apply at a level.
     *
     * @param string $level
     * @return string[]
     */
    public static function criteria_for(string $level): array {
        $out = [];
        foreach (self::CRITERIA as $key => [, $levels]) {
            if (!$levels || in_array($level, $levels, true)) {
                $out[] = $key;
            }
        }
        return $out;
    }

    /**
     * Keys of criteria already added through this check.
     *
     * @param string $html
     * @return string[]
     */
    public static function added_keys(string $html): array {
        preg_match_all('~data-aitp-smart="([a-z]+)"~', $html, $m);
        return array_values(array_unique($m[1]));
    }

    /**
     * Remove this check's block from a text.
     *
     * @param string $html
     * @return string
     */
    public static function strip_block(string $html): string {
        $start = preg_quote(self::MARK_START, '~');
        $end = preg_quote(self::MARK_END, '~');
        return preg_replace('~' . $start . '.*?' . $end . '~s', '', $html);
    }

    /**
     * Student-facing wording for one criterion, matched to the AI level.
     *
     * @param string $key
     * @param string $level
     * @return string plain text
     */
    public static function wording(string $key, string $level): string {
        $variant = $level === 'restricted' ? '_restricted' : '';
        $sm = get_string_manager();
        $id = 'smart_add_' . $key . $variant;
        if (!$sm->string_exists($id, 'local_aitransparency')) {
            $id = 'smart_add_' . $key;
        }
        return get_string($id, 'local_aitransparency');
    }

    /**
     * Check one assessment.
     *
     * @param \cm_info|stdClass $cm
     * @param stdClass|null $setting
     * @return stdClass score, total, band, items[] (key, state tick|cross|rejected, evidence, wording)
     */
    public static function analyse($cm, ?stdClass $setting): stdClass {
        global $DB;
        $level = $setting->level ?? manager::default_level();
        $texts = manager::module_texts($cm);
        $html = implode("\n", $texts);
        // Judge the teacher's own wording; criteria added by this check are read from their markers.
        $plain = scanner::plain(array_map([self::class, 'strip_block'], $texts));
        $added = self::added_keys($html);
        $rejected = $DB->get_fieldset_select(
            'local_aitransparency_sugg',
            'type',
            'cmid = ? AND status = ? AND ' . $DB->sql_like('type', '?'),
            [$cm->id, 'rejected', self::TYPE_PREFIX . '%']
        );
        $rejected = array_map(fn($t) => substr($t, strlen(self::TYPE_PREFIX)), $rejected);
        $items = [];
        $score = 0;
        foreach (self::criteria_for($level) as $key) {
            $evidence = '';
            if ($key === 'rules') {
                $found = scanner::detect($plain);
                $met = $setting !== null || $found['aimention'];
                $evidence = $setting ? get_string('level_' . $setting->level, 'local_aitransparency') : $found['evidence'];
            } else if (in_array($key, $added, true)) {
                $met = true;
                $evidence = get_string('smart_added', 'local_aitransparency');
            } else {
                $met = (bool)preg_match(self::CRITERIA[$key][0], $plain, $m);
                if ($met) {
                    $evidence = self::quote($plain, $m[0]);
                }
            }
            $state = $met ? 'tick' : (in_array($key, $rejected, true) ? 'rejected' : 'cross');
            $score += $met ? 1 : 0;
            $items[] = (object)[
                'key' => $key,
                'state' => $state,
                'evidence' => $evidence,
                'wording' => $met || $key === 'rules' ? '' : self::wording($key, $level),
            ];
        }
        $total = count($items);
        $ratio = $total ? $score / $total : 0;
        return (object)[
            'score' => $score,
            'total' => $total,
            'band' => $ratio >= 0.75 ? 'smart' : ($ratio >= 0.45 ? 'getting' : 'needswork'),
            'level' => $level,
            'items' => $items,
            'open' => array_values(array_map(
                fn($i) => $i->key,
                array_filter($items, fn($i) => $i->state === 'cross' && $i->key !== 'rules')
            )),
        ];
    }

    /**
     * Short quote around a match, for showing teachers why a tick was given.
     *
     * @param string $plain
     * @param string $match
     * @return string
     */
    protected static function quote(string $plain, string $match): string {
        foreach (preg_split('/(?<=[.!?\n])\s+/', $plain) as $sentence) {
            if (stripos($sentence, $match) !== false) {
                $sentence = trim($sentence);
                return \core_text::strlen($sentence) > 140 ? \core_text::substr($sentence, 0, 137) . '...' : $sentence;
            }
        }
        return $match;
    }

    /**
     * Add the wording for some criteria to the assessment description, in one tidy block.
     *
     * @param int $cmid
     * @param string[] $keys
     * @param string $batchid
     * @return int number of criteria added
     */
    public static function add(int $cmid, array $keys, string $batchid): int {
        global $DB;
        $cm = get_coursemodule_from_id('', $cmid, 0, false, MUST_EXIST);
        $setting = manager::get_setting($cmid);
        $result = self::analyse($cm, $setting);
        $keys = array_values(array_intersect($result->open, $keys));
        if (!$keys) {
            return 0;
        }
        $old = manager::module_texts($cm)['intro'] ?? '';
        $all = array_values(array_unique(array_merge(self::added_keys($old), $keys)));
        // Keep the criteria in the order the checklist shows them.
        $all = array_values(array_intersect(array_keys(self::CRITERIA), $all));
        $items = '';
        foreach ($all as $key) {
            $items .= \html_writer::tag('li', \html_writer::tag('strong', get_string(
                'smart_student_' . $key,
                'local_aitransparency'
            )) . ' ' . s(self::wording($key, $result->level)), ['data-aitp-smart' => $key]);
        }
        $block = self::MARK_START . \html_writer::tag('h4', get_string('smart_blocktitle', 'local_aitransparency')) .
            \html_writer::tag('ul', $items) . self::MARK_END;
        $new = self::strip_block($old) . $block;
        $DB->set_field($cm->modname, 'intro', $new, ['id' => $cm->instance]);
        $DB->set_field($cm->modname, 'timemodified', time(), ['id' => $cm->instance]);
        manager::log_change((int)$cm->course, $cmid, $batchid, 'intro', $old, $new);
        foreach ($keys as $key) {
            $DB->delete_records('local_aitransparency_sugg', ['cmid' => $cmid, 'type' => self::TYPE_PREFIX . $key]);
        }
        rebuild_course_cache((int)$cm->course, true);
        return count($keys);
    }

    /**
     * Hide a suggestion the teacher does not want.
     *
     * @param int $cmid
     * @param string $key
     */
    public static function reject(int $cmid, string $key): void {
        global $DB;
        if (!array_key_exists($key, self::CRITERIA)) {
            return;
        }
        $cm = get_coursemodule_from_id('', $cmid, 0, false, MUST_EXIST);
        $type = self::TYPE_PREFIX . $key;
        $now = time();
        if ($rec = $DB->get_record('local_aitransparency_sugg', ['cmid' => $cmid, 'type' => $type])) {
            $DB->update_record(
                'local_aitransparency_sugg',
                (object)['id' => $rec->id, 'status' => 'rejected',
                'timemodified' => $now]
            );
        } else {
            $DB->insert_record(
                'local_aitransparency_sugg',
                (object)['courseid' => $cm->course, 'cmid' => $cmid,
                'type' => $type, 'payload' => null, 'texthash' => '', 'needschoice' => 0, 'status' => 'rejected',
                'timecreated' => $now, 'timemodified' => $now]
            );
        }
    }

    /**
     * Bring back a rejected suggestion.
     *
     * @param int $cmid
     * @param string $key
     */
    public static function restore(int $cmid, string $key): void {
        global $DB;
        $DB->delete_records('local_aitransparency_sugg', ['cmid' => $cmid, 'type' => self::TYPE_PREFIX . $key]);
    }

    /**
     * Add every open suggestion to every assessment in a course the user may edit.
     *
     * @param int $courseid
     * @param string $batchid
     * @return array [criteria added, assessments changed]
     */
    public static function add_all_course(int $courseid, string $batchid): array {
        $added = 0;
        $changed = 0;
        foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
            if (
                !manager::is_assessment($cm->modname) || $cm->deletioninprogress ||
                    !has_capability('local/aitransparency:configure', \context_module::instance($cm->id))
            ) {
                continue;
            }
            $result = self::analyse($cm, manager::get_setting((int)$cm->id));
            if ($n = self::add((int)$cm->id, $result->open, $batchid)) {
                $added += $n;
                $changed++;
            }
        }
        return [$added, $changed];
    }
}
