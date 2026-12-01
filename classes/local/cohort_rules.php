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
        $homeurl = self::clean_url($homeurl);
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
     * @param int $ruleid
     * @param string|null $loginurl Root-relative path or absolute URL on this site, or null.
     * @param string|null $homeurl Root-relative path or absolute URL on this site, or null.
     * @return void
     */
    public static function update(int $ruleid, ?string $loginurl, ?string $homeurl): void {
        global $DB;

        $rule = $DB->get_record(rules::TABLE, ['id' => $ruleid], '*', MUST_EXIST);
        $loginurl = self::clean_url($loginurl);
        $homeurl = self::clean_url($homeurl);
        if ($rule->loginurl === $loginurl && $rule->homeurl === $homeurl) {
            return;
        }
        $DB->update_record(rules::TABLE, (object) ['id' => $rule->id, 'loginurl' => $loginurl, 'homeurl' => $homeurl]);
        self::log((int) $rule->cohortid, $rule, $loginurl, $homeurl);
        rules::purge_all();
    }

    /**
     * Swap a rule with its neighbour in the priority order.
     *
     * @param int $ruleid
     * @param int $direction -1 to move up (higher priority), 1 to move down.
     * @return void
     */
    public static function move(int $ruleid, int $direction): void {
        $ordered = array_values(rules::get_all());
        foreach ($ordered as $position => $rule) {
            if ((int) $rule->id !== $ruleid) {
                continue;
            }
            $other = $position + ($direction < 0 ? -1 : 1);
            if (isset($ordered[$other])) {
                [$ordered[$position], $ordered[$other]] = [$ordered[$other], $ordered[$position]];
                self::resequence($ordered);
                rules::purge_all();
            }
            return;
        }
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
