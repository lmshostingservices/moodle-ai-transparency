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

/**
 * Moodle app support: the AI pledge appears in the app's "Start attempt" form.
 *
 * @package    quizaccess_aideclaration
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$addons = [
    'quizaccess_aideclaration' => [
        'handlers' => [
            'aideclaration' => [
                'delegate' => 'AddonModQuizAccessRuleDelegate',
                'method' => 'mobile_preflight',
            ],
        ],
        'lang' => [
            ['pledge_agree_app', 'quizaccess_aideclaration'],
            ['pledge_title', 'quizaccess_aideclaration'],
        ],
    ],
];
