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

/**
 * Student voice poll: questions and anonymous results.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class poll {
    /** Answers to "Is the AI level right for this task?" */
    const LEVEL_OPTIONS = ['toostrict', 'aboutright', 'tooopen', 'notsure'];

    /** Answers to "Are the AI rules clear?" */
    const CLEAR_OPTIONS = ['clear', 'mostly', 'unclear'];

    /** Teacher response actions. */
    const ACTIONS = ['kept', 'clarified', 'changedlevel', 'changeduses', 'reviewlater'];

    /**
     * Minimum responses before results are shown.
     *
     * @return int
     */
    public static function threshold(): int {
        $t = (int)get_config('local_aitransparency', 'pollthreshold');
        return $t > 0 ? $t : 5;
    }

    /**
     * Aggregated results for an assessment.
     *
     * @param int $cmid
     * @return \stdClass count, shown, level[], clear[], comfortcreate, comfortmarking, want[]
     */
    public static function results(int $cmid): \stdClass {
        global $DB;
        $rows = $DB->get_fieldset_select('local_aitransparency_pollans', 'answers', 'cmid = ?', [$cmid]);
        $count = count($rows);
        $level = array_fill_keys(self::LEVEL_OPTIONS, 0);
        $clear = array_fill_keys(self::CLEAR_OPTIONS, 0);
        $want = [];
        $create = [];
        $marking = [];
        foreach ($rows as $json) {
            $a = json_decode($json, true) ?: [];
            if (isset($level[$a['level'] ?? ''])) {
                $level[$a['level']]++;
            }
            if (isset($clear[$a['clear'] ?? ''])) {
                $clear[$a['clear']]++;
            }
            if (!empty($a['comfortcreate'])) {
                $create[] = (int)$a['comfortcreate'];
            }
            if (!empty($a['comfortmarking'])) {
                $marking[] = (int)$a['comfortmarking'];
            }
            foreach ($a['want'] ?? [] as $p) {
                $want[$p] = ($want[$p] ?? 0) + 1;
            }
        }
        arsort($want);
        $pct = fn($n) => $count ? (int)round(100 * $n / $count) : 0;
        $bars = function (array $counts, string $prefix) use ($pct) {
            $out = [];
            foreach ($counts as $k => $n) {
                $out[] = ['label' => get_string($prefix . $k, 'local_aitransparency'), 'count' => $n, 'pct' => $pct($n)];
            }
            return $out;
        };
        $wantbars = [];
        foreach ($want as $p => $n) {
            $wantbars[] = ['label' => get_string('purpose_' . $p, 'local_aitransparency'), 'count' => $n,
                'pct' => $pct($n)];
        }
        return (object)[
            'count' => $count,
            'shown' => $count >= self::threshold(),
            'threshold' => self::threshold(),
            'level' => $bars($level, 'poll_level_'),
            'clear' => $bars($clear, 'poll_clear_'),
            'clearpct' => $pct($clear['clear'] + $clear['mostly']),
            'aboutrightpct' => $pct($level['aboutright']),
            'comfortcreate' => $create ? round(array_sum($create) / count($create), 1) : null,
            'comfortmarking' => $marking ? round(array_sum($marking) / count($marking), 1) : null,
            'want' => $wantbars,
            'wantraw' => $want,
        ];
    }
}
