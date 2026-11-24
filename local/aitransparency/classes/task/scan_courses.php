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

namespace local_aitransparency\task;

use local_aitransparency\scanner;

/**
 * Nightly check of AI statements in every visible course.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scan_courses extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_scan', 'local_aitransparency');
    }

    /**
     * Run the check.
     */
    public function execute() {
        global $DB;
        if (!get_config('local_aitransparency', 'nightlyscan')) {
            mtrace('Nightly AI statement check is turned off.');
            return;
        }
        $courses = $DB->get_records_select('course', 'id <> ? AND visible = 1', [SITEID], 'id', 'id');
        foreach ($courses as $c) {
            try {
                $rows = scanner::scan_course((int)$c->id);
                mtrace('Course ' . $c->id . ': ' . count($rows) . ' assessments checked.');
            } catch (\Throwable $e) {
                mtrace('Course ' . $c->id . ' failed: ' . $e->getMessage());
            }
        }
    }
}
