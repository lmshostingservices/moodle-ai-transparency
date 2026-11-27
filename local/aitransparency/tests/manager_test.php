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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_aitransparency\manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aitransparency\scanner::class)]
/**
 * Tests for the AI transparency core: course check, Accept all, undo, templates, declarations and poll.
 *
 * @covers     \local_aitransparency\manager
 * @covers     \local_aitransparency\scanner
 * @package    local_aitransparency
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class manager_test extends \advanced_testcase {
    /**
     * Course with a teacher and three assignments.
     *
     * @return array
     */
    protected function setup_course(): array {
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $student = $gen->create_and_enrol($course, 'student');
        $missing = $gen->create_module(
            'assign',
            ['course' => $course->id, 'name' => 'Reflective blog',
            'intro' => '<p>Write a 1,000 word blog.</p>']
        );
        $unclear = $gen->create_module(
            'assign',
            ['course' => $course->id, 'name' => 'Quiz prep',
            'intro' => '<p>You must not use ChatGPT for this task.</p>']
        );
        $conflict = $gen->create_module(
            'assign',
            ['course' => $course->id, 'name' => 'Presentation',
            'intro' => '<p>GenAI use is Permitted for images. GenAI is Restricted for writing.</p>']
        );
        return [$course, $teacher, $student, $missing, $unclear, $conflict];
    }

    public function test_detect(): void {
        $this->assertSame(['restricted'], scanner::detect('GenAI use is Restricted in this task.')['levels']);
        $this->assertTrue(scanner::detect('You must not use ChatGPT.')['restrictive']);
        $this->assertFalse(scanner::detect('Write an essay about Canberra.')['aimention']);
        $found = scanner::detect('AI tools are not permitted.');
        $this->assertSame([], $found['levels']);
        $this->assertTrue($found['restrictive']);
    }

    public function test_scan_accept_all_and_undo(): void {
        $this->resetAfterTest();
        [$course, $teacher, , $missing, $unclear, $conflict] = $this->setup_course();
        $this->setUser($teacher);

        $rows = scanner::scan_course($course->id);
        $status = [];
        foreach ($rows as $r) {
            $status[$r->cm->name] = $r->status;
        }
        $this->assertSame('missing', $status['Reflective blog']);
        $this->assertSame('unclear', $status['Quiz prep']);
        $this->assertSame('conflict', $status['Presentation']);

        [$count, $batch] = scanner::accept_all($course->id);
        $this->assertSame(2, $count, 'Conflict needs a choice, so only two are applied');
        $this->assertSame('restricted', manager::get_setting($missing->cmid)->level);
        $this->assertSame('restricted', manager::get_setting($unclear->cmid)->level);
        $this->assertNull(manager::get_setting($conflict->cmid));

        // Next scan: level set, teacher disclosure missing.
        $rows = scanner::scan_course($course->id);
        $byname = [];
        foreach ($rows as $r) {
            $byname[$r->cm->name] = $r;
        }
        $this->assertSame('nodisclosure', $byname['Reflective blog']->status);
        [$count2] = scanner::accept_all($course->id);
        $this->assertSame(2, $count2);
        $this->assertSame(0, (int)manager::get_teacher_decl($missing->cmid)->usedai);

        // Undo the last batch (the disclosures), then the first (the levels).
        $last = manager::last_batch($course->id);
        $this->assertSame(2, manager::undo_batch($course->id, $last->batchid));
        $this->assertNull(manager::get_teacher_decl($missing->cmid));
        $this->assertSame(2, manager::undo_batch($course->id, $batch));
        $this->assertNull(manager::get_setting($missing->cmid));
    }

    public function test_written_statement_and_undo(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $teacher, , $missing] = $this->setup_course();
        $this->setUser($teacher);
        $batch = manager::new_batchid();
        manager::save_setting($course->id, $missing->cmid, ['level' => 'guided', 'displaymode' => 'written'], $batch);
        $intro = $DB->get_field('assign', 'intro', ['id' => $missing->id]);
        $this->assertTrue(manager::has_statement($intro));
        $this->assertStringContainsString('Write a 1,000 word blog.', $intro);
        // Saving again refreshes rather than duplicating.
        manager::save_setting($course->id, $missing->cmid, ['level' => 'restricted']);
        $intro = $DB->get_field('assign', 'intro', ['id' => $missing->id]);
        $this->assertSame(1, substr_count($intro, 'data-aitransparency="1"'));
        manager::undo_batch($course->id, $batch);
        $this->assertSame('<p>Write a 1,000 word blog.</p>', $DB->get_field('assign', 'intro', ['id' => $missing->id]));
    }

    public function test_template_and_teacher_sentences(): void {
        $this->resetAfterTest();
        [$course, $teacher, , $missing] = $this->setup_course();
        $this->setUser($teacher);
        manager::save_setting($course->id, $missing->cmid, ['level' => 'guided']);
        manager::apply_template($course->id, $missing->cmid, 'feedback', 'claude');
        $setting = manager::get_setting($missing->cmid);
        $this->assertSame('feedback', $setting->markingmode);
        $sentences = manager::teacher_sentences(manager::get_teacher_decl($missing->cmid), $setting);
        $this->assertStringContainsString('Claude', $sentences[0]);
        $this->assertContains(get_string('humangrades', 'local_aitransparency'), $sentences);
    }

    public function test_student_declaration_rules(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $missing] = $this->setup_course();
        $this->setUser($teacher);
        manager::save_setting(
            $course->id,
            $missing->cmid,
            ['level' => 'guided',
            'allowed' => ['brainstorm', 'structure']]
        );
        $uses = [
            ['tool' => 'grok', 'stage' => 'planning', 'purposes' => ['brainstorm'], 'extent' => 1],
            ['tool' => 'grammarly', 'stage' => 'revising', 'purposes' => ['editwriting'], 'extent' => 2, 'cited' => 1,
                'evidence' => 'Prompt: fix my paragraph'],
            ['tool' => 'studiosity', 'stage' => 'revising', 'purposes' => ['editwriting'], 'extent' => 1],
        ];
        $decl = manager::save_student_decl(
            $course->id,
            $missing->cmid,
            $student->id,
            'assign_submission',
            99,
            true,
            $uses,
            ['ideas', 'bogus'],
            true
        );
        $this->assertSame(1, (int)$decl->flagged);
        $this->assertSame([1, 0, 1], array_map(fn($u) => (int)$u->withinrules, $decl->uses));
        $this->assertSame(['ideas'], $decl->contribution);
        $this->assertSame([], manager::declaration_problems($decl, manager::get_setting($missing->cmid)));
        $this->assertStringContainsString('Grok', manager::acknowledgement($decl));
        $this->assertCount(2, manager::apa_references($decl), 'Studiosity is exempt from referencing');

        // Extent 2 without citation or evidence is refused.
        $decl = manager::save_student_decl(
            $course->id,
            $missing->cmid,
            $student->id,
            'assign_submission',
            99,
            true,
            [['tool' => 'chatgpt', 'purposes' => ['brainstorm'], 'extent' => 3]],
            [],
            false
        );
        $this->assertCount(3, manager::declaration_problems($decl, manager::get_setting($missing->cmid)));
    }

    public function test_get_student_decls_matches_single_loads(): void {
        $this->resetAfterTest();
        [$course, $teacher, $student, $missing] = $this->setup_course();
        $gen = $this->getDataGenerator();
        $other = $gen->create_and_enrol($course, 'student');
        $quiet = $gen->create_and_enrol($course, 'student');
        $this->setUser($teacher);
        manager::save_setting($course->id, $missing->cmid, ['level' => 'guided']);
        $uses = [
            ['tool' => 'chatgpt', 'stage' => 'planning', 'purposes' => ['brainstorm'], 'extent' => 1],
            ['tool' => 'grammarly', 'stage' => 'revising', 'purposes' => ['editwriting'], 'extent' => 1, 'checks' => ['facts']],
        ];
        manager::save_student_decl(
            $course->id,
            $missing->cmid,
            $student->id,
            'assign_submission',
            101,
            true,
            $uses,
            ['ideas'],
            true
        );
        manager::save_student_decl($course->id, $missing->cmid, $other->id, 'assign_submission', 102, false, [], [], true);

        $all = manager::get_student_decls($missing->cmid, 'assign_submission', [$student->id, $other->id, $quiet->id]);
        $this->assertEqualsCanonicalizing([$student->id, $other->id], array_keys($all));
        foreach ([$student->id => 101, $other->id => 102] as $userid => $itemid) {
            $single = manager::get_item_decl('assign_submission', $itemid);
            $this->assertEquals($single, $all[$userid]);
        }
        $this->assertSame(['brainstorm'], $all[$student->id]->uses[0]->purposes);
        $this->assertSame(['facts'], $all[$student->id]->uses[1]->checks);

        // Only the requested users are returned, so a group filter is respected.
        $onlyother = manager::get_student_decls($missing->cmid, 'assign_submission', [$other->id]);
        $this->assertSame([(int)$other->id], array_keys($onlyother));
        $this->assertSame([], manager::get_student_decls($missing->cmid, 'assign_submission', []));
    }

    public function test_poll_is_anonymous_and_once_only(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $teacher, $student, $missing] = $this->setup_course();
        $this->setUser($teacher);
        manager::save_setting($course->id, $missing->cmid, ['level' => 'restricted']);
        $this->assertTrue(
            manager::record_vote($missing->cmid, $student->id, ['level' => 'toostrict', 'clear' => 'clear',
            'comfortcreate' => 4, 'want' => ['translate', 'nonsense']])
        );
        $this->assertFalse(manager::record_vote($missing->cmid, $student->id, ['level' => 'aboutright']));
        $ans = $DB->get_records('local_aitransparency_pollans', ['cmid' => $missing->cmid]);
        $this->assertCount(1, $ans);
        $this->assertArrayNotHasKey('userid', (array)reset($ans));
        $results = poll::results($missing->cmid);
        $this->assertSame(1, $results->count);
        $this->assertFalse($results->shown);
        $this->assertSame(['translate' => 1], $results->wantraw);
    }

    public function test_tools_catalogue(): void {
        $this->resetAfterTest();
        foreach (
            ['chatgpt', 'claude', 'grok', 'gemini', 'copilot', 'perplexity', 'metaai', 'deepseek', 'quillbot',
                'midjourney', 'githubcopilot', 'other'] as $key
        ) {
            $this->assertArrayHasKey($key, vocab::tools());
        }
        set_config('extratools', "mytool|My Tool|Acme|https://example.com\nbad line", 'local_aitransparency');
        set_config('disabledtools', 'snapmyai', 'local_aitransparency');
        $tools = vocab::tools();
        $this->assertSame('My Tool', $tools['mytool'][0]);
        $this->assertArrayNotHasKey('snapmyai', $tools);
        $this->assertSame('other', array_key_last(vocab::tool_options()));
    }

    public function test_privacy_delete_user(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $teacher, $student, $missing] = $this->setup_course();
        $this->setUser($teacher);
        manager::save_setting($course->id, $missing->cmid, ['level' => 'permitted']);
        manager::save_student_decl(
            $course->id,
            $missing->cmid,
            $student->id,
            'assign_submission',
            5,
            true,
            [['tool' => 'claude', 'purposes' => ['explain'], 'extent' => 0]],
            [],
            true
        );
        manager::record_vote($missing->cmid, $student->id, ['level' => 'aboutright']);
        $context = \context_module::instance($missing->cmid);
        $list = \local_aitransparency\privacy\provider::get_contexts_for_userid($student->id);
        $this->assertContains((int)$context->id, array_map('intval', $list->get_contextids()));
        $approved = new \core_privacy\local\request\approved_contextlist($student, 'local_aitransparency', [$context->id]);
        \local_aitransparency\privacy\provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists('local_aitransparency_decl', ['userid' => $student->id]));
        $this->assertFalse($DB->record_exists('local_aitransparency_pollvote', ['userid' => $student->id]));
        $this->assertSame(1, $DB->count_records('local_aitransparency_pollans'), 'Anonymous answers stay');
    }
}
