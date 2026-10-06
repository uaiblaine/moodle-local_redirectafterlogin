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
 * Version information.
 *
 * Redirect After Login - This Moodle plugin allows administrators to define custom redirection behavior after user login.
                          It supports both global redirects and cohort-based redirects,
                          giving you fine-grained control over post-login navigation
 *
 * @package     local_redirectafterlogin
 * @copyright   Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com> (Coder)
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com> (Maintainer)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


/**
 * Legacy entry point for Moodle versions without the hook API.
 *
 * From Moodle 4.3 the after_config hook in db/hooks.php supersedes this, and core skips this
 * function whenever the plugin declares that hook, so the two never both fire.
 */
function local_redirectafterlogin_after_config() {
    \local_redirectafterlogin\hook_callbacks::after_config();
}

function local_redirectafterlogin_extend_settings_navigation(settings_navigation $settingsnav, context $context) {
    if ($context->contextlevel !== CONTEXT_COURSE) {
        return;
    }

    if (!has_capability('moodle/course:update', $context)) {
        return;
    }

    $courseid = $context->instanceid;
    $coursenode = $settingsnav->find('courseadmin', navigation_node::TYPE_COURSE);
    if ($coursenode) {
        $url = new moodle_url('/local/redirectafterlogin/course_settings.php', ['id' => $courseid]);
        $coursenode->add(
            get_string('coursesectionrules', 'local_redirectafterlogin'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'local_redirectafterlogin_course',
            new pix_icon('i/settings', '')
        );
    }
}
