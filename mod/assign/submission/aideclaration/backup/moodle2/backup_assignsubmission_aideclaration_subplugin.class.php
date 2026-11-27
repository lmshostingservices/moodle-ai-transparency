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
 * Backs up each submission's AI declaration and its AI use records.
 *
 * @package    assignsubmission_aideclaration
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_assignsubmission_aideclaration_subplugin extends backup_subplugin {
    /**
     * Declaration attached to the submission element.
     *
     * @return backup_subplugin_element
     */
    protected function define_submission_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $decl = new backup_nested_element(
            'aidecl',
            ['id'],
            ['userid', 'itemid', 'usedai', 'contribution', 'confirmed',
            'levelsnapshot', 'status', 'flagged', 'timecreated', 'timemodified']
        );
        $uses = new backup_nested_element('aidecl_uses');
        $use = new backup_nested_element(
            'aidecl_use',
            ['id'],
            ['tool', 'toolother', 'stage', 'purposes', 'extent',
            'location', 'cited', 'checks', 'evidence', 'evidenceurl', 'withinrules', 'sortorder']
        );
        $subplugin->add_child($wrapper);
        $wrapper->add_child($decl);
        $decl->add_child($uses);
        $uses->add_child($use);

        $decl->set_source_sql(
            "SELECT * FROM {local_aitransparency_decl}
                                WHERE itemtype = 'assign_submission' AND role = 'student' AND itemid = ?",
            [backup::VAR_PARENTID]
        );
        $use->set_source_table('local_aitransparency_use', ['declid' => backup::VAR_PARENTID], 'sortorder ASC');
        $decl->annotate_ids('user', 'userid');
        return $subplugin;
    }
}
