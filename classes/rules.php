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
 * Resolution of the per-cohort redirect rules.
 *
 * @package     local_redirectafterlogin
 * @copyright   Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com> (Coder)
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com> (Maintainer)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin;

/**
 * Shared lookup of the cohort rule that applies to a given user.
 */
class rules {

    /** @var string Table holding the per-cohort rules. */
    const TABLE = 'local_redirectafterlogin_coh';

    /** @var int Plugin version that first shipped self::TABLE. */
    const TABLEVERSION = 2026091001;

    /** @var string URL parameter suspending the home page override for the rest of the session. */
    const ESCAPEPARAM = 'nohomeredirect';

    /**
     * Whether the rules table is guaranteed to exist.
     *
     * Reading the plugin version avoids a schema lookup on every request, which matters because
     * the after_config callback runs for every page of the site.
     *
     * @return bool
     */
    protected static function table_available(): bool {
        return (int) get_config('local_redirectafterlogin', 'version') >= self::TABLEVERSION;
    }

    /**
     * All configured rules, highest priority first.
     *
     * @return array
     */
    public static function get_all(): array {
        global $DB;

        if (!self::table_available()) {
            return [];
        }

        return $DB->get_records(self::TABLE, null, 'sortorder ASC, id ASC');
    }

    /**
     * The URLs that apply to a user, resolved across every cohort they belong to.
     *
     * Each URL is resolved independently: the highest priority cohort that actually defines a
     * value wins, so a cohort may contribute only a login URL and another only a home page.
     *
     * @param \stdClass $user
     * @return array Array with 'loginurl' and 'homeurl' keys, either of which may be null.
     */
    public static function get_for_user(\stdClass $user): array {
        global $DB;

        $empty = ['loginurl' => null, 'homeurl' => null];

        if (empty($user->id) || isguestuser($user) || !self::table_available()) {
            return $empty;
        }

        $cache = \cache::make('local_redirectafterlogin', 'cohortrules');
        $cached = $cache->get($user->id);
        if (is_array($cached)) {
            return $cached;
        }

        $sql = "SELECT r.id, r.loginurl, r.homeurl
                  FROM {" . self::TABLE . "} r
                  JOIN {cohort_members} cm ON cm.cohortid = r.cohortid
                 WHERE cm.userid = :userid
              ORDER BY r.sortorder ASC, r.id ASC";

        $resolved = $empty;
        foreach ($DB->get_records_sql($sql, ['userid' => $user->id]) as $rule) {
            foreach (['loginurl', 'homeurl'] as $field) {
                if ($resolved[$field] === null && trim((string) $rule->$field) !== '') {
                    $resolved[$field] = trim($rule->$field);
                }
            }
        }

        $cache->set($user->id, $resolved);

        return $resolved;
    }

    /**
     * Whether the user is exempt from redirection because of their site role.
     *
     * @param \stdClass $user
     * @return bool
     */
    public static function is_excluded(\stdClass $user): bool {
        if (is_siteadmin($user) && !get_config('local_redirectafterlogin', 'includeadmin')) {
            return true;
        }

        $syscontext = \context_system::instance();
        if (user_has_role_assignment($user->id, 1, $syscontext->id)
                && !get_config('local_redirectafterlogin', 'includemanager')) {
            return true;
        }

        return false;
    }

    /**
     * The one-off destination to use straight after this user logs in.
     *
     * Falls back to the site wide setting when no cohort defines one. A null result means core
     * decides where to go, which lands the user on their home page.
     *
     * @param \stdClass $user
     * @return string|null
     */
    public static function get_login_url(\stdClass $user): ?string {
        if (self::is_excluded($user)) {
            return null;
        }

        $rule = self::get_for_user($user);
        if ($rule['loginurl'] !== null) {
            return $rule['loginurl'];
        }

        $global = trim((string) get_config('local_redirectafterlogin', 'redirecturl'));

        return $global !== '' ? $global : null;
    }

    /**
     * The permanent home page for this user, as a root relative path.
     *
     * @param \stdClass $user
     * @return string|null
     */
    public static function get_home_url(\stdClass $user): ?string {
        $rule = self::get_for_user($user);
        if ($rule['homeurl'] === null) {
            return null;
        }

        if (self::is_excluded($user)) {
            return null;
        }

        $url = self::normalise_local_url($rule['homeurl']);

        return ($url === null || self::points_at_site_root($url)) ? null : $url;
    }

    /**
     * Reduce a URL to the root relative form that core's home page handling requires.
     *
     * Core resolves a custom home page through PARAM_LOCALURL, so anything off this site is
     * rejected rather than silently sending users somewhere unexpected.
     *
     * @param string|null $url
     * @return string|null
     */
    public static function normalise_local_url(?string $url): ?string {
        global $CFG;

        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (strpos($url, $CFG->wwwroot) === 0) {
            $url = substr($url, strlen($CFG->wwwroot));
        }

        if ($url === '' || $url[0] !== '/') {
            return null;
        }

        return clean_param($CFG->wwwroot . $url, PARAM_LOCALURL) ? $url : null;
    }

    /**
     * Whether a path is the site front page, which would redirect to itself forever.
     *
     * @param string $url
     * @return bool
     */
    public static function points_at_site_root(string $url): bool {
        $path = parse_url($url, PHP_URL_PATH);

        return $path === null || $path === false || $path === '' || $path === '/' || $path === '/index.php';
    }

    /**
     * Forget the cached rule for one user.
     *
     * @param int $userid
     */
    public static function purge_user(int $userid): void {
        \cache::make('local_redirectafterlogin', 'cohortrules')->delete($userid);
    }

    /**
     * Forget every cached rule, for use when the rules themselves change.
     */
    public static function purge_all(): void {
        \cache::make('local_redirectafterlogin', 'cohortrules')->purge();
    }
}
