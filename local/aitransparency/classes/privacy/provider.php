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

namespace local_aitransparency\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for local_aitransparency.
 *
 * Poll answers are stored without any user id and cannot be linked to a person, so only the
 * "has voted" row is personal data.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** Tables with a userid column, keyed to the module context by cmid. */
    const USERTABLES = [
        'local_aitransparency_decl' => 'userid',
        'local_aitransparency_pollvote' => 'userid',
        'local_aitransparency_resp' => 'userid',
        'local_aitransparency_change' => 'userid',
        'local_aitransparency_setting' => 'usermodified',
    ];

    /**
     * Describe stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_aitransparency_decl', [
            'userid' => 'privacy:metadata:decl:userid',
            'role' => 'privacy:metadata:decl:role',
            'usedai' => 'privacy:metadata:decl:usedai',
            'contribution' => 'privacy:metadata:decl:contribution',
            'confirmed' => 'privacy:metadata:decl:confirmed',
            'flagged' => 'privacy:metadata:decl:flagged',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:decl');
        $collection->add_database_table('local_aitransparency_use', [
            'tool' => 'privacy:metadata:use:tool',
            'stage' => 'privacy:metadata:use:stage',
            'purposes' => 'privacy:metadata:use:purposes',
            'extent' => 'privacy:metadata:use:extent',
            'evidence' => 'privacy:metadata:use:evidence',
            'evidenceurl' => 'privacy:metadata:use:evidenceurl',
        ], 'privacy:metadata:use');
        $collection->add_database_table('local_aitransparency_pollvote', [
            'userid' => 'privacy:metadata:pollvote:userid',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:pollvote');
        $collection->add_database_table('local_aitransparency_resp', [
            'userid' => 'privacy:metadata:resp:userid',
            'message' => 'privacy:metadata:resp:message',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:resp');
        $collection->add_database_table('local_aitransparency_change', [
            'userid' => 'privacy:metadata:change:userid',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:change');
        $collection->add_database_table('local_aitransparency_setting', [
            'usermodified' => 'privacy:metadata:setting:usermodified',
        ], 'privacy:metadata:setting');
        return $collection;
    }

    /**
     * Contexts with data for a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        foreach (self::USERTABLES as $table => $field) {
            $sql = "SELECT ctx.id
                      FROM {{$table}} t
                      JOIN {context} ctx ON ctx.instanceid = t.cmid AND ctx.contextlevel = :lvl
                     WHERE t.{$field} = :userid";
            $list->add_from_sql($sql, ['lvl' => CONTEXT_MODULE, 'userid' => $userid]);
        }
        return $list;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        foreach (self::USERTABLES as $table => $field) {
            $userlist->add_from_sql(
                $field,
                "SELECT {$field} FROM {{$table}} WHERE cmid = :cmid",
                ['cmid' => $context->instanceid]
            );
        }
    }

    /**
     * Export a user's data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cmid = $context->instanceid;
            $sub = [get_string('pluginname', 'local_aitransparency')];
            $decls = [];
            foreach ($DB->get_records('local_aitransparency_decl', ['cmid' => $cmid, 'userid' => $userid]) as $d) {
                $uses = [];
                foreach ($DB->get_records('local_aitransparency_use', ['declid' => $d->id], 'sortorder') as $u) {
                    $uses[] = [
                        'tool' => $u->tool === 'other' ? $u->toolother : $u->tool,
                        'stage' => $u->stage,
                        'purposes' => json_decode((string)$u->purposes, true),
                        'extent' => $u->extent,
                        'location' => $u->location,
                        'cited' => transform::yesno($u->cited),
                        'checks' => json_decode((string)$u->checks, true),
                        'evidence' => $u->evidence,
                        'evidenceurl' => $u->evidenceurl,
                        'withinrules' => transform::yesno($u->withinrules),
                    ];
                }
                $decls[] = [
                    'role' => $d->role,
                    'usedai' => transform::yesno($d->usedai),
                    'contribution' => json_decode((string)$d->contribution, true),
                    'confirmed' => transform::yesno($d->confirmed),
                    'flagged' => transform::yesno($d->flagged),
                    'status' => $d->status,
                    'timemodified' => transform::datetime($d->timemodified),
                    'uses' => $uses,
                ];
            }
            $data = ['declarations' => $decls];
            $vote = $DB->get_record('local_aitransparency_pollvote', ['cmid' => $cmid, 'userid' => $userid]);
            if ($vote) {
                $data['pollvoted'] = transform::datetime($vote->timecreated);
            }
            $resps = $DB->get_records('local_aitransparency_resp', ['cmid' => $cmid, 'userid' => $userid]);
            $data['responses'] = [];
            foreach ($resps as $r) {
                $data['responses'][] = [
                    'action' => $r->action,
                    'message' => $r->message,
                    'timecreated' => transform::datetime($r->timecreated),
                ];
            }
            writer::with_context($context)->export_data($sub, (object)$data);
        }
    }

    /**
     * Delete user data in a module context.
     *
     * @param int $cmid
     * @param int|null $userid null for all users
     */
    protected static function delete_in_cm(int $cmid, ?int $userid): void {
        global $DB;
        $params = ['cmid' => $cmid];
        if ($userid !== null) {
            $params['userid'] = $userid;
        }
        foreach ($DB->get_records('local_aitransparency_decl', $params, '', 'id') as $d) {
            $DB->delete_records('local_aitransparency_use', ['declid' => $d->id]);
        }
        $DB->delete_records('local_aitransparency_decl', $params);
        $DB->delete_records('local_aitransparency_pollvote', $params);
        $DB->delete_records('local_aitransparency_resp', $params);
        if ($userid === null) {
            $DB->set_field('local_aitransparency_change', 'userid', 0, ['cmid' => $cmid]);
            $DB->set_field('local_aitransparency_setting', 'usermodified', 0, ['cmid' => $cmid]);
        } else {
            $DB->set_field('local_aitransparency_change', 'userid', 0, ['cmid' => $cmid, 'userid' => $userid]);
            $DB->set_field(
                'local_aitransparency_setting',
                'usermodified',
                0,
                ['cmid' => $cmid,
                'usermodified' => $userid]
            );
        }
    }

    /**
     * Delete all user data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($context instanceof \context_module) {
            self::delete_in_cm((int)$context->instanceid, null);
        }
    }

    /**
     * Delete one user's data in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_module) {
                self::delete_in_cm((int)$context->instanceid, $userid);
            }
        }
    }

    /**
     * Delete several users' data in one context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            self::delete_in_cm((int)$context->instanceid, (int)$userid);
        }
    }
}
