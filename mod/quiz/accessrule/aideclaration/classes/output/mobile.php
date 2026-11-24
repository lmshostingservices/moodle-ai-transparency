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

namespace quizaccess_aideclaration\output;

/**
 * Moodle app templates.
 *
 * @package    quizaccess_aideclaration
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * Pledge checkbox for the app's preflight form. The AI rules themselves show on the app's quiz page,
     * from the rule description.
     *
     * @param array $args
     * @return array
     */
    public static function mobile_preflight(array $args): array {
        $html = '<ion-item class="ion-text-wrap" [formGroup]="form">' .
            '<ion-checkbox formControlName="aidecl_pledge" labelPlacement="end" justify="start">' .
            '{{ \'plugin.quizaccess_aideclaration.pledge_agree_app\' | translate }}</ion-checkbox></ion-item>';
        $js = 'if (this.form && !this.form.contains("aidecl_pledge")) {' .
            ' this.form.addControl("aidecl_pledge", this.FormBuilder.control(false, this.Validators.requiredTrue)); }';
        return [
            'templates' => [['id' => 'main', 'html' => $html]],
            'javascript' => $js,
            'otherdata' => '',
        ];
    }
}
