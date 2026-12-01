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
 * Callbacks of local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_redirectafterlogin\local\section_redirect;

/**
 * Add the section redirect settings to the course administration menu.
 *
 * Only where mod_subcourse is installed, since without it no course links another.
 *
 * @param settings_navigation $settingsnav
 * @param context $context
 * @return void
 */
function local_redirectafterlogin_extend_settings_navigation(settings_navigation $settingsnav, context $context): void {
    if ($context->contextlevel != CONTEXT_COURSE || $context->instanceid == SITEID) {
        return;
    }
    if (!section_redirect::subcourse_installed() || !has_capability('moodle/course:update', $context)) {
        return;
    }
    if ($coursenode = $settingsnav->find('courseadmin', navigation_node::TYPE_COURSE)) {
        $coursenode->add(
            get_string('coursesectionrules', 'local_redirectafterlogin'),
            new moodle_url('/local/redirectafterlogin/course_settings.php', ['id' => $context->instanceid]),
            navigation_node::TYPE_SETTING,
            null,
            'local_redirectafterlogin_course',
            new pix_icon('i/settings', '')
        );
    }
}
