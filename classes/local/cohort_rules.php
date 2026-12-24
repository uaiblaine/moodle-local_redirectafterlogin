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
 * Writes to the cohort rules.
 *
 * @package     local_redirectafterlogin
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\local;

use local_redirectafterlogin\rules;

/**
 * Every write to the cohort rules table, each followed by a cache purge and a config log entry.
 *
 * The rules decide where every member of a cohort lands, so each change is recorded in the config
 * changes report (Site administration > Reports > Config changes) under the name
 * "cohortrule_<cohort id>", with the two URLs as "login | home".
 *
 * @package     local_redirectafterlogin
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class cohort_rules {
    /**
     * The cohorts the current user may see, named for display.
     *
     * cohort_get_all_cohorts() leaves out category cohorts the user cannot see but assumes its
     * caller checked the system context (cohort/lib.php cohort_get_invisible_contexts()), so
     * system cohorts are kept only for holders of moodle/cohort:view or moodle/cohort:manage there.
     *
     * @return array Formatted cohort names keyed by cohort id.
     */
    public static function visible_cohorts(): array {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');

        $system = \context_system::instance();
        $systemcohorts = has_any_capability(['moodle/cohort:view', 'moodle/cohort:manage'], $system);
        $names = [];
        foreach (cohort_get_all_cohorts(0, 0)['cohorts'] as $cohort) {
            if ($cohort->contextid == $system->id && !$systemcohorts) {
                continue;
            }
            $context = \context::instance_by_id($cohort->contextid, IGNORE_MISSING) ?: $system;
            $names[$cohort->id] = format_string($cohort->name, true, ['context' => $context]);
        }
        return $names;
    }

    /**
     * Whether the current user may change or delete a rule.
     *
     * A rule of a cohort the user can see, or of a cohort that no longer exists for a user who
     * may see every system cohort; never a rule of a cohort hidden from the user.
     *
     * @param \stdClass $rule
     * @param array|null $visible The result of {@see self::visible_cohorts()}, when already at hand.
     * @return bool
     */
    public static function can_edit(\stdClass $rule, ?array $visible = null): bool {
        global $DB;

        $visible ??= self::visible_cohorts();
        if (isset($visible[$rule->cohortid])) {
            return true;
        }
        return !$DB->record_exists('cohort', ['id' => $rule->cohortid])
            && has_any_capability(['moodle/cohort:view', 'moodle/cohort:manage'], \context_system::instance());
    }

    /**
     * Add a rule for a cohort that has none, at the lowest priority.
     *
     * @param int $cohortid
     * @param string|null $loginurl Root-relative path or absolute URL on this site, or null.
     * @param string|null $homeurl Root-relative path or absolute URL on this site, or null.
     * @return int|null The new rule id, or null when the cohort is missing, already has a rule, or
     *     no URL is given.
     */
    public static function add(int $cohortid, ?string $loginurl, ?string $homeurl): ?int {
        global $DB;

        $loginurl = self::clean_url($loginurl);
        $homeurl = self::clean_home_url($homeurl);
        if (
            ($loginurl === null && $homeurl === null)
            || !$DB->record_exists('cohort', ['id' => $cohortid])
            || $DB->record_exists(rules::TABLE, ['cohortid' => $cohortid])
        ) {
            return null;
        }
        try {
            $id = $DB->insert_record(rules::TABLE, (object) [
                'cohortid' => $cohortid,
                'loginurl' => $loginurl,
                'homeurl' => $homeurl,
                'sortorder' => (int) $DB->count_records(rules::TABLE),
            ]);
        } catch (\dml_write_exception $e) {
            // Another save added a rule for the cohort since the check: its unique index refused this one.
            return null;
        }
        self::log($cohortid, null, $loginurl, $homeurl);
        rules::purge_all();
        return (int) $id;
    }

    /**
     * Change the two URLs of an existing rule.
     *
     * A form that shows every rule posts them all back, so its caller also hands over the two URLs the
     * form showed. A rule the user left as shown is not written, and one that somebody else has
     * changed since is refused, not overwritten.
     *
     * @param int $ruleid
     * @param string|null $loginurl Root-relative path or absolute URL on this site, or null.
     * @param string|null $homeurl Root-relative path or absolute URL on this site, or null.
     * @param array|null $shown The login URL and the home URL the form showed, or null to write whatever is stored.
     * @return bool False when the rule was changed by somebody else meanwhile and was left as it is.
     */
    public static function update(int $ruleid, ?string $loginurl, ?string $homeurl, ?array $shown = null): bool {
        global $DB;

        $rule = $DB->get_record(rules::TABLE, ['id' => $ruleid], '*', MUST_EXIST);
        $loginurl = self::clean_url($loginurl);
        $wanted = [$loginurl, self::clean_url($homeurl)];
        $homeurl = self::clean_home_url($homeurl);
        if ($rule->loginurl === $loginurl && $rule->homeurl === $homeurl) {
            return true;
        }
        if ($shown !== null) {
            $shown = array_map(self::clean_url(...), $shown);
            if (array_map(self::clean_url(...), [$rule->loginurl, $rule->homeurl]) !== $shown) {
                return $wanted === $shown;
            }
        }
        $DB->update_record(rules::TABLE, (object) ['id' => $rule->id, 'loginurl' => $loginurl, 'homeurl' => $homeurl]);
        self::log((int) $rule->cohortid, $rule, $loginurl, $homeurl);
        rules::purge_all();
        return true;
    }

    /**
     * Swap a rule with its neighbour in the priority order, when the user may change both.
     *
     * @param int $ruleid
     * @param int $direction -1 to move up (higher priority), 1 to move down.
     * @param array|null $visible The result of {@see self::visible_cohorts()}, when already at hand.
     * @return void
     */
    public static function move(int $ruleid, int $direction, ?array $visible = null): void {
        $ordered = array_values(rules::get_all());
        foreach ($ordered as $position => $rule) {
            if ((int) $rule->id !== $ruleid) {
                continue;
            }
            $other = $position + ($direction < 0 ? -1 : 1);
            $visible ??= self::visible_cohorts();
            if (isset($ordered[$other]) && self::can_edit($rule, $visible) && self::can_edit($ordered[$other], $visible)) {
                $before = self::order($ordered);
                [$ordered[$position], $ordered[$other]] = [$ordered[$other], $ordered[$position]];
                self::resequence($ordered);
                add_to_config_log('cohortrule_order', $before, self::order($ordered), 'local_redirectafterlogin');
                rules::purge_all();
            }
            return;
        }
    }

    /**
     * The priority order as one line for the config log.
     *
     * @param array $ordered Rule records in priority order.
     * @return string Cohort ids, highest priority first.
     */
    private static function order(array $ordered): string {
        return implode(', ', array_map(fn($rule) => (int) $rule->cohortid, $ordered));
    }

    /**
     * Delete one rule.
     *
     * @param int $ruleid
     * @return void
     */
    public static function delete(int $ruleid): void {
        global $DB;

        if ($rule = $DB->get_record(rules::TABLE, ['id' => $ruleid])) {
            self::remove($rule);
        }
    }

    /**
     * Delete the rule of a cohort, if it has one.
     *
     * @param int $cohortid
     * @return void
     */
    public static function delete_for_cohort(int $cohortid): void {
        global $DB;

        if ($rule = $DB->get_record(rules::TABLE, ['cohortid' => $cohortid])) {
            self::remove($rule);
        }
    }

    /**
     * Delete a rule record, close the gap it leaves in the order, and record the change.
     *
     * @param \stdClass $rule
     * @return void
     */
    private static function remove(\stdClass $rule): void {
        global $DB;

        $DB->delete_records(rules::TABLE, ['id' => $rule->id]);
        self::resequence(array_values(rules::get_all()));
        self::log((int) $rule->cohortid, $rule, null, null);
        rules::purge_all();
    }

    /**
     * Number the rules 0, 1, 2... in the given order.
     *
     * @param array $ordered Rule records in their new order.
     * @return void
     */
    private static function resequence(array $ordered): void {
        global $DB;

        foreach (array_values($ordered) as $sortorder => $rule) {
            if ((int) $rule->sortorder !== $sortorder) {
                $DB->set_field(rules::TABLE, 'sortorder', $sortorder, ['id' => $rule->id]);
            }
        }
    }

    /**
     * The stored form of a typed URL: its root-relative path, or null when empty or off site.
     *
     * The form refuses an off-site URL before this is reached; dropping it here keeps any other
     * caller from storing one.
     *
     * @param string|null $url
     * @return string|null
     */
    private static function clean_url(?string $url): ?string {
        return rules::normalise_local_url($url);
    }

    /**
     * The stored form of a typed home page: as {@see self::clean_url()}, and null for a page that
     * would send the user back to the home page.
     *
     * @param string|null $url
     * @return string|null
     */
    private static function clean_home_url(?string $url): ?string {
        $url = self::clean_url($url);
        return ($url === null || rules::redirects_home($url)) ? null : $url;
    }

    /**
     * Record a rule change in the config log.
     *
     * @param int $cohortid
     * @param \stdClass|null $old The rule before the change, or null for a new rule.
     * @param string|null $loginurl The new login URL.
     * @param string|null $homeurl The new home URL.
     * @return void
     */
    private static function log(int $cohortid, ?\stdClass $old, ?string $loginurl, ?string $homeurl): void {
        $before = $old ? ($old->loginurl ?? '') . ' | ' . ($old->homeurl ?? '') : null;
        $after = ($loginurl === null && $homeurl === null) ? null : ($loginurl ?? '') . ' | ' . ($homeurl ?? '');
        add_to_config_log('cohortrule_' . $cohortid, $before, $after, 'local_redirectafterlogin');
    }
}
