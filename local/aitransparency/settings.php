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
 * Site settings for local_aitransparency.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $c = 'local_aitransparency';
    $settings = new admin_settingpage($c, get_string('pluginname', $c));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            $c . '/profileheading',
            get_string('profile', $c),
            get_string('profile_desc', $c)
        ));
        $levels = [];
        foreach (\local_aitransparency\vocab::LEVELS as $l) {
            $levels[$l] = get_string('level_' . $l, $c);
        }
        $settings->add(new admin_setting_configselect(
            $c . '/defaultlevel',
            get_string('defaultlevel', $c),
            get_string('defaultlevel_desc', $c),
            'restricted',
            $levels
        ));
        $settings->add(new admin_setting_configselect(
            $c . '/enforce',
            get_string('enforce', $c),
            get_string('enforce_desc', $c),
            'off',
            ['off' => get_string('enforce_off', $c),
            'required' => get_string(
                'enforce_required',
                $c
            )]
        ));
        $mods = [];
        foreach (['assign', 'quiz', 'workshop', 'forum', 'lesson', 'h5pactivity'] as $m) {
            if (core_component::get_component_directory('mod_' . $m)) {
                $mods[$m] = get_string('modulename', $m);
            }
        }
        $settings->add(new admin_setting_configmulticheckbox(
            $c . '/modules',
            get_string('modules', $c),
            get_string('modules_desc', $c),
            ['assign' => 1, 'quiz' => 1, 'workshop' => 1],
            $mods
        ));
        $settings->add(new admin_setting_configselect(
            $c . '/displaymode',
            get_string('displaymode', $c),
            get_string('displaymode_desc', $c),
            'banner',
            ['banner' => get_string('display_banner', $c),
            'written' => get_string(
                'display_written',
                $c
            )]
        ));
        $settings->add(new admin_setting_configcheckbox(
            $c . '/polldefault',
            get_string('polldefault', $c),
            get_string('polldefault_desc', $c),
            1
        ));
        $settings->add(new admin_setting_configtext(
            $c . '/pollthreshold',
            get_string('pollthreshold', $c),
            get_string('pollthreshold_desc', $c),
            5,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configcheckbox(
            $c . '/nightlyscan',
            get_string('nightlyscan', $c),
            get_string('nightlyscan_desc', $c),
            1
        ));

        $settings->add(new admin_setting_heading(
            $c . '/toolsheading',
            get_string('toolsheading', $c),
            get_string('toolsheading_desc', $c)
        ));
        $settings->add(new admin_setting_configtextarea(
            $c . '/extratools',
            get_string('extratools', $c),
            get_string('extratools_desc', $c),
            '',
            PARAM_RAW
        ));
        $settings->add(new admin_setting_configtext(
            $c . '/disabledtools',
            get_string('disabledtools', $c),
            get_string('disabledtools_desc', $c),
            '',
            PARAM_RAW_TRIMMED
        ));

        $settings->add(new admin_setting_heading($c . '/linksheading', get_string('linksheading', $c), ''));
        $settings->add(new admin_setting_configtext(
            $c . '/guideurl',
            get_string('guideurl', $c),
            get_string('guideurl_desc', $c),
            'https://canberra.libguides.com/genai',
            PARAM_URL
        ));
        $settings->add(new admin_setting_configtext(
            $c . '/policyurl',
            get_string('policyurl', $c),
            get_string('policyurl_desc', $c),
            'https://policies.canberra.edu.au/document/view-current.php?id=191',
            PARAM_URL
        ));
    }
}
