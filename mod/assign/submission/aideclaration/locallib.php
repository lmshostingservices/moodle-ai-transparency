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
 * AI use declaration submission plugin.
 *
 * @package    assignsubmission_aideclaration
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_aitransparency\declaration_form;
use local_aitransparency\manager;

/**
 * Students declare their AI use with structured AI use records before they submit.
 *
 * @package    assignsubmission_aideclaration
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_submission_aideclaration extends assign_submission_plugin {
    /** Maximum AI use records on one declaration. */
    const MAXRECORDS = declaration_form::MAXRECORDS;

    /** Item type used in local_aitransparency. */
    const ITEMTYPE = 'assign_submission';

    /**
     * Plugin name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignsubmission_aideclaration');
    }

    /**
     * Add the declaration to the submission form.
     *
     * @param mixed $submission
     * @param MoodleQuickForm $mform
     * @param stdClass $data
     * @return bool
     */
    public function get_form_elements($submission, MoodleQuickForm $mform, stdClass $data) {
        $cm = $this->assignment->get_course_module();
        $decl = !empty($submission->id) ? manager::get_item_decl(self::ITEMTYPE, (int)$submission->id) : null;
        declaration_form::add_elements($mform, declaration_form::setting((int)$cm->id), $decl);
        return true;
    }

    /**
     * Collect the form data into AI use records.
     *
     * @param stdClass $data
     * @return array [usedai, uses, contribution, confirmed]
     */
    protected function parse(stdClass $data): array {
        return declaration_form::parse($data);
    }

    /**
     * Save the declaration. Incomplete declarations are refused with the reasons.
     *
     * @param stdClass $submission
     * @param stdClass $data
     * @return bool
     */
    public function save(stdClass $submission, stdClass $data) {
        if (!declaration_form::answered($data)) {
            $this->set_error(get_string('err_nodeclaration', 'local_aitransparency'));
            return false;
        }
        [$usedai, $uses, $contribution, $confirmed] = $this->parse($data);
        $cm = $this->assignment->get_course_module();
        $decl = manager::save_student_decl(
            (int)$cm->course,
            (int)$cm->id,
            (int)$submission->userid,
            self::ITEMTYPE,
            (int)$submission->id,
            $usedai,
            $uses,
            $contribution,
            $confirmed
        );
        $problems = manager::declaration_problems($decl, manager::get_setting((int)$cm->id));
        if ($problems) {
            $this->set_error(implode(' ', $problems));
            return false;
        }
        return true;
    }

    /**
     * Stop submission for grading until the declaration is complete.
     *
     * @param stdClass $submission
     * @return bool|string
     */
    public function precheck_submission($submission) {
        $cm = $this->assignment->get_course_module();
        $problems = manager::declaration_problems(
            manager::get_item_decl(self::ITEMTYPE, (int)$submission->id),
            manager::get_setting((int)$cm->id)
        );
        return $problems ? get_string('declare_incomplete', 'local_aitransparency', implode(' ', $problems)) : true;
    }

    /**
     * Lock the declaration when the work is submitted.
     *
     * @param stdClass $submission
     */
    public function submit_for_grading($submission) {
        manager::set_item_status(self::ITEMTYPE, (int)$submission->id, 'submitted');
    }

    /**
     * Reopen the declaration when the submission returns to draft.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function revert_to_draft(stdClass $submission) {
        manager::set_item_status(self::ITEMTYPE, (int)$submission->id, 'draft');
        return true;
    }

    /**
     * Remove the declaration with the submission.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function remove(stdClass $submission) {
        manager::delete_item_decl(self::ITEMTYPE, (int)$submission->id);
        return true;
    }

    /**
     * Carry the declaration into a new attempt as a draft.
     *
     * @param stdClass $oldsubmission
     * @param stdClass $submission
     * @return bool
     */
    public function copy_submission(stdClass $oldsubmission, stdClass $submission) {
        $old = manager::get_item_decl(self::ITEMTYPE, (int)$oldsubmission->id);
        if ($old) {
            $cm = $this->assignment->get_course_module();
            $uses = array_map(fn($u) => (array)$u, $old->uses);
            manager::save_student_decl(
                (int)$cm->course,
                (int)$cm->id,
                (int)$submission->userid,
                self::ITEMTYPE,
                (int)$submission->id,
                (bool)$old->usedai,
                $uses,
                $old->contribution,
                false
            );
        }
        return true;
    }

    /**
     * Badge for the grading table.
     *
     * @param stdClass $submission
     * @param bool $showviewlink
     * @return string
     */
    public function view_summary(stdClass $submission, &$showviewlink) {
        $decl = manager::get_item_decl(self::ITEMTYPE, (int)$submission->id);
        $showviewlink = (bool)$decl;
        return declaration_form::badge($decl);
    }

    /**
     * Full declaration for teachers (and the student on their own submission).
     *
     * @param stdClass $submission
     * @return string
     */
    public function view(stdClass $submission) {
        return declaration_form::render(
            manager::get_item_decl(self::ITEMTYPE, (int)$submission->id),
            $this->assignment->get_context()
        );
    }

    /**
     * The declaration as a PDF, so "Download all submissions" includes it next to the work.
     *
     * @param stdClass $submission
     * @param stdClass $user
     * @return array filename => [content]
     */
    public function get_files(stdClass $submission, stdClass $user) {
        $decl = manager::get_item_decl(self::ITEMTYPE, (int)$submission->id);
        if (!$decl) {
            return [];
        }
        $cm = $this->assignment->get_course_module();
        $pdf = \local_aitransparency\pdf_export::declaration(
            $decl,
            fullname($user),
            format_string($this->assignment->get_instance()->name),
            format_string($this->assignment->get_course()->fullname),
            manager::get_setting((int)$cm->id)
        );
        return [get_string('pdf_filename', 'local_aitransparency') => [$pdf]];
    }

    /**
     * No declaration saved yet.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function is_empty(stdClass $submission) {
        return !manager::get_item_decl(self::ITEMTYPE, (int)$submission->id);
    }

    /**
     * A declaration alone is not work: only count it when no other submission type is enabled.
     *
     * @param stdClass $data
     * @return bool
     */
    public function submission_is_empty(stdClass $data) {
        foreach ($this->assignment->get_submission_plugins() as $plugin) {
            if (
                $plugin->get_type() !== 'aideclaration' && $plugin->is_enabled() && $plugin->is_visible()
                    && $plugin->allow_submissions()
            ) {
                return true;
            }
        }
        return !isset($data->aidecl_usedai);
    }

    /**
     * Data is removed by the local plugin's observer when the activity is deleted.
     *
     * @return bool
     */
    public function delete_instance() {
        return true;
    }
}
