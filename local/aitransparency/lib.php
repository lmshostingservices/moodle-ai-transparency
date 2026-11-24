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

/**
 * Library callbacks for local_aitransparency.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_aitransparency\manager;
use local_aitransparency\vocab;

/**
 * Module type of the activity settings form.
 *
 * @param moodleform_mod $formwrapper
 * @return string
 */
function local_aitransparency_form_modname($formwrapper): string {
    $current = $formwrapper->get_current();
    return (string)($current->modulename ?? '');
}

/**
 * Add the AI transparency section to assessment settings forms.
 *
 * @param moodleform_mod $formwrapper
 * @param MoodleQuickForm $mform
 */
function local_aitransparency_coursemodule_standard_elements($formwrapper, $mform) {
    $modname = local_aitransparency_form_modname($formwrapper);
    $course = $formwrapper->get_course();
    if (
        !$modname || !manager::is_assessment($modname) ||
            !has_capability('local/aitransparency:configure', context_course::instance($course->id))
    ) {
        return;
    }
    $cm = $formwrapper->get_coursemodule();
    $setting = $cm ? manager::get_setting((int)$cm->id) : null;
    $teacher = $cm ? manager::get_teacher_decl((int)$cm->id) : null;
    $c = 'local_aitransparency';

    $mform->addElement('header', 'aitp_header', get_string('pluginname', $c));
    $mform->setExpanded('aitp_header', !$setting);

    $levels = ['' => get_string('notset', $c)] + vocab::options(vocab::LEVELS, 'level');
    $mform->addElement('select', 'aitp_level', get_string('studentlevel', $c), $levels);
    $mform->addHelpButton('aitp_level', 'studentlevel', $c);
    $mform->setDefault('aitp_level', $setting->level ?? manager::default_level());

    $mform->addElement('autocomplete', 'aitp_allowed', get_string('alloweduses', $c), vocab::options(
        vocab::PURPOSES,
        'purpose'
    ), ['multiple' => true]);
    $mform->addHelpButton('aitp_allowed', 'alloweduses', $c);
    $mform->setDefault('aitp_allowed', $setting->allowed ?? vocab::GUIDED_DEFAULT);
    $mform->hideIf('aitp_allowed', 'aitp_level', 'neq', 'guided');

    $current = $teacher ? implode(' ', manager::teacher_sentences($teacher, null))
        : get_string('teacher_notstated', $c);
    $mform->addElement('static', 'aitp_current', get_string('teacherdisclosure', $c), s($current));
    $templates = ['' => $teacher ? get_string('keepdisclosure', $c) : get_string('choosedisclosure', $c)] +
        vocab::options(array_keys(vocab::TEMPLATES), 'template');
    $mform->addElement('select', 'aitp_disclosure', get_string('changedisclosure', $c), $templates);
    $mform->addHelpButton('aitp_disclosure', 'changedisclosure', $c);
    $mform->addElement('select', 'aitp_tool', get_string('tool', $c), vocab::tool_options());
    $mform->setDefault('aitp_tool', $teacher->uses[0]->tool ?? 'copilot');
    $mform->hideIf('aitp_tool', 'aitp_disclosure', 'in', ['', 'noai']);

    $mform->addElement(
        'select',
        'aitp_markingmode',
        get_string('markingmode', $c),
        vocab::options(vocab::MARKING, 'marking')
    );
    $mform->setDefault('aitp_markingmode', $setting->markingmode ?? 'none');

    $mform->addElement('advcheckbox', 'aitp_declrequired', get_string('declrequired', $c));
    $mform->setDefault('aitp_declrequired', $setting->declrequired ?? 1);
    $mform->addElement('advcheckbox', 'aitp_evidencerequired', get_string('evidencerequired', $c));
    $mform->setDefault('aitp_evidencerequired', $setting->evidencerequired ?? 1);
    $mform->addElement('advcheckbox', 'aitp_pollenabled', get_string('pollenabled', $c));
    $mform->setDefault('aitp_pollenabled', $setting->pollenabled ?? (int)(get_config($c, 'polldefault') ?? 1));
    $mform->addElement(
        'select',
        'aitp_displaymode',
        get_string('displaymode', $c),
        ['banner' => get_string('display_banner', $c), 'written' => get_string('display_written', $c)]
    );
    $mform->setDefault('aitp_displaymode', $setting->displaymode ?? (get_config($c, 'displaymode') ?: 'banner'));

    foreach (
        ['aitp_current', 'aitp_disclosure', 'aitp_tool', 'aitp_markingmode', 'aitp_declrequired',
            'aitp_evidencerequired', 'aitp_pollenabled', 'aitp_displaymode'] as $el
    ) {
        $mform->hideIf($el, 'aitp_level', 'eq', '');
    }
}

/**
 * Require a level when the site enforces it.
 *
 * @param moodleform_mod $formwrapper
 * @param array $data
 * @return array errors
 */
function local_aitransparency_coursemodule_validation($formwrapper, $data) {
    $modname = local_aitransparency_form_modname($formwrapper);
    if (
        $modname && manager::is_assessment($modname) && array_key_exists('aitp_level', $data)
            && $data['aitp_level'] === '' && get_config('local_aitransparency', 'enforce') === 'required'
    ) {
        return ['aitp_level' => get_string('err_levelrequired', 'local_aitransparency')];
    }
    return [];
}

/**
 * Save the AI transparency section.
 *
 * @param stdClass $data
 * @param stdClass $course
 * @return stdClass
 */
function local_aitransparency_coursemodule_edit_post_actions($data, $course) {
    if (
        !isset($data->aitp_level) || $data->aitp_level === '' || empty($data->coursemodule)
            || !in_array($data->aitp_level, vocab::LEVELS, true)
    ) {
        return $data;
    }
    $cmid = (int)$data->coursemodule;
    if (!has_capability('local/aitransparency:configure', context_module::instance($cmid))) {
        return $data;
    }
    $fields = [
        'level' => $data->aitp_level,
        'markingmode' => in_array($data->aitp_markingmode ?? 'none', vocab::MARKING, true) ? $data->aitp_markingmode : 'none',
        'declrequired' => !empty($data->aitp_declrequired),
        'evidencerequired' => !empty($data->aitp_evidencerequired),
        'pollenabled' => !empty($data->aitp_pollenabled),
        'displaymode' => ($data->aitp_displaymode ?? '') === 'written' ? 'written' : 'banner',
    ];
    if ($data->aitp_level === 'guided') {
        $fields['allowed'] = (array)($data->aitp_allowed ?? []);
    }
    $batchid = manager::new_batchid();
    manager::save_setting((int)$course->id, $cmid, $fields, $batchid);
    if (!empty($data->aitp_disclosure)) {
        manager::apply_template(
            (int)$course->id,
            $cmid,
            $data->aitp_disclosure,
            $data->aitp_tool ?? 'copilot',
            $batchid
        );
    }
    return $data;
}

/**
 * Add "AI transparency" to the course More menu.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_aitransparency_extend_navigation_course($navigation, $course, $context) {
    if (has_capability('local/aitransparency:scancourse', $context)) {
        $navigation->add(
            get_string('coursepage', 'local_aitransparency'),
            new moodle_url('/local/aitransparency/course.php', ['id' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_aitransparency',
            new pix_icon('i/settings', '')
        );
    }
}

/**
 * Add AI pages to an assessment's settings menu for teachers.
 *
 * @param settings_navigation $settingsnav
 * @param context $context
 */
function local_aitransparency_extend_settings_navigation(settings_navigation $settingsnav, context $context) {
    global $PAGE;
    if ($context->contextlevel !== CONTEXT_MODULE || !$PAGE->cm) {
        return;
    }
    $cm = $PAGE->cm;
    if (!\local_aitransparency\manager::is_assessment($cm->modname)) {
        return;
    }
    $node = $settingsnav->find('modulesettings', navigation_node::TYPE_SETTING);
    if (!$node) {
        return;
    }
    if (has_capability('local/aitransparency:configure', $context)) {
        $node->add(
            get_string('smart_title', 'local_aitransparency'),
            new moodle_url('/local/aitransparency/smart.php', ['cmid' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_aitransparency_smart'
        );
    }
    if ($cm->modname !== 'assign' && has_capability('local/aitransparency:viewdeclarations', $context)) {
        $node->add(
            get_string('declarations', 'local_aitransparency'),
            new moodle_url('/local/aitransparency/declarations.php', ['cmid' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_aitransparency_declarations'
        );
    }
}
