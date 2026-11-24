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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_aitransparency\privacy\provider;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_aitransparency\privacy\provider::class)]
/**
 * Privacy export and delete, including declarations made on a quiz page.
 *
 * @covers     \local_aitransparency\privacy\provider
 * @package    local_aitransparency
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class privacy_test extends \core_privacy\tests\provider_testcase {
    /**
     * Two students who declared on a quiz, one of whom voted.
     *
     * @return array
     */
    protected function make_data(): array {
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $s1 = $gen->create_and_enrol($course, 'student');
        $s2 = $gen->create_and_enrol($course, 'student');
        $quiz = $gen->create_module('quiz', ['course' => $course->id]);
        manager::save_setting($course->id, $quiz->cmid, ['level' => 'guided']);
        foreach ([$s1, $s2] as $s) {
            manager::save_student_decl(
                $course->id,
                $quiz->cmid,
                $s->id,
                manager::ITEM_MODULE,
                $quiz->cmid,
                true,
                [['tool' => 'chatgpt', 'stage' => 'drafting', 'purposes' => ['feedback'], 'extent' => 1]],
                [],
                true
            );
        }
        manager::record_vote($quiz->cmid, $s1->id, ['level' => 'same']);
        return [$course, $s1, $s2, $quiz, \context_module::instance($quiz->cmid)];
    }

    public function test_contexts_and_export(): void {
        $this->resetAfterTest();
        [, $s1, , , $ctx] = $this->make_data();
        $list = provider::get_contexts_for_userid($s1->id);
        $this->assertContains((int)$ctx->id, array_map('intval', $list->get_contextids()));
        $users = new userlist($ctx, 'local_aitransparency');
        provider::get_users_in_context($users);
        $this->assertCount(2, $users->get_userids());
        provider::export_user_data(new approved_contextlist($s1, 'local_aitransparency', [$ctx->id]));
        $data = writer::with_context($ctx)->get_data([get_string('pluginname', 'local_aitransparency')]);
        $this->assertCount(1, $data->declarations);
        $this->assertSame('chatgpt', $data->declarations[0]['uses'][0]['tool']);
        $this->assertObjectHasProperty('pollvoted', $data);
    }

    public function test_delete_user(): void {
        global $DB;
        $this->resetAfterTest();
        [, $s1, $s2, $quiz, $ctx] = $this->make_data();
        provider::delete_data_for_user(new approved_contextlist($s1, 'local_aitransparency', [$ctx->id]));
        $this->assertNull(manager::get_item_decl(manager::ITEM_MODULE, $quiz->cmid, $s1->id));
        $this->assertNotNull(manager::get_item_decl(manager::ITEM_MODULE, $quiz->cmid, $s2->id));
        $this->assertFalse(manager::has_voted($quiz->cmid, $s1->id));
        // Anonymous answers stay: they are not linked to anyone.
        $this->assertSame(1, $DB->count_records('local_aitransparency_pollans', ['cmid' => $quiz->cmid]));
        $this->assertSame(1, $DB->count_records('local_aitransparency_use'));
    }

    public function test_delete_users_and_context(): void {
        global $DB;
        $this->resetAfterTest();
        [, $s1, $s2, $quiz, $ctx] = $this->make_data();
        provider::delete_data_for_users(new approved_userlist($ctx, 'local_aitransparency', [$s2->id]));
        $this->assertNull(manager::get_item_decl(manager::ITEM_MODULE, $quiz->cmid, $s2->id));
        provider::delete_data_for_all_users_in_context($ctx);
        $this->assertSame(0, $DB->count_records('local_aitransparency_decl', ['cmid' => $quiz->cmid]));
        $this->assertSame(0, $DB->count_records('local_aitransparency_use'));
    }
}
