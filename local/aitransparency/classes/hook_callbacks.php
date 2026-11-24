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

use core\hook\output\before_standard_top_of_body_html_generation;

/**
 * Hook callbacks.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Add the AI card to assessment view pages. A small script moves it to the top of the main region.
     *
     * @param before_standard_top_of_body_html_generation $hook
     */
    public static function before_standard_top_of_body_html_generation(before_standard_top_of_body_html_generation $hook): void {
        global $PAGE, $USER, $OUTPUT;
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }
        $cm = $PAGE->cm;
        if (!$cm || $PAGE->pagetype !== 'mod-' . $cm->modname . '-view' || !manager::is_assessment($cm->modname)) {
            return;
        }
        try {
            $ctx = card::context($cm, (int)$USER->id);
        } catch (\Throwable $e) {
            debugging('local_aitransparency card: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return;
        }
        if (!$ctx) {
            return;
        }
        $hook->add_html($OUTPUT->render_from_template('local_aitransparency/card', $ctx));
        $PAGE->requires->js_amd_inline("
            const card = document.getElementById('local-aitransparency-card');
            const main = document.querySelector('#region-main [role=\"main\"]') || document.getElementById('region-main');
            if (card && main) { main.prepend(card); }
            if (card) { card.hidden = false; }
        ");
    }
}
