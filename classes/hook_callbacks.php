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
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin;

use core\hook\after_config;
use core\hook\output\before_http_headers;
use local_redirectafterlogin\local\section_redirect;

/**
 * Hook callbacks for local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Make the cohort's home page this user's home page for the rest of the request.
     *
     * get_home_page() reports HOMEPAGE_URL for a local path in $CFG->defaulthomepage, so changing
     * it in memory moves the logo, the Home node, the site root and the post-login landing page,
     * and writes nothing. /my/ and /my/courses.php stay reachable because neither acts on
     * HOMEPAGE_URL.
     *
     * @param after_config $hook
     * @return void
     */
    public static function after_config(after_config $hook): void {
        global $CFG, $SCRIPT;

        if (CLI_SCRIPT || during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        self::apply_home_page((string) $SCRIPT);
    }

    /**
     * The home page override of {@see self::after_config()}, past its CLI and upgrade guards.
     *
     * @param string $script The script being served, root-relative ($SCRIPT). The admin directory is
     *     always /admin/ on Moodle 5.x, where renaming the admin directory is deprecated.
     * @return void
     */
    public static function apply_home_page(string $script): void {
        global $CFG, $USER, $SESSION;

        // Administration pages read $CFG->defaulthomepage to show and save the site setting
        // (admin/classes/setting.php), so an override there would be saved as the site's value.
        if (str_starts_with($script, '/admin/')) {
            return;
        }
        if (!get_config('local_redirectafterlogin', 'enableplugin') || !isloggedin() || isguestuser()) {
            return;
        }

        // The way back to the site home page: 1 suspends the cohort home page for the session,
        // 0 restores it.
        $escape = optional_param(rules::ESCAPEPARAM, -1, PARAM_INT);
        if ($escape !== -1) {
            $SESSION->{rules::ESCAPEFLAG} = ($escape !== 0);
        }
        if (!empty($SESSION->{rules::ESCAPEFLAG})) {
            return;
        }

        if ($homeurl = rules::get_home_url((int) $USER->id)) {
            $CFG->defaulthomepage = $homeurl;
        }
    }

    /**
     * Send a visitor of a linked course's main page to the section its parent course chose.
     *
     * @param before_http_headers $hook
     * @return void
     */
    public static function before_http_headers(before_http_headers $hook): void {
        global $PAGE;

        // Only course/view.php without a section: course/section.php shares its course-view-*
        // page type, and a section parameter is an explicit choice of the visitor.
        if (!str_starts_with($PAGE->pagetype, 'course-view-') || !$PAGE->has_set_url()) {
            return;
        }
        if (!$PAGE->url->compare(new \moodle_url('/course/view.php'), URL_MATCH_BASE)) {
            return;
        }
        if (optional_param('section', null, PARAM_INT) !== null) {
            return;
        }
        if (!get_config('local_redirectafterlogin', 'enableplugin') || $PAGE->context->contextlevel != CONTEXT_COURSE) {
            return;
        }

        if ($target = section_redirect::target((int) $PAGE->course->id)) {
            redirect($target);
        }
    }
}
