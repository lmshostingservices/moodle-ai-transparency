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
 * Restores each submission's AI declaration and its AI use records.
 *
 * @package    assignsubmission_aideclaration
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_assignsubmission_aideclaration_subplugin extends restore_subplugin {
    /** @var int id of the declaration being restored */
    protected $declid = 0;

    /**
     * Paths under the submission element.
     *
     * @return restore_path_element[]
     */
    protected function define_submission_subplugin_structure() {
        return [
            new restore_path_element($this->get_namefor('decl'), $this->get_pathfor('/aidecl')),
            new restore_path_element($this->get_namefor('use'), $this->get_pathfor('/aidecl/aidecl_uses/aidecl_use')),
        ];
    }

    /**
     * Restore one declaration against the new submission.
     *
     * @param array $data
     */
    public function process_assignsubmission_aideclaration_decl($data) {
        global $DB;
        $data = (object)$data;
        $this->declid = 0;
        $submissionid = $this->get_mappingid('submission', $data->itemid, 0);
        if (!$submissionid) {
            return;
        }
        unset($data->id);
        $data->userid = $this->get_mappingid('user', $data->userid, 0);
        $data->role = 'student';
        $data->itemtype = 'assign_submission';
        $data->itemid = $submissionid;
        $data->cmid = $this->task->get_moduleid();
        $data->courseid = $this->task->get_courseid();
        $this->declid = $DB->insert_record('local_aitransparency_decl', $data);
    }

    /**
     * Restore one AI use record.
     *
     * @param array $data
     */
    public function process_assignsubmission_aideclaration_use($data) {
        global $DB;
        if (!$this->declid) {
            return;
        }
        $data = (object)$data;
        unset($data->id);
        $data->declid = $this->declid;
        $DB->insert_record('local_aitransparency_use', $data);
    }
}
