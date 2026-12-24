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
 * Event observers for local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin;

use local_redirectafterlogin\local\cohort_rules;
use local_redirectafterlogin\local\section_redirect;

/**
 * Event observers for local_redirectafterlogin.
 *
 * Besides the login redirect, each observer keeps the per-user cache of {@see rules} and the
 * plugin's rows in step with a core change that alters what they were derived from.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * Point $SESSION->wantsurl at the user's login destination.
     *
     * A wantsurl naming a page other than a home page is the page the user asked for before being
     * sent to log in, and is kept.
     *
     * An OAuth 2 login that began on a home page never reads $SESSION->wantsurl again: it goes to the
     * address its button carried. The destination is therefore also left for
     * {@see hook_callbacks::take_landing()}, which acts on the first page the user opens. The Moodle
     * App's automatic login is left alone: it opens the page the user chose in the app, and reads no
     * wantsurl either.
     *
     * @param \core\event\user_loggedin $event
     * @return void
     */
    public static function user_loggedin(\core\event\user_loggedin $event): void {
        global $CFG, $SCRIPT, $SESSION;

        unset($SESSION->{rules::LANDING});
        $userid = (int) $event->objectid;
        // Core's complete_user_login() triggers the event for the guest too, before its guest return.
        if (!get_config('local_redirectafterlogin', 'enableplugin') || $userid <= 0 || isguestuser($userid)) {
            return;
        }

        // Cohort membership may have changed in a way no event reported since the last visit.
        rules::purge_user($userid);

        // The after_config hook ran while this request was still anonymous, so set the home page
        // here: core_login_get_return_url() resolves "home" later in this same request.
        if ($homeurl = rules::get_home_url($userid)) {
            $CFG->defaulthomepage = $homeurl;
        }

        if ($SCRIPT === '/admin/tool/mobile/autologin.php') {
            return;
        }
        $homes = ['/', '/my/', (new \moodle_url('/'))->out(false), (new \moodle_url('/my/'))->out(false)];
        if (!empty($SESSION->wantsurl) && !in_array($SESSION->wantsurl, $homes, true)) {
            return;
        }
        if ($loginurl = rules::get_login_url($userid)) {
            $SESSION->wantsurl = (new \moodle_url(rules::landing_path($loginurl)))->out(false);
            $SESSION->{rules::LANDING} = $SESSION->wantsurl;
        }
    }

    /**
     * Forget the cached rule of a user whose cohort membership changed.
     *
     * @param \core\event\base $event cohort_member_added or cohort_member_removed.
     * @return void
     */
    public static function cohort_member_changed(\core\event\base $event): void {
        if ($event->relateduserid) {
            rules::purge_user((int) $event->relateduserid);
        }
    }

    /**
     * Remove the rule of a deleted cohort.
     *
     * cohort_delete_cohort() deletes the memberships without a cohort_member_removed event, so
     * every cached rule may name the cohort.
     *
     * @param \core\event\cohort_deleted $event
     * @return void
     */
    public static function cohort_deleted(\core\event\cohort_deleted $event): void {
        cohort_rules::delete_for_cohort((int) $event->objectid);
    }

    /**
     * Forget the cached manager flag of a user whose system role changed.
     *
     * @param \core\event\base $event role_assigned or role_unassigned.
     * @return void
     */
    public static function role_assignment_changed(\core\event\base $event): void {
        if ($event->contextlevel == CONTEXT_SYSTEM && $event->relateduserid) {
            rules::purge_user((int) $event->relateduserid);
        }
    }

    /**
     * Forget every cached manager flag after a role definition changed, its archetype included.
     *
     * @param \core\event\base $event role_updated or role_deleted.
     * @return void
     */
    public static function role_changed(\core\event\base $event): void {
        rules::purge_all();
    }

    /**
     * Forget the cached rule of a deleted user.
     *
     * @param \core\event\user_deleted $event
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        rules::purge_user((int) $event->objectid);
    }

    /**
     * Remove the mappings a deleted subcourse activity backed.
     *
     * @param \core\event\course_module_deleted $event
     * @return void
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        if (($event->other['modulename'] ?? '') === 'subcourse') {
            section_redirect::forget_unlinked((int) $event->courseid);
        }
    }

    /**
     * Remove the mappings an edited subcourse activity no longer backs (its linked course can be
     * changed in its settings).
     *
     * @param \core\event\course_module_updated $event
     * @return void
     */
    public static function course_module_updated(\core\event\course_module_updated $event): void {
        if (($event->other['modulename'] ?? '') === 'subcourse') {
            section_redirect::forget_unlinked((int) $event->courseid);
        }
    }

    /**
     * Remove the section redirect settings that name a deleted course.
     *
     * @param \core\event\course_deleted $event
     * @return void
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        section_redirect::forget_course((int) $event->objectid);
    }
}
