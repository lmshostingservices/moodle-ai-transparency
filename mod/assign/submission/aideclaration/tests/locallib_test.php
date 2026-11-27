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

namespace assignsubmission_aideclaration;

use local_aitransparency\manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/locallib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\assign_submission_aideclaration::class)]
/**
 * Tests for the AI use declaration submission plugin.
 *
 * @covers     \assign_submission_aideclaration
 * @package    assignsubmission_aideclaration
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class locallib_test extends \advanced_testcase {
    public function test_save_precheck_and_summary(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $student = $gen->create_and_enrol($course, 'student');
        $instance = $gen->create_module(
            'assign',
            ['course' => $course->id,
            'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_aideclaration_enabled' => 1]
        );
        $this->setUser($teacher);
        manager::save_setting($course->id, $instance->cmid, ['level' => 'guided', 'allowed' => ['brainstorm']]);

        $this->setUser($student);
        [, $cm] = get_course_and_cm_from_cmid($instance->cmid);
        $assign = new \assign(\context_module::instance($cm->id), $cm, $course);
        $plugin = $assign->get_submission_plugin_by_type('aideclaration');
        $this->assertNotEmpty($plugin->is_enabled());
        $submission = $assign->get_user_submission($student->id, true);

        // Nothing declared yet: precheck blocks submission.
        $this->assertIsString($plugin->precheck_submission($submission));

        // Missing confirmations are refused.
        $data = (object)['aidecl_usedai' => 'yes', 'aidecl_count' => 1, 'aidecl_tool' => ['perplexity'],
            'aidecl_stage' => ['finding'], 'aidecl_purposes' => [['findinfo']], 'aidecl_extent' => ['1'],
            'aidecl_contrib' => ['writing' => 1, 'analysis' => 0]];
        $this->assertFalse($plugin->save($submission, $data));

        $data->aidecl_confirm1 = 1;
        $data->aidecl_confirm2 = 1;
        $this->assertTrue($plugin->save($submission, $data));
        $this->assertTrue($plugin->precheck_submission($submission));

        $decl = manager::get_item_decl('assign_submission', (int)$submission->id);
        $this->assertSame(['writing'], $decl->contribution);
        $this->assertSame(1, (int)$decl->flagged, 'Finding information is not allowed here');

        $show = false;
        $summary = $plugin->view_summary($submission, $show);
        $this->assertTrue($show);
        $this->assertStringContainsString('outside rules', $summary);

        $this->setUser($teacher);
        $html = $plugin->view($submission);
        $this->assertStringContainsString('Perplexity', $html);
        $this->assertStringContainsString(get_string('lvc_title', 'local_aitransparency'), $html);

        $files = $plugin->get_files($submission, $student);
        $this->assertCount(1, $files);
        $pdf = reset($files)[0];
        $this->assertStringStartsWith('%PDF-', $pdf);
        file_put_contents(getenv('AITP_PDF_OUT') ?: '/dev/null', $pdf);

        $plugin->submit_for_grading($submission);
        $this->assertSame('submitted', manager::get_item_decl('assign_submission', (int)$submission->id)->status);
        $plugin->remove($submission);
        $this->assertNull(manager::get_item_decl('assign_submission', (int)$submission->id));
    }

    public function test_not_used(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $student = $gen->create_and_enrol($course, 'student');
        $instance = $gen->create_module(
            'assign',
            ['course' => $course->id,
            'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_aideclaration_enabled' => 1]
        );
        $this->setUser($student);
        [, $cm] = get_course_and_cm_from_cmid($instance->cmid);
        $assign = new \assign(\context_module::instance($cm->id), $cm, $course);
        $plugin = $assign->get_submission_plugin_by_type('aideclaration');
        $submission = $assign->get_user_submission($student->id, true);
        $this->assertTrue(
            $plugin->save($submission, (object)['aidecl_usedai' => 'no', 'aidecl_confirm1' => 1,
            'aidecl_confirm2' => 1])
        );
        $show = false;
        $this->assertStringContainsString(
            get_string('badge_noai', 'local_aitransparency'),
            $plugin->view_summary($submission, $show)
        );
        $this->assertTrue(
            $plugin->submission_is_empty((object)['aidecl_usedai' => 'no']),
            'A declaration alone is not work when online text is enabled'
        );
    }
}
