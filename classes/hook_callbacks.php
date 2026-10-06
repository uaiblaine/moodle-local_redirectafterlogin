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
 * Hook callbacks for local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @copyright   Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com> (Coder)
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com> (Maintainer)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin;

use core\hook\output\before_http_headers;

class hook_callbacks {

    /**
     * Make the cohort's custom page act as this user's home page for the whole request.
     *
     * Core resolves "home" through get_home_page(), which accepts a local path in
     * $CFG->defaulthomepage and then reports HOMEPAGE_URL. Overriding it in memory is enough for
     * the logo, the Home navigation node, the site root and the post-login destination to follow,
     * while /my/ and /my/courses.php keep working normally because neither honours HOMEPAGE_URL.
     *
     * @param \core\hook\after_config|null $hook
     */
    public static function after_config(?\core\hook\after_config $hook = null): void {
        global $CFG, $USER, $SESSION;

        if (CLI_SCRIPT || during_initial_install() || isset($CFG->upgraderunning)) {
            return;
        }

        if (!get_config('local_redirectafterlogin', 'enableplugin')) {
            return;
        }

        if (!isloggedin() || isguestuser()) {
            return;
        }

        // Escape hatch, so the real site front page stays reachable. Passing 0 restores the
        // override without having to log out.
        $escape = optional_param(rules::ESCAPEPARAM, -1, PARAM_INT);
        if ($escape !== -1) {
            $SESSION->local_redirectafterlogin_nohome = ($escape !== 0);
        }
        if (!empty($SESSION->local_redirectafterlogin_nohome)) {
            return;
        }

        if ($homeurl = rules::get_home_url($USER)) {
            $CFG->defaulthomepage = $homeurl;
        }
    }

    /**
     * Redirect users to section=1 when visiting a subcourse linked from a parent course
     * that has the "force section 1 redirect" feature enabled.
     *
     * @param before_http_headers $hook
     */
    public static function before_http_headers(before_http_headers $hook): void {
        global $PAGE, $DB, $USER;

        // Only act on course/view.php, not course/section.php (which also uses course-view-* pagetype).
        if (strpos($PAGE->pagetype, 'course-view-') !== 0) {
            return;
        }
        $scriptname = basename(parse_url($PAGE->url->out_as_local_url(), PHP_URL_PATH));
        if ($scriptname !== 'view.php') {
            return;
        }

        // Check if plugin is enabled.
        if (!get_config('local_redirectafterlogin', 'enableplugin')) {
            return;
        }

        // Get the current course ID from the page context.
        $context = $PAGE->context;
        if ($context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        $courseid = $PAGE->course->id;

        // If the URL already has a section parameter, do not redirect.
        $section = optional_param('section', null, PARAM_INT);
        if ($section !== null) {
            return;
        }

        // Check admin/manager exclusions.
        $includeadmin = get_config('local_redirectafterlogin', 'includeadmin');
        $includemanager = get_config('local_redirectafterlogin', 'includemanager');

        if (is_siteadmin($USER) && !$includeadmin) {
            return;
        }

        $syscontext = \context_system::instance();
        if (user_has_role_assignment($USER->id, 1, $syscontext->id) && !$includemanager) {
            return;
        }

        // Guard against missing tables (e.g. plugin registered but schema not created on this
        // environment) so a broken install cannot crash every course page.
        if (!$DB->get_manager()->table_exists('local_redirectafterlogin_map')) {
            return;
        }

        // Look up per-subcourse mapping from an enabled parent course.
        $sql = "SELECT lrm.sectionnum
                  FROM {local_redirectafterlogin_map} lrm
                  JOIN {local_redirectafterlogin_course} lrc ON lrc.courseid = lrm.courseid
                 WHERE lrc.enabled = 1
                   AND lrm.subcourseid = :courseid";

        $record = $DB->get_record_sql($sql, ['courseid' => $courseid], IGNORE_MULTIPLE);
        if (!$record) {
            return;
        }

        // Look up the section DB id for section.php URL.
        $section = $DB->get_record('course_sections', [
            'course' => $courseid,
            'section' => $record->sectionnum,
        ]);
        if (!$section) {
            return;
        }

        // Redirect using section.php (preserves learning map layout).
        $redirecturl = new \moodle_url('/course/section.php', ['id' => $section->id]);
        redirect($redirecturl);
    }
}
