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

namespace quizaccess_aideclaration;

use local_aitransparency\manager;
use mod_quiz\quiz_settings;

#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_aideclaration::class)]
/**
 * Tests for the AI pledge before a quiz attempt.
 *
 * @covers     \quizaccess_aideclaration
 * @package    quizaccess_aideclaration
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rule_test extends \advanced_testcase {
    public function test_rule(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/accessrule/aideclaration/rule.php');
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $quiz = $gen->create_module('quiz', ['course' => $course->id]);
        $quizobj = quiz_settings::create($quiz->id);
        $this->assertNull(\quizaccess_aideclaration::make($quizobj, time(), false));

        manager::save_setting($course->id, $quiz->cmid, ['level' => 'restricted', 'declrequired' => 1]);
        $quizobj = quiz_settings::create($quiz->id);
        $rule = \quizaccess_aideclaration::make($quizobj, time(), false);
        $this->assertInstanceOf(\quizaccess_aideclaration::class, $rule);
        $this->assertStringContainsString('Restricted use', $rule->description());
        $this->assertTrue($rule->is_preflight_check_required(null));
        $errors = $rule->validate_preflight_check([], [], [], null);
        $this->assertArrayHasKey('aidecl_pledge', $errors);
        $this->assertSame([], $rule->validate_preflight_check(['aidecl_pledge' => 1], [], [], null));
        $rule->notify_preflight_check_passed(null);
        $this->assertFalse($rule->is_preflight_check_required(null));
        $rule->current_attempt_finished();
        $this->assertTrue($rule->is_preflight_check_required(null));

        set_config('enabled', 0, 'quizaccess_aideclaration');
        $this->assertNull(\quizaccess_aideclaration::make($quizobj, time(), false));
    }
}
