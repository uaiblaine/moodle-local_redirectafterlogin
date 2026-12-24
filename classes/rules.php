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
 * Resolution of the cohort rules and the site-wide login destination.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin;

/**
 * Which login destination and which home page apply to a user.
 *
 * Every door that stores or applies a URL (the cohort rules form, the site-wide setting, the login
 * observer, the home page hook) goes through {@see self::normalise_local_url()}, so a value that
 * reached the database another way (the 2026091001 migration copied the old JSON setting unchecked)
 * is refused when it is used, not only when it is typed.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rules {
    /** @var string Table holding one rule per cohort. */
    const TABLE = 'local_redirectafterlogin_coh';

    /** @var int Plugin version whose upgrade created self::TABLE. */
    const TABLEVERSION = 2026091001;

    /** @var string URL parameter suspending the cohort home page for the rest of the session. */
    const ESCAPEPARAM = 'nohomeredirect';

    /** @var string Session property set by self::ESCAPEPARAM. */
    const ESCAPEFLAG = 'local_redirectafterlogin_nohome';

    /** @var string Session property holding the login destination until the first page after the login. */
    const LANDING = 'local_redirectafterlogin_landing';

    /** @var int Length of the loginurl and homeurl columns. */
    const URLMAXLENGTH = 1333;

    /** @var string Cache definition holding the resolved rule per user id. */
    const CACHE = 'cohortrules';

    /**
     * Whether the rules table exists.
     *
     * The after_config hook runs on every page, including the ones a site shows between deploying
     * this code and running the upgrade that creates the table; reading the installed version
     * avoids a schema query on each of them.
     *
     * @return bool
     */
    private static function table_available(): bool {
        return (int) get_config('local_redirectafterlogin', 'version') >= self::TABLEVERSION;
    }

    /**
     * Every cohort rule, highest priority first.
     *
     * @return array Rule records keyed by id.
     */
    public static function get_all(): array {
        global $DB;

        if (!self::table_available()) {
            return [];
        }
        return $DB->get_records(self::TABLE, null, 'sortorder ASC, id ASC');
    }

    /**
     * The facts a user's redirects are decided from, cached per user.
     *
     * The URLs are resolved field by field: the highest priority cohort that defines a value wins,
     * so one cohort may supply the login destination and another the home page. A stored URL that
     * is not a local path is skipped, and the next cohort's value is used instead.
     *
     * @param int $userid
     * @return array Keys 'loginurl' and 'homeurl' (root-relative path or null) and 'manager'
     *     (whether the user holds a role of the manager archetype in the system context).
     */
    public static function get_for_user(int $userid): array {
        global $DB;

        $resolved = ['loginurl' => null, 'homeurl' => null, 'manager' => false];
        if ($userid <= 0 || isguestuser($userid)) {
            return $resolved;
        }
        if (!self::table_available()) {
            // Not cached: the entry would outlive the upgrade that brings the rules.
            $resolved['manager'] = self::holds_manager_role($userid);
            return $resolved;
        }

        $cache = \cache::make('local_redirectafterlogin', self::CACHE);
        $cached = $cache->get($userid);
        if (is_array($cached)) {
            return $cached;
        }

        $sql = "SELECT r.id, r.loginurl, r.homeurl
                  FROM {" . self::TABLE . "} r
                  JOIN {cohort_members} cm ON cm.cohortid = r.cohortid
                 WHERE cm.userid = :userid
              ORDER BY r.sortorder ASC, r.id ASC";
        foreach ($DB->get_records_sql($sql, ['userid' => $userid]) as $rule) {
            foreach (['loginurl', 'homeurl'] as $field) {
                if ($resolved[$field] === null) {
                    $resolved[$field] = self::normalise_local_url($rule->$field);
                }
            }
        }
        $resolved['manager'] = self::holds_manager_role($userid);

        $cache->set($userid, $resolved);
        return $resolved;
    }

    /**
     * Whether the user holds a role of the manager archetype in the system context.
     *
     * Read by archetype rather than by role id: the manager role is id 1 only on a site installed
     * with the default roles, and a site may define more roles of that archetype.
     *
     * @param int $userid
     * @return bool
     */
    private static function holds_manager_role(int $userid): bool {
        global $DB;

        $roleids = array_keys(get_archetype_roles('manager'));
        if (!$roleids) {
            return false;
        }
        [$insql, $params] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'role');
        $params['userid'] = $userid;
        $params['contextid'] = \context_system::instance()->id;
        return $DB->record_exists_select(
            'role_assignments',
            "userid = :userid AND contextid = :contextid AND roleid $insql",
            $params
        );
    }

    /**
     * Whether the settings exempt this user from every redirect of the plugin.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_excluded(int $userid): bool {
        if (!get_config('local_redirectafterlogin', 'includeadmin') && is_siteadmin($userid)) {
            return true;
        }
        if (!get_config('local_redirectafterlogin', 'includemanager')) {
            return self::get_for_user($userid)['manager'];
        }
        return false;
    }

    /**
     * Where to send this user once, straight after they log in.
     *
     * The cohort rule wins, then the site-wide setting. Null means the plugin leaves the decision
     * to core, which sends the user to their home page.
     *
     * @param int $userid
     * @return string|null Root-relative path.
     */
    public static function get_login_url(int $userid): ?string {
        if ($userid <= 0 || isguestuser($userid) || self::is_excluded($userid)) {
            return null;
        }
        $rule = self::get_for_user($userid);
        if ($rule['loginurl'] !== null) {
            return $rule['loginurl'];
        }
        return self::normalise_local_url((string) get_config('local_redirectafterlogin', 'redirecturl'));
    }

    /**
     * The spelling of a login destination that core opens as it is.
     *
     * core_login_get_return_url() (login/lib.php) takes exactly /my/ and /my/courses.php for "home" and
     * sends the user to their home page instead. Applied when the destination is used, not when it is
     * stored, so the rules keep what was typed. "/" is left alone: there "home" is what it means.
     *
     * @param string $url Root-relative path, as {@see self::get_login_url()} returns it.
     * @return string Root-relative path.
     */
    public static function landing_path(string $url): string {
        return match ($url) {
            '/my/' => '/my/index.php',
            // The fragment names no element, so the browser stays at the top of the page.
            '/my/courses.php' => '/my/courses.php#top',
            default => $url,
        };
    }

    /**
     * The page that replaces the site home page for this user.
     *
     * @param int $userid
     * @return string|null Root-relative path, never the site front page itself.
     */
    public static function get_home_url(int $userid): ?string {
        $url = self::get_for_user($userid)['homeurl'];
        if ($url === null || self::redirects_home($url) || self::is_excluded($userid)) {
            return null;
        }
        return $url;
    }

    /**
     * Reduce a URL on this site to the root-relative path core's home page handling accepts.
     *
     * Mirrors the test of get_default_home_page_url() in lib/moodlelib.php (a leading slash, then
     * PARAM_LOCALURL on the absolute form), and also refuses a protocol-relative "//host" form,
     * backslashes, which a browser may read as another host, dot segments, which could reach the
     * front page under another spelling, and anything longer than the column that stores it.
     *
     * @param string|null $url A path starting with / or an absolute URL starting with $CFG->wwwroot.
     * @return string|null The path, or null when the URL is empty or not on this site.
     */
    public static function normalise_local_url(?string $url): ?string {
        global $CFG;

        $url = trim((string) $url);
        if ($url !== '' && str_starts_with($url, $CFG->wwwroot . '/')) {
            $url = substr($url, strlen($CFG->wwwroot));
        }
        if ($url === '' || $url[0] !== '/' || str_starts_with($url, '//') || str_contains($url, '\\')) {
            return null;
        }
        if (\core_text::strlen($url) > self::URLMAXLENGTH || preg_match('~(^|/)\.{1,2}(/|\?|#|$)~', rawurldecode($url))) {
            return null;
        }
        // Return what core cleaned, not what came in: PARAM_LOCALURL also drops invalid UTF-8.
        $cleaned = clean_param($CFG->wwwroot . $url, PARAM_LOCALURL);
        return $cleaned === $CFG->wwwroot . $url ? $url : null;
    }

    /**
     * Why a URL typed in one of the two fields cannot be stored, if it cannot.
     *
     * @param string $field 'loginurl' or 'homeurl'.
     * @param string $url
     * @return string|null The error message, or null when the URL may be stored.
     */
    public static function url_error(string $field, string $url): ?string {
        if (trim($url) === '') {
            return null;
        }
        $path = self::normalise_local_url($url);
        if ($path === null) {
            return get_string('invalidurl', 'local_redirectafterlogin');
        }
        if ($field === 'homeurl' && self::redirects_home($path)) {
            return get_string('homeurlloop', 'local_redirectafterlogin');
        }
        return null;
    }

    /**
     * Whether a path is the site front page, which as a home page would redirect to itself.
     *
     * index.php redirects a HOMEPAGE_URL user whatever its parameters, so every spelling of it
     * counts: "/", "/index.php", "/index.php/anything" (slash arguments) and percent-encoded forms.
     *
     * @param string $url Root-relative path.
     * @return bool
     */
    public static function points_at_site_root(string $url): bool {
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path)) {
            return true;
        }
        return preg_match('~^/*(index\.php(/.*)?)?$~i', rawurldecode($path)) === 1;
    }

    /**
     * Whether a page, as a home page, would send the user back to the home page: a loop.
     *
     * Besides the front page itself: the site course (course/view.php redirects it to the front
     * page, as course/section.php does for its sections), the Dashboard while it is disabled
     * (my/index.php) and "My courses" while it is disabled (my/courses.php redirects to the home
     * page URL). Read when the rule is saved and again on every use, since a site setting may
     * change in between.
     *
     * @param string $url Root-relative path.
     * @return bool
     */
    public static function redirects_home(string $url): bool {
        global $CFG, $DB;

        if (self::points_at_site_root($url)) {
            return true;
        }
        // Slash arguments after the script ("/my/courses.php/x") reach the same script.
        $path = preg_replace('~/+~', '/', strtolower(rawurldecode((string) parse_url($url, PHP_URL_PATH))));
        $script = preg_match('~^(.*?\.php)(/.*)?$~', $path, $matches) ? $matches[1] : rtrim($path, '/');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return match ($script) {
            '/my', '/my/index.php' => isset($CFG->enabledashboard) && empty($CFG->enabledashboard),
            '/my/courses.php' => isset($CFG->enablemycourses) && empty($CFG->enablemycourses),
            '/course/view.php' => self::view_course_id($query) == SITEID,
            '/course/section.php' => is_string($query['id'] ?? null) && (int) $query['id'] > 0
                && $DB->get_field('course_sections', 'course', ['id' => (int) $query['id']]) == SITEID,
            default => false,
        };
    }

    /**
     * The course course/view.php opens for these parameters: by shortname ("name"), then by
     * idnumber, then by id, as course/view.php resolves them.
     *
     * @param array $query The URL's query parameters.
     * @return int The course id, or 0 when none matches.
     */
    private static function view_course_id(array $query): int {
        global $DB;

        // The same cleaning and emptiness tests as course/view.php: "0" counts as empty there.
        $param = fn(string $key, string $type) => is_string($query[$key] ?? null) ? clean_param($query[$key], $type) : '';
        $name = $param('name', PARAM_TEXT);
        $idnumber = $param('idnumber', PARAM_RAW);
        if (!empty($name)) {
            return (int) $DB->get_field('course', 'id', ['shortname' => $name], IGNORE_MULTIPLE);
        }
        if (!empty($idnumber)) {
            return (int) $DB->get_field('course', 'id', ['idnumber' => $idnumber], IGNORE_MULTIPLE);
        }
        return (int) ($param('id', PARAM_INT) ?: 0);
    }

    /**
     * Forget the cached rule of one user.
     *
     * @param int $userid
     * @return void
     */
    public static function purge_user(int $userid): void {
        \cache::make('local_redirectafterlogin', self::CACHE)->delete($userid);
    }

    /**
     * Forget every cached rule, after a change that may affect any user.
     *
     * @return void
     */
    public static function purge_all(): void {
        \cache::make('local_redirectafterlogin', self::CACHE)->purge();
    }
}
