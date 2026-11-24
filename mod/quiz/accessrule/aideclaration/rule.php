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

use local_aitransparency\manager;
use local_aitransparency\ui;
use local_aitransparency\vocab;
use mod_quiz\form\preflight_check_form;
use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;

/**
 * Before a quiz attempt, students see the AI rules and agree to them. After it, the AI card asks them to declare.
 *
 * @package    quizaccess_aideclaration
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_aideclaration extends access_rule_base {
    /** @var stdClass AI setting for this quiz */
    protected $setting;

    /**
     * Only applies when the quiz has an AI level.
     *
     * @param quiz_settings $quizobj
     * @param int $timenow
     * @param bool $canignoretimelimits
     * @return self|null
     */
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        if (!get_config('quizaccess_aideclaration', 'enabled')) {
            return null;
        }
        $setting = manager::get_setting((int)$quizobj->get_cmid());
        if (!$setting || !$setting->level) {
            return null;
        }
        $rule = new self($quizobj, $timenow);
        $rule->setting = $setting;
        return $rule;
    }

    /**
     * Shown on the quiz page.
     *
     * @return string
     */
    public function description() {
        $a = get_string('level_' . $this->setting->level, 'local_aitransparency');
        return get_string($this->setting->declrequired ? 'description_declare' : 'description', 'quizaccess_aideclaration', $a);
    }

    /**
     * Ask once per attempt.
     *
     * @param int|null $attemptid
     * @return bool
     */
    public function is_preflight_check_required($attemptid) {
        global $SESSION;
        return empty($SESSION->aitpquizpledge[$this->quiz->id]);
    }

    /**
     * The rules and the pledge.
     *
     * @param preflight_check_form $quizform
     * @param MoodleQuickForm $mform
     * @param int|null $attemptid
     */
    public function add_preflight_check_form_fields(preflight_check_form $quizform, MoodleQuickForm $mform, $attemptid) {
        $c = 'local_aitransparency';
        $mform->addElement('header', 'aidecl_pledgeheader', get_string('pledge_title', 'quizaccess_aideclaration'));
        $level = $this->setting->level;
        $html = html_writer::div(
            html_writer::span(
                get_string('level_' . $level, $c),
                'mds-badge badge mds-badge--subtle mds-badge--' . vocab::badge_variant($level)
            ) .
            html_writer::tag('p', get_string('leveldesc_' . $level, $c), ['class' => 'lxa-lead mb-0']),
            'lxa-pledgehead'
        );
        if ($level !== 'permitted') {
            [$allowed, $notallowed] = manager::allowed_lists($this->setting);
            $list = function (array $items, string $variant, string $icon): string {
                $li = '';
                foreach ($items as $label) {
                    $li .= html_writer::tag('li', html_writer::span(
                        html_writer::tag('i', '', ['class' => 'fa ' . $icon, 'aria-hidden' => 'true']) . s($label),
                        'mds-badge badge mds-badge--has-icon mds-badge--subtle mds-badge--pill mds-badge--' . $variant
                    ));
                }
                return html_writer::tag('ul', $li, ['class' => 'lxa-chips']);
            };
            $cols = html_writer::div(html_writer::tag('h4', get_string('allowed', $c), ['class' => 'lxa-listtitle']) .
                ($allowed ? $list($allowed, 'success', 'fa-check') : html_writer::tag('p', get_string('none'))));
            if ($notallowed) {
                $cols .= html_writer::div(html_writer::tag('h4', get_string('notallowed', $c), ['class' => 'lxa-listtitle']) .
                    $list($notallowed, 'danger', 'fa-xmark'));
            }
            $html .= html_writer::div($cols, 'lxa-lists');
        }
        $mform->addElement('html', html_writer::div($html, 'local-aitransparency lxa-pledge'));
        $mform->addElement('checkbox', 'aidecl_pledge', '', get_string('pledge_agree', 'quizaccess_aideclaration'));
        if ($this->setting->declrequired) {
            $mform->addElement('html', html_writer::div(
                ui::alert('info', s(get_string('pledge_after', 'quizaccess_aideclaration'))),
                'local-aitransparency'
            ));
        }
    }

    /**
     * The pledge must be ticked.
     *
     * @param array $data
     * @param array $files
     * @param array $errors
     * @param int|null $attemptid
     * @return array
     */
    public function validate_preflight_check($data, $files, $errors, $attemptid) {
        if (empty($data['aidecl_pledge'])) {
            $errors['aidecl_pledge'] = get_string('pledge_required', 'quizaccess_aideclaration');
        }
        return $errors;
    }

    /**
     * Remember the pledge for this attempt.
     *
     * @param int|null $attemptid
     */
    public function notify_preflight_check_passed($attemptid) {
        global $SESSION;
        $SESSION->aitpquizpledge[$this->quiz->id] = true;
    }

    /**
     * Ask again next attempt.
     */
    public function current_attempt_finished() {
        global $SESSION;
        unset($SESSION->aitpquizpledge[$this->quiz->id]);
    }
}
