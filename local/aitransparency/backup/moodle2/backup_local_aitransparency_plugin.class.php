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
 * Backs up AI transparency data with each activity: rules, teacher disclosure, quiz declarations and the poll.
 *
 * Assignment declarations go with each submission, through assignsubmission_aideclaration.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_aitransparency_plugin extends backup_local_plugin {
    /**
     * Data attached to each course module.
     *
     * @return backup_plugin_element
     */
    protected function define_module_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $setting = new backup_nested_element(
            'aitp_setting',
            ['id'],
            ['level', 'allowed', 'markingmode', 'declrequired',
            'evidencerequired', 'pollenabled', 'displaymode', 'timecreated', 'timemodified']
        );
        $decls = new backup_nested_element('aitp_decls');
        $decl = new backup_nested_element(
            'aitp_decl',
            ['id'],
            ['userid', 'role', 'itemtype', 'itemid', 'usedai',
            'contribution', 'confirmed', 'levelsnapshot', 'status', 'flagged', 'timecreated', 'timemodified']
        );
        $uses = new backup_nested_element('aitp_uses');
        $use = new backup_nested_element(
            'aitp_use',
            ['id'],
            ['tool', 'toolother', 'stage', 'purposes', 'extent',
            'location', 'cited', 'checks', 'evidence', 'evidenceurl', 'withinrules', 'sortorder']
        );
        $answers = new backup_nested_element('aitp_pollanswers');
        $answer = new backup_nested_element('aitp_pollans', ['id'], ['answers', 'timecreated']);
        $votes = new backup_nested_element('aitp_pollvotes');
        $vote = new backup_nested_element('aitp_pollvote', ['id'], ['userid', 'timecreated']);
        $resps = new backup_nested_element('aitp_resps');
        $resp = new backup_nested_element('aitp_resp', ['id'], ['action', 'message', 'userid', 'timecreated']);

        $wrapper->add_child($setting);
        $wrapper->add_child($decls);
        $decls->add_child($decl);
        $decl->add_child($uses);
        $uses->add_child($use);
        $wrapper->add_child($answers);
        $answers->add_child($answer);
        $wrapper->add_child($votes);
        $votes->add_child($vote);
        $wrapper->add_child($resps);
        $resps->add_child($resp);

        $setting->set_source_table('local_aitransparency_setting', ['cmid' => backup::VAR_MODID]);
        $userinfo = $this->get_setting_value('userinfo');
        if ($userinfo) {
            // Teacher disclosure and quiz declarations. Assignment declarations travel with each submission.
            $decl->set_source_sql("SELECT * FROM {local_aitransparency_decl}
                                    WHERE cmid = ? AND itemtype <> 'assign_submission'", [backup::VAR_MODID]);
            $answer->set_source_table('local_aitransparency_pollans', ['cmid' => backup::VAR_MODID]);
            $vote->set_source_table('local_aitransparency_pollvote', ['cmid' => backup::VAR_MODID]);
        } else {
            $decl->set_source_sql(
                "SELECT * FROM {local_aitransparency_decl} WHERE cmid = ? AND role = 'teacher'",
                [backup::VAR_MODID]
            );
        }
        $use->set_source_table('local_aitransparency_use', ['declid' => backup::VAR_PARENTID], 'sortorder ASC');
        // Published "You said, we did" responses are course content, so they go with or without user data.
        $resp->set_source_table('local_aitransparency_resp', ['cmid' => backup::VAR_MODID]);

        $decl->annotate_ids('user', 'userid');
        $vote->annotate_ids('user', 'userid');
        $resp->annotate_ids('user', 'userid');
        return $plugin;
    }
}
