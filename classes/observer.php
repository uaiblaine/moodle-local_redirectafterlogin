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

namespace local_redirectafterlogin;

class observer {
    public static function user_loggedin(\core\event\user_loggedin $event) {
        global $CFG, $SESSION;

        $enabled = get_config('local_redirectafterlogin', 'enableplugin');
        if (!$enabled) {
            return;
        }

        $user = $event->get_record_snapshot('user', $event->objectid);

        // Cohort membership may have changed since this user was last seen.
        rules::purge_user($user->id);

        // The after_config callback did not run for this user, because the request started while
        // they were still logged out. Apply the override now so that core_login_get_return_url()
        // already resolves "home" to the cohort's custom page.
        if ($homeurl = rules::get_home_url($user)) {
            $CFG->defaulthomepage = $homeurl;
        }

        $myurl = (new \moodle_url('/my/'))->out(false);
        $rooturl = (new \moodle_url('/'))->out(false);

        if (!empty($SESSION->wantsurl) && !in_array($SESSION->wantsurl, ['/my/', '/', $myurl, $rooturl])) {
            return;
        }

        // A null login URL leaves $SESSION->wantsurl alone, which sends the user to their home
        // page, custom or otherwise.
        if ($loginurl = rules::get_login_url($user)) {
            $SESSION->wantsurl = (new \moodle_url($loginurl))->out(false);
        }
    }

    /**
     * Drop the cached rule for a user whose cohort membership just changed.
     *
     * @param \core\event\base $event
     */
    public static function cohort_member_changed(\core\event\base $event) {
        if ($event->relateduserid) {
            rules::purge_user((int) $event->relateduserid);
        }
    }
}
