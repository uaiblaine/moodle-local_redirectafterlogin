<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Settings of local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$managecap = 'local/redirectafterlogin:manage';

// The capability is checked here too because a manager without moodle/site:config reaches these
// pages through it alone; core creates the localplugins category for everyone.
if ($hassiteconfig || has_capability($managecap, context_system::instance())) {
    $settings = new admin_settingpage(
        'local_redirectafterlogin',
        new lang_string('pluginname', 'local_redirectafterlogin'),
        $managecap
    );

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcheckbox(
            'local_redirectafterlogin/enableplugin',
            new lang_string('enableplugin', 'local_redirectafterlogin'),
            new lang_string('enableplugin_desc', 'local_redirectafterlogin'),
            1
        ));
        $settings->add(new \local_redirectafterlogin\admin\setting_loginurl(
            'local_redirectafterlogin/redirecturl',
            new lang_string('redirecturl', 'local_redirectafterlogin'),
            new lang_string('redirecturl_desc', 'local_redirectafterlogin'),
            '/my/',
            PARAM_RAW_TRIMMED
        ));
        // Only an administrator decides whether administrators are redirected: the page is open to
        // managers, and a setting absent from the page is one they cannot save.
        if ($hassiteconfig) {
            $settings->add(new admin_setting_configcheckbox(
                'local_redirectafterlogin/includeadmin',
                new lang_string('includeadmin', 'local_redirectafterlogin'),
                new lang_string('includeadmin_desc', 'local_redirectafterlogin'),
                0
            ));
        }
        $settings->add(new admin_setting_configcheckbox(
            'local_redirectafterlogin/includemanager',
            new lang_string('includemanager', 'local_redirectafterlogin'),
            new lang_string('includemanager_desc', 'local_redirectafterlogin'),
            0
        ));
    }
    $ADMIN->add('localplugins', $settings);

    $ADMIN->add('localplugins', new admin_externalpage(
        'local_redirectafterlogin_mapping',
        new lang_string('cohortredirectmappings', 'local_redirectafterlogin'),
        new moodle_url('/local/redirectafterlogin/mapping.php'),
        $managecap
    ));
}
