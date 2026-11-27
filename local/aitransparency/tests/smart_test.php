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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_aitransparency\smart::class)]
/**
 * Tests for the AI-smart assessment check.
 *
 * @covers     \local_aitransparency\smart
 * @package    local_aitransparency
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class smart_test extends \advanced_testcase {
    /**
     * Course, teacher and one assignment with the given description.
     *
     * @param string $intro
     * @return array [course, cm]
     */
    protected function make(string $intro): array {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $a = $gen->create_module('assign', ['course' => $course->id, 'intro' => $intro]);
        return [$course, get_fast_modinfo($course)->get_cm($a->cmid)];
    }

    /**
     * Each criterion's own wording is recognised as meeting that criterion, at every level.
     */
    public function test_wording_meets_its_own_criterion(): void {
        $this->resetAfterTest();
        foreach (vocab::LEVELS as $level) {
            foreach (smart::criteria_for($level) as $key) {
                if ($key === 'rules') {
                    continue;
                }
                $text = smart::wording($key, $level);
                $this->assertMatchesRegularExpression(smart::CRITERIA[$key][0], $text, "$key at $level");
            }
        }
    }

    /**
     * A bare "write an essay" task scores low; a well designed task scores high.
     */
    public function test_analyse_scores(): void {
        [, $cm] = $this->make('<p>Write a 1,500-word essay on climate policy.</p>');
        $r = smart::analyse($cm, null);
        $this->assertEquals('restricted', $r->level);
        $this->assertNotContains('aiskill', array_column($r->items, 'key'));
        $this->assertEquals(0, $r->score);
        $this->assertEquals('needswork', $r->band);
        $this->assertCount(7, $r->open);

        [$course, $cm] = $this->make(
            '<p>This task builds your ability to analyse policy. Use your own workplace as the case. '
            . 'Submit your plan and a draft. Ask a GenAI tool for a summary and critically evaluate the output. '
            . 'Reflect on what you learned. Reference all sources in APA. Present your findings in class. '
            . 'Include your best prompt.</p>'
        );
        manager::save_setting($course->id, (int)$cm->id, ['level' => 'permitted']);
        $r = smart::analyse($cm, manager::get_setting((int)$cm->id));
        $this->assertEquals($r->total, $r->score);
        $this->assertEquals('smart', $r->band);
        $this->assertSame([], $r->open);
        $process = array_values(array_filter($r->items, fn($i) => $i->key === 'process'))[0];
        $this->assertStringContainsString('draft', $process->evidence);
    }

    /**
     * Add all writes one block, ticks every criterion, and can be undone.
     */
    public function test_add_all_and_undo(): void {
        global $DB;
        [$course, $cm] = $this->make('<p>Write an essay.</p>');
        manager::save_setting($course->id, (int)$cm->id, ['level' => 'guided']);
        $r = smart::analyse($cm, manager::get_setting((int)$cm->id));
        $batch = manager::new_batchid();
        $this->assertEquals(count($r->open), smart::add((int)$cm->id, $r->open, $batch));
        $intro = $DB->get_field('assign', 'intro', ['id' => $cm->instance]);
        $this->assertStringStartsWith('<p>Write an essay.</p>', $intro);
        $this->assertEquals(1, substr_count($intro, 'data-aitransparency-smart="1"'));
        $this->assertStringContainsString(get_string('smart_blocktitle', 'local_aitransparency'), $intro);
        // The added wording mentions AI, but it must not change the course check's reading of the teacher's text.
        $found = scanner::detect(scanner::plain(manager::module_texts($cm)));
        $this->assertFalse($found['aimention']);
        $after = smart::analyse($cm, manager::get_setting((int)$cm->id));
        $this->assertEquals($after->total, $after->score);

        // Adding again changes nothing; adding one more later keeps a single block in checklist order.
        $this->assertEquals(0, smart::add((int)$cm->id, $r->open, manager::new_batchid()));

        manager::undo_batch($course->id, $batch);
        $this->assertEquals('<p>Write an essay.</p>', $DB->get_field('assign', 'intro', ['id' => $cm->instance]));
    }

    /**
     * Adding one at a time builds a single ordered block.
     */
    public function test_add_one_at_a_time(): void {
        global $DB;
        [, $cm] = $this->make('<p>Write an essay.</p>');
        smart::add((int)$cm->id, ['reflection'], manager::new_batchid());
        smart::add((int)$cm->id, ['purpose'], manager::new_batchid());
        $intro = $DB->get_field('assign', 'intro', ['id' => $cm->instance]);
        $this->assertEquals(1, substr_count($intro, 'data-aitransparency-smart="1"'));
        $this->assertLessThan(strpos($intro, 'data-aitp-smart="reflection"'), strpos($intro, 'data-aitp-smart="purpose"'));
        $this->assertEquals(['purpose', 'reflection'], smart::added_keys($intro));
    }

    /**
     * Restricted tasks get the "critique a supplied AI answer" variant.
     */
    public function test_restricted_variant(): void {
        $this->assertNotEquals(smart::wording('critique', 'guided'), smart::wording('critique', 'restricted'));
        $this->assertEquals(
            get_string('smart_add_critique_restricted', 'local_aitransparency'),
            smart::wording('critique', 'restricted')
        );
        $this->assertEquals(
            get_string('smart_add_reflection', 'local_aitransparency'),
            smart::wording('reflection', 'restricted')
        );
    }

    /**
     * Hiding a suggestion survives the course check and undo, and is skipped by add all.
     */
    public function test_hide_survives_course_check(): void {
        [$course, $cm] = $this->make('<p>Write an essay.</p>');
        smart::reject((int)$cm->id, 'explain');
        scanner::scan_course($course->id);
        $r = smart::analyse($cm, null);
        $this->assertNotContains('explain', $r->open);
        $explain = array_values(array_filter($r->items, fn($i) => $i->key === 'explain'))[0];
        $this->assertEquals('rejected', $explain->state);

        $batch = manager::new_batchid();
        [$added, $changed] = smart::add_all_course($course->id, $batch);
        $this->assertEquals(1, $changed);
        $this->assertEquals(count($r->open), $added);
        manager::undo_batch($course->id, $batch);
        $r = smart::analyse($cm, null);
        $this->assertNotContains('explain', $r->open);

        smart::restore((int)$cm->id, 'explain');
        $this->assertContains('explain', smart::analyse($cm, null)->open);
    }
}
