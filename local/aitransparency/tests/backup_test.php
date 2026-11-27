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

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_local_aitransparency_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_local_aitransparency_plugin::class)]
/**
 * Backup, restore and duplicate keep AI rules, declarations and poll data.
 *
 * @covers     \backup_local_aitransparency_plugin
 * @covers     \restore_local_aitransparency_plugin
 * @package    local_aitransparency
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class backup_test extends \advanced_testcase {
    /**
     * Load backup libraries.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
    }

    /**
     * A course with a quiz and an assignment that have AI data.
     *
     * @return array
     */
    protected function make_course(): array {
        global $DB;
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $student = $gen->create_and_enrol($course, 'student');
        $quiz = $gen->create_module('quiz', ['course' => $course->id, 'name' => 'Week 3 quiz']);
        $this->setUser($teacher);
        manager::save_setting($course->id, $quiz->cmid, ['level' => 'guided', 'pollenabled' => 1]);
        manager::apply_template($course->id, $quiz->cmid, array_key_first(vocab::TEMPLATES));
        manager::save_student_decl(
            $course->id,
            $quiz->cmid,
            $student->id,
            manager::ITEM_MODULE,
            $quiz->cmid,
            true,
            [['tool' => 'claude', 'stage' => 'planning', 'purposes' => ['brainstorm'], 'extent' => 1,
            'cited' => 1,
            'checks' => [],
            'evidence' => 'Asked for topic ideas']],
            ['ownwords'],
            true
        );
        manager::record_vote($quiz->cmid, $student->id, ['level' => 'same', 'clear' => 'yes']);
        $DB->insert_record(
            'local_aitransparency_resp',
            (object)['cmid' => $quiz->cmid, 'action' => 'kept',
            'message' => 'You said the rules were clear, so we kept them.', 'userid' => $teacher->id,
            'timecreated' => time()]
        );
        $this->setAdminUser();
        return [$course, $teacher, $student, $quiz];
    }

    /**
     * Back up and restore a course into a new course.
     *
     * @param int $courseid
     * @param bool $users
     * @return int new course id
     */
    protected function backup_restore(int $courseid, bool $users): int {
        global $USER, $CFG;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $courseid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value($users);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        $catid = $this->getDataGenerator()->create_category()->id;
        $newid = \restore_dbops::create_new_course('Restored', 'R' . random_string(4), $catid);
        $rc = new \restore_controller(
            $backupid,
            $newid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        if ($rc->get_plan()->setting_exists('users')) {
            $rc->get_plan()->get_setting('users')->set_value($users);
        }
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newid;
    }

    public function test_backup_restore_with_users(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, , $student] = $this->make_course();
        $newid = $this->backup_restore($course->id, true);
        $cm = get_fast_modinfo($newid)->get_instances_of('quiz');
        $cm = reset($cm);
        $setting = manager::get_setting((int)$cm->id);
        $this->assertSame('guided', $setting->level);
        $this->assertNotNull(manager::get_teacher_decl((int)$cm->id));
        $decl = manager::get_item_decl(manager::ITEM_MODULE, (int)$cm->id, (int)$student->id);
        $this->assertNotNull($decl);
        $this->assertCount(1, $decl->uses);
        $this->assertSame('claude', reset($decl->uses)->tool);
        $this->assertSame(1, $DB->count_records('local_aitransparency_pollans', ['cmid' => $cm->id]));
        $this->assertTrue(manager::has_voted((int)$cm->id, (int)$student->id));
        $this->assertNotNull(manager::latest_response((int)$cm->id));
        // The original is untouched.
        $this->assertSame(2, $DB->count_records('local_aitransparency_decl', ['courseid' => $course->id]));
    }

    public function test_backup_restore_without_users(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course] = $this->make_course();
        $newid = $this->backup_restore($course->id, false);
        $cms = get_fast_modinfo($newid)->get_instances_of('quiz');
        $cm = reset($cms);
        $this->assertSame('guided', manager::get_setting((int)$cm->id)->level);
        $this->assertNotNull(manager::get_teacher_decl((int)$cm->id));
        $this->assertSame(0, $DB->count_records('local_aitransparency_decl', ['cmid' => $cm->id, 'role' => 'student']));
        $this->assertSame(0, $DB->count_records('local_aitransparency_pollvote', ['cmid' => $cm->id]));
        $this->assertNotNull(manager::latest_response((int)$cm->id));
    }

    public function test_duplicate_activity(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, , , $quiz] = $this->make_course();
        if (
            class_exists(\core_courseformat\local\cmactions::class)
                && method_exists(\core_courseformat\local\cmactions::class, 'duplicate')
        ) {
            $newcm = (new \core_courseformat\local\cmactions($course))->duplicate((int)$quiz->cmid);
        } else {
            $newcm = duplicate_module($course, get_coursemodule_from_id('quiz', $quiz->cmid));
        }
        $setting = manager::get_setting((int)$newcm->id);
        $this->assertSame('guided', $setting->level);
        $this->assertNotNull(manager::get_teacher_decl((int)$newcm->id));
        $this->assertSame(0, $DB->count_records('local_aitransparency_decl', ['cmid' => $newcm->id, 'role' => 'student']));
    }
}
