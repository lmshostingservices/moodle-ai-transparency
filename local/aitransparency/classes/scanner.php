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
 * Course check: reads assessment instructions, works out a status and turns findings into suggestions.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scanner {
    /** Words that show a sentence is about AI. */
    const AI_TERMS = '/\b(gen\s?ai|generative\s+(ai|artificial\s+intelligence)|artificial\s+intelligence|'
        . 'ai[\s-]+(tools?|use|generated)|chat\s?gpt|copilot|gemini|claude|grok|perplexity|deepseek|'
        . 'grammarly|quillbot|midjourney|firefly|'
        . 'large\s+language\s+models?|llms?)\b/i';

    /** Phrases that restrict AI use. */
    const RESTRICTIVE = '/\b(must\s+not|may\s+not|cannot|can\s+not|not\s+(be\s+)?(permitted|allowed)|prohibited|'
        . 'not\s+to\s+use|discouraged|no\s+(gen\s?)?ai)\b/i';

    /**
     * Find AI wording in a plain text.
     *
     * @param string $text plain text
     * @return array levels, aimention, restrictive, evidence
     */
    public static function detect(string $text): array {
        $levels = [];
        $aimention = false;
        $restrictive = false;
        $evidence = '';
        $sentences = preg_split('/(?<=[.!?])\s+|\R+/u', $text) ?: [];
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') {
                continue;
            }
            $isai = preg_match(self::AI_TERMS, $sentence) || preg_match('/\bAI\b/', $sentence);
            if (!$isai) {
                continue;
            }
            $aimention = true;
            $found = false;
            if (preg_match(self::RESTRICTIVE, $sentence)) {
                $restrictive = true;
                $found = true;
            }
            if (preg_match('/\brestricted\b/i', $sentence)) {
                $levels['restricted'] = true;
                $found = true;
            }
            if (preg_match('/\bguided\b/i', $sentence)) {
                $levels['guided'] = true;
                $found = true;
            }
            if (preg_match('/\bpermitted\b/i', $sentence) && !preg_match(self::RESTRICTIVE, $sentence)) {
                $levels['permitted'] = true;
                $found = true;
            }
            if ($evidence === '' || ($found && !$levels && !$restrictive)) {
                $evidence = $sentence;
            }
            if ($found && $evidence !== $sentence && count($levels) <= 1) {
                $evidence = $sentence;
            }
        }
        return [
            'levels' => array_keys($levels),
            'aimention' => $aimention,
            'restrictive' => $restrictive,
            'evidence' => \core_text::substr($evidence, 0, 220),
        ];
    }

    /**
     * Plain text of all instruction fields, without the plugin's own statement.
     *
     * @param array $texts field => HTML
     * @return string
     */
    public static function plain(array $texts): string {
        $out = [];
        foreach ($texts as $html) {
            $html = smart::strip_block(manager::strip_statement((string)$html));
            $html = preg_replace('~<(br|/p|/div|/li|/h[1-6])[^>]*>~i', "\n", $html);
            $out[] = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return trim(implode("\n", $out));
    }

    /**
     * Work out the status of one assessment and the suggestion that fixes it.
     *
     * @param stdClass|null $setting
     * @param stdClass|null $teacher
     * @param array $found result of detect()
     * @return array status, suggestion type|null, payload, needschoice
     */
    public static function classify(?stdClass $setting, ?stdClass $teacher, array $found): array {
        $levels = $found['levels'];
        if ($setting) {
            if ($levels && (count($levels) > 1 || $levels[0] !== $setting->level)) {
                return ['conflict', 'setlevel', ['level' => null], 1];
            }
            if (!$teacher) {
                return ['nodisclosure', 'disclosure', ['template' => 'noai'], 0];
            }
            return ['stated', null, [], 0];
        }
        if (count($levels) > 1) {
            return ['conflict', 'setlevel', ['level' => null], 1];
        }
        if (count($levels) === 1) {
            return ['unclear', 'setlevel', ['level' => $levels[0]], 0];
        }
        if ($found['restrictive']) {
            return ['unclear', 'setlevel', ['level' => 'restricted'], 0];
        }
        if ($found['aimention']) {
            return ['unclear', 'setlevel', ['level' => null], 1];
        }
        return ['missing', 'setlevel', ['level' => manager::default_level()], 0];
    }

    /**
     * Check every assessment in a course and refresh its suggestions.
     *
     * @param int $courseid
     * @return array rows for the course page
     */
    public static function scan_course(int $courseid): array {
        global $DB;
        $modinfo = get_fast_modinfo($courseid);
        $rows = [];
        $now = time();
        $seen = [];
        foreach ($modinfo->get_cms() as $cm) {
            if (!manager::is_assessment($cm->modname) || $cm->deletioninprogress) {
                continue;
            }
            $setting = manager::get_setting((int)$cm->id);
            $teacher = manager::get_teacher_decl((int)$cm->id);
            $plain = self::plain(manager::module_texts($cm));
            $found = self::detect($plain);
            [$status, $type, $payload, $needschoice] = self::classify($setting, $teacher, $found);
            $hash = sha1($plain . '|' . $status . '|' . json_encode($payload));
            $sugg = null;
            if ($type) {
                $seen[] = $cm->id;
                $sugg = $DB->get_record('local_aitransparency_sugg', ['cmid' => $cm->id, 'type' => $type]);
                if (!$sugg) {
                    $sugg = (object)['courseid' => $courseid, 'cmid' => $cm->id, 'type' => $type,
                        'payload' => json_encode($payload), 'texthash' => $hash, 'needschoice' => $needschoice,
                        'status' => 'open', 'timecreated' => $now, 'timemodified' => $now];
                    $sugg->id = $DB->insert_record('local_aitransparency_sugg', $sugg);
                } else if ($sugg->texthash !== $hash || $sugg->status === 'accepted') {
                    $sugg->payload = json_encode($payload);
                    $sugg->texthash = $hash;
                    $sugg->needschoice = $needschoice;
                    $sugg->status = 'open';
                    $sugg->timemodified = $now;
                    $DB->update_record('local_aitransparency_sugg', $sugg);
                }
                // Clear any stale suggestion of the other type.
                $DB->delete_records_select('local_aitransparency_sugg', 'cmid = ? AND type <> ? AND ' .
                    $DB->sql_like('type', '?', true, true, true), [$cm->id, $type, smart::TYPE_PREFIX . '%']);
            } else {
                $DB->delete_records_select('local_aitransparency_sugg', 'cmid = ? AND ' .
                    $DB->sql_like('type', '?', true, true, true), [$cm->id, smart::TYPE_PREFIX . '%']);
            }
            $rows[] = (object)[
                'cm' => $cm,
                'setting' => $setting,
                'teacher' => $teacher,
                'status' => $status,
                'found' => $found,
                'suggestion' => $sugg,
            ];
        }
        return $rows;
    }

    /**
     * Human text for a suggestion.
     *
     * @param stdClass $sugg
     * @return string
     */
    public static function suggestion_text(stdClass $sugg): string {
        $payload = json_decode((string)$sugg->payload, true) ?: [];
        if ($sugg->type === 'disclosure') {
            return get_string('sugg_disclosure', 'local_aitransparency');
        }
        if (empty($payload['level'])) {
            return get_string('sugg_choose', 'local_aitransparency');
        }
        return get_string(
            'sugg_setlevel',
            'local_aitransparency',
            get_string('level_' . $payload['level'], 'local_aitransparency')
        );
    }

    /**
     * Apply one suggestion.
     *
     * @param stdClass $sugg
     * @param string $batchid
     * @return bool true when applied
     */
    public static function accept(stdClass $sugg, string $batchid): bool {
        global $DB;
        if ($sugg->status !== 'open' || $sugg->needschoice) {
            return false;
        }
        $payload = json_decode((string)$sugg->payload, true) ?: [];
        if ($sugg->type === 'setlevel' && !empty($payload['level'])) {
            manager::save_setting((int)$sugg->courseid, (int)$sugg->cmid, ['level' => $payload['level']], $batchid);
        } else if ($sugg->type === 'disclosure') {
            manager::apply_template(
                (int)$sugg->courseid,
                (int)$sugg->cmid,
                $payload['template'] ?? 'noai',
                'copilot',
                $batchid
            );
        } else {
            return false;
        }
        $DB->set_field('local_aitransparency_sugg', 'status', 'accepted', ['id' => $sugg->id]);
        return true;
    }

    /**
     * Accept every open suggestion that does not need a teacher's choice.
     *
     * @param int $courseid
     * @return array [count applied, batchid]
     */
    public static function accept_all(int $courseid): array {
        global $DB;
        $batchid = manager::new_batchid();
        $count = 0;
        $suggs = $DB->get_records(
            'local_aitransparency_sugg',
            ['courseid' => $courseid, 'status' => 'open',
            'needschoice' => 0],
            'id ASC'
        );
        foreach ($suggs as $sugg) {
            if (self::accept($sugg, $batchid)) {
                $count++;
            }
        }
        return [$count, $batchid];
    }

    /**
     * Reject a suggestion. It stays hidden until the instructions change.
     *
     * @param stdClass $sugg
     */
    public static function reject(stdClass $sugg): void {
        global $DB;
        $DB->set_field('local_aitransparency_sugg', 'status', 'rejected', ['id' => $sugg->id]);
    }
}
