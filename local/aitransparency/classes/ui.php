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

/**
 * Moodle Design System markup helpers for PHP-built UI.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ui {
    /** @var array live region role for each alert type, as in the MDS Alert component */
    const ALERT_ROLES = ['info' => 'status', 'success' => 'status', 'warning' => 'alert', 'danger' => 'alert'];

    /**
     * MDS Alert.
     *
     * @param string $type info, success, warning or danger
     * @param string $message HTML
     * @param string $title plain text, optional
     * @param string $action HTML for the action slot (an outline-secondary MDS button)
     * @return string
     */
    public static function alert(string $type, string $message, string $title = '', string $action = ''): string {
        $type = array_key_exists($type, self::ALERT_ROLES) ? $type : 'info';
        $classes = "mds-alert alert mds-alert--{$type} alert-{$type}" . ($title === '' ? ' mds-alert--no-title' : '');
        $text = ($title !== '' ? \html_writer::tag('p', s($title), ['class' => 'mds-alert-title']) : '') .
            \html_writer::tag('div', $message, ['class' => 'mds-alert-message']);
        $content = \html_writer::div($text, 'mds-alert-text', ['role' => self::ALERT_ROLES[$type]]) .
            ($action !== '' ? \html_writer::div($action, 'mds-alert-actions') : '');
        return \html_writer::div(
            \html_writer::span(\html_writer::span('', 'mds-alert-icon'), 'mds-alert-icon-wrap', ['aria-hidden' => 'true']) .
            \html_writer::div($content, 'mds-alert-content'),
            $classes
        );
    }

    /**
     * MDS Button rendered as a link.
     *
     * @param string $url
     * @param string $label
     * @param string $variant
     * @param string $size sm, md or lg
     * @return string
     */
    public static function button_link(string $url, string $label, string $variant = 'secondary', string $size = 'md'): string {
        return \html_writer::link($url, s($label), ['class' => "mds-btn btn btn-{$variant} mds-btn--size-{$size}"]);
    }
}
