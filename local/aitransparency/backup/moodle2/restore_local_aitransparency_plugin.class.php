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
 * Restores AI transparency data for each activity.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_aitransparency_plugin extends restore_local_plugin {
    /** @var int id of the declaration being restored */
    protected $declid = 0;

    /**
     * Paths handled at module level.
     *
     * @return restore_path_element[]
     */
    protected function define_module_plugin_structure() {
        return [
            new restore_path_element('aitp_setting', $this->get_pathfor('/aitp_setting')),
            new restore_path_element('aitp_decl', $this->get_pathfor('/aitp_decls/aitp_decl')),
            new restore_path_element('aitp_use', $this->get_pathfor('/aitp_decls/aitp_decl/aitp_uses/aitp_use')),
            new restore_path_element('aitp_pollans', $this->get_pathfor('/aitp_pollanswers/aitp_pollans')),
            new restore_path_element('aitp_pollvote', $this->get_pathfor('/aitp_pollvotes/aitp_pollvote')),
            new restore_path_element('aitp_resp', $this->get_pathfor('/aitp_resps/aitp_resp')),
        ];
    }

    /**
     * New course module id and course id.
     *
     * @return array [cmid, courseid]
     */
    protected function target(): array {
        return [(int)$this->task->get_moduleid(), (int)$this->task->get_courseid()];
    }

    /**
     * Restore the rules.
     *
     * @param array $data
     */
    public function process_aitp_setting($data) {
        global $DB, $USER;
        [$cmid, $courseid] = $this->target();
        $data = (object)$data;
        unset($data->id);
        $data->cmid = $cmid;
        $data->courseid = $courseid;
        $data->usermodified = $USER->id;
        $DB->delete_records('local_aitransparency_setting', ['cmid' => $cmid]);
        $DB->insert_record('local_aitransparency_setting', $data);
    }

    /**
     * Restore a teacher disclosure or quiz declaration.
     *
     * @param array $data
     */
    public function process_aitp_decl($data) {
        global $DB;
        [$cmid, $courseid] = $this->target();
        $data = (object)$data;
        $this->declid = 0;
        $data->userid = $this->get_mappingid('user', $data->userid, 0);
        if ($data->role === 'student') {
            if (!$data->userid) {
                return;
            }
            // Declarations made on the activity page point at the activity.
            $data->itemid = $cmid;
        }
        unset($data->id);
        $data->cmid = $cmid;
        $data->courseid = $courseid;
        if ($data->role === 'teacher') {
            $DB->delete_records_select(
                'local_aitransparency_use',
                'declid IN (SELECT id FROM {local_aitransparency_decl}
                WHERE cmid = ? AND role = ?)',
                [$cmid, 'teacher']
            );
            $DB->delete_records('local_aitransparency_decl', ['cmid' => $cmid, 'role' => 'teacher']);
        }
        $this->declid = $DB->insert_record('local_aitransparency_decl', $data);
    }

    /**
     * Restore one AI use record.
     *
     * @param array $data
     */
    public function process_aitp_use($data) {
        global $DB;
        if (!$this->declid) {
            return;
        }
        $data = (object)$data;
        unset($data->id);
        $data->declid = $this->declid;
        $DB->insert_record('local_aitransparency_use', $data);
    }

    /**
     * Restore an anonymous poll answer.
     *
     * @param array $data
     */
    public function process_aitp_pollans($data) {
        global $DB;
        $data = (object)$data;
        unset($data->id);
        $data->cmid = $this->target()[0];
        $DB->insert_record('local_aitransparency_pollans', $data);
    }

    /**
     * Restore the record that a student voted.
     *
     * @param array $data
     */
    public function process_aitp_pollvote($data) {
        global $DB;
        $data = (object)$data;
        $data->userid = $this->get_mappingid('user', $data->userid, 0);
        $cmid = $this->target()[0];
        if (!$data->userid || $DB->record_exists('local_aitransparency_pollvote', ['cmid' => $cmid, 'userid' => $data->userid])) {
            return;
        }
        unset($data->id);
        $data->cmid = $cmid;
        $DB->insert_record('local_aitransparency_pollvote', $data);
    }

    /**
     * Restore a "You said, we did" response.
     *
     * @param array $data
     */
    public function process_aitp_resp($data) {
        global $DB, $USER;
        $data = (object)$data;
        unset($data->id);
        $data->cmid = $this->target()[0];
        $data->userid = $this->get_mappingid('user', $data->userid, $USER->id);
        $DB->insert_record('local_aitransparency_resp', $data);
    }
}
