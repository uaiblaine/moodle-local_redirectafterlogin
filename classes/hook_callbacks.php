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

        // AJAX and web service requests render no home link and save no setting.
        if (CLI_SCRIPT || AJAX_SCRIPT || WS_SERVER || during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        if ($landing = self::take_landing((string) $SCRIPT)) {
            redirect($landing);
        }
        self::apply_home_page((string) $SCRIPT);
    }

    /**
     * Where the first page after a login sends the user on to, if anywhere, forgetting the destination.
     *
     * {@see observer::user_loggedin()} leaves the destination in the session. A password login reads it
     * from $SESSION->wantsurl and arrives there by itself. An OAuth 2 login that began on the front page
     * or the Dashboard arrives there instead, with the destination unread: this page passes it on, and
     * removes the wantsurl nobody read, which core would hand to the next self-enrolment.
     *
     * Only the bare address of a home page is passed on, which is all such a login opens. The pages
     * core shows on the way (the login pages, a second factor, a policy, an incomplete profile) do not
     * count as the first page, and any other page only makes the plugin forget the destination: it is
     * the one asked for, or a step of another plugin that still reads wantsurl.
     *
     * @param string $script The script being served, root-relative ($SCRIPT).
     * @return \moodle_url|null
     */
    public static function take_landing(string $script): ?\moodle_url {
        global $CFG, $SESSION;

        if (empty($SESSION->{rules::LANDING}) || !isloggedin() || isguestuser()) {
            return null;
        }
        $landing = (string) $SESSION->{rules::LANDING};
        $url = substr($landing, strlen($CFG->wwwroot));
        $path = preg_replace('~[?#].*$~s', '', $url);
        $arrived = str_starts_with($path . '/', $script . '/') || $script === rtrim($path, '/') . '/index.php';
        if (!$arrived && preg_match('~^/(login|auth|admin)/|^/user/(edit|policy)\.php$~', $script)) {
            return null;
        }
        unset($SESSION->{rules::LANDING});

        $ishome = self::is_front_page($script) || $script === '/my/index.php';
        if (!$ishome || $_GET || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return null;
        }
        if (($SESSION->wantsurl ?? null) === $landing) {
            unset($SESSION->wantsurl);
        }
        // Already there, or a destination of "/", which core has turned into the user's home page.
        if ($arrived || rules::points_at_site_root($url) || !get_config('local_redirectafterlogin', 'enableplugin')) {
            return null;
        }
        return new \moodle_url($landing);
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
        // 0 restores it. Read on the front page only, the page the escape is for, so a link or an
        // embedded resource elsewhere cannot flip it.
        $escape = self::is_front_page($script) ? optional_param(rules::ESCAPEPARAM, -1, PARAM_INT) : -1;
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
     * Whether the script is the site front page, index.php.
     *
     * @param string $script Root-relative script path.
     * @return bool
     */
    private static function is_front_page(string $script): bool {
        return $script === '/index.php' || $script === '/';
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
        // The course page puts the section into its URL whether it came as section or sectionid.
        if ($PAGE->url->get_param('section') !== null || optional_param('sectionid', 0, PARAM_INT)) {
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
