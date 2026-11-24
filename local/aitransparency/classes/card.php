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
 * Builds the "AI in this assessment" card students and teachers see on the activity page.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class card {
    /**
     * Template context for the card, or null when the assessment has no AI setting.
     *
     * @param \cm_info $cm
     * @param int $userid
     * @return array|null
     */
    public static function context(\cm_info $cm, int $userid): ?array {
        $setting = manager::get_setting((int)$cm->id);
        if (!$setting) {
            return null;
        }
        $context = \context_module::instance($cm->id);
        $teacher = manager::get_teacher_decl((int)$cm->id);
        [$allowed, $notallowed] = manager::allowed_lists($setting);
        $canvote = $setting->pollenabled && has_capability('local/aitransparency:answerpoll', $context, $userid)
            && !has_capability('local/aitransparency:viewpollresults', $context, $userid);
        $voted = $canvote && manager::has_voted((int)$cm->id, $userid);
        $response = manager::latest_response((int)$cm->id);
        $want = [];
        foreach (vocab::PURPOSES as $p) {
            if (!in_array($p, $setting->allowed, true)) {
                $want[] = ['value' => $p, 'label' => get_string('purpose_' . $p, 'local_aitransparency')];
            }
        }
        $radio = function (array $keys, string $prefix) {
            return array_map(fn($k) => ['value' => $k, 'label' => get_string($prefix . $k, 'local_aitransparency')], $keys);
        };
        $isteacher = has_capability('local/aitransparency:configure', $context, $userid);
        $declareurl = '';
        $declared = '';
        $onpage = $cm->modname !== 'assign';
        if (
            $onpage && $setting->declrequired && !$isteacher
                && has_capability('local/aitransparency:declare', $context, $userid)
        ) {
            $declareurl = (new \moodle_url('/local/aitransparency/declare.php', ['cmid' => $cm->id]))->out(false);
            $mine = manager::get_item_decl(manager::ITEM_MODULE, (int)$cm->id, $userid);
            if ($mine && $mine->status === 'submitted') {
                $declared = userdate($mine->timemodified, get_string('strftimedatetimeshort', 'langconfig'));
            }
        }
        $smart = null;
        if ($isteacher) {
            $sm = smart::analyse($cm, $setting);
            $smart = [
                'label' => get_string(
                    'smart_card_teacher',
                    'local_aitransparency',
                    get_string('smart_score', 'local_aitransparency', $sm)
                ),
                'band' => $sm->band,
                'bandvariant' => vocab::badge_variant($sm->band),
                'bandlabel' => get_string('smart_band_' . $sm->band, 'local_aitransparency'),
                'url' => (new \moodle_url('/local/aitransparency/smart.php', ['cmid' => $cm->id]))->out(false),
            ];
        }
        return [
            'cmid' => $cm->id,
            'level' => $setting->level,
            'levelvariant' => vocab::badge_variant($setting->level),
            'levellabel' => get_string('level_' . $setting->level, 'local_aitransparency'),
            'leveldesc' => get_string('leveldesc_' . $setting->level, 'local_aitransparency'),
            'showlists' => $setting->level !== 'permitted',
            'allowed' => array_map(fn($l) => ['label' => $l], $allowed),
            'notallowed' => array_map(fn($l) => ['label' => $l], $notallowed),
            'hasnotallowed' => !empty($notallowed),
            'teacher' => array_map(fn($s) => ['text' => $s], manager::teacher_sentences($teacher, $setting)),
            'declrequired' => (bool)$setting->declrequired,
            'guideurl' => get_config('local_aitransparency', 'guideurl') ?: 'https://canberra.libguides.com/genai',
            'policyurl' => get_config('local_aitransparency', 'policyurl') ?: '',
            'canvote' => $canvote && !$voted,
            'voted' => $voted,
            'pollurl' => (new \moodle_url('/local/aitransparency/poll.php'))->out(false),
            'sesskey' => sesskey(),
            'levelopts' => $radio(poll::LEVEL_OPTIONS, 'poll_level_'),
            'clearopts' => $radio(poll::CLEAR_OPTIONS, 'poll_clear_'),
            'scale' => array_map(fn($n) => ['value' => $n], [1, 2, 3, 4, 5]),
            'markingused' => $setting->markingmode !== 'none',
            'want' => $want,
            'haswant' => !empty($want),
            'threshold' => poll::threshold(),
            'response' => $response ? [
                'action' => get_string('action_' . $response->action, 'local_aitransparency'),
                'message' => format_text($response->message, FORMAT_PLAIN, ['context' => $context]),
                'date' => userdate($response->timecreated, get_string('strftimedate', 'langconfig')),
            ] : null,
            'isteacher' => $isteacher,
            'smart' => $smart,
            'declareurl' => $declareurl,
            'declared' => $declared,
            'declarationsurl' => $isteacher && $onpage && $setting->declrequired
                ? (new \moodle_url('/local/aitransparency/declarations.php', ['cmid' => $cm->id]))->out(false) : '',
            'resultsurl' => (new \moodle_url('/local/aitransparency/poll.php', ['cmid' => $cm->id]))->out(false),
            'courseurl' => (new \moodle_url('/local/aitransparency/course.php', ['id' => $cm->course]))->out(false),
            'editurl' => (new \moodle_url('/course/modedit.php', ['update' => $cm->id]))->out(false),
        ];
    }
}
