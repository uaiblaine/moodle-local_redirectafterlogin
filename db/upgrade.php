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
 * Upgrade steps of local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade local_redirectafterlogin from an earlier version.
 *
 * The steps up to 2026091001 are upstream's and stay as they are, so a site moving from an upstream
 * release reaches the same schema; the later ones are the fork's.
 *
 * @param int $oldversion The version installed before this upgrade.
 * @return bool
 */
function xmldb_local_redirectafterlogin_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2025040305) {
        $table = new xmldb_table('local_redirectafterlogin_course');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('sectionnum', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('courseid_unique', XMLDB_INDEX_UNIQUE, ['courseid']);
            $dbman->create_table($table);
        } else {
            // An earlier build created the table without sectionnum.
            $field = new xmldb_field('sectionnum', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', 'enabled');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table2 = new xmldb_table('local_redirectafterlogin_map');
        if (!$dbman->table_exists($table2)) {
            $table2->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table2->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table2->add_field('subcourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table2->add_field('sectionnum', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
            $table2->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table2->add_index('courseid_subcourseid_unique', XMLDB_INDEX_UNIQUE, ['courseid', 'subcourseid']);
            $dbman->create_table($table2);
        }

        upgrade_plugin_savepoint(true, 2025040305, 'local', 'redirectafterlogin');
    }

    if ($oldversion < 2026072001) {
        // Recreate the two course tables where a site records a version above 2025040305 without
        // them (a partial database restore); a no-op where they exist.
        $table = new xmldb_table('local_redirectafterlogin_course');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('sectionnum', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('courseid_unique', XMLDB_INDEX_UNIQUE, ['courseid']);
            $dbman->create_table($table);
        }

        $table2 = new xmldb_table('local_redirectafterlogin_map');
        if (!$dbman->table_exists($table2)) {
            $table2->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table2->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table2->add_field('subcourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table2->add_field('sectionnum', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
            $table2->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table2->add_index('courseid_subcourseid_unique', XMLDB_INDEX_UNIQUE, ['courseid', 'subcourseid']);
            $dbman->create_table($table2);
        }

        upgrade_plugin_savepoint(true, 2026072001, 'local', 'redirectafterlogin');
    }

    if ($oldversion < 2026091001) {
        // Cohort rules move from the cohortmappings JSON setting to a table holding two URLs and a
        // priority per cohort. The URLs are copied unchecked; rules::get_for_user() ignores one
        // that is not a page of this site.
        $table = new xmldb_table('local_redirectafterlogin_coh');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('cohortid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('loginurl', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
            $table->add_field('homeurl', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
            $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('cohortid_unique', XMLDB_INDEX_UNIQUE, ['cohortid']);
            $table->add_index('sortorder', XMLDB_INDEX_NOTUNIQUE, ['sortorder']);
            $dbman->create_table($table);
        }

        $legacy = json_decode((string) get_config('local_redirectafterlogin', 'cohortmappings'), true);
        if (is_array($legacy)) {
            $sortorder = 0;
            foreach ($legacy as $cohortid => $url) {
                $cohortid = (int) $cohortid;
                // A value the column cannot hold would stop the upgrade; skip it.
                if (!is_string($url) || core_text::strlen($url) > 1333) {
                    continue;
                }
                if ($cohortid <= 0 || $DB->record_exists('local_redirectafterlogin_coh', ['cohortid' => $cohortid])) {
                    continue;
                }
                $DB->insert_record('local_redirectafterlogin_coh', (object) [
                    'cohortid' => $cohortid,
                    'loginurl' => (string) $url,
                    'homeurl' => null,
                    'sortorder' => $sortorder++,
                ]);
            }
            // The JSON setting stays, so a downgrade still finds its rules.
            set_config('cohortmappingsmigrated', 1, 'local_redirectafterlogin');
        }

        upgrade_plugin_savepoint(true, 2026091001, 'local', 'redirectafterlogin');
    }

    if ($oldversion < 2026120102) {
        // Section mappings that no live subcourse activity backs any more (the activity was
        // deleted or repointed before the plugin started removing them) would apply again if an
        // activity linked the course anew. Inlined from section_redirect::forget_unlinked().
        $moduleid = $DB->get_field('modules', 'id', ['name' => 'subcourse']);
        if (!$moduleid || !$dbman->table_exists('subcourse')) {
            $DB->delete_records('local_redirectafterlogin_map');
        } else {
            $DB->delete_records_select('local_redirectafterlogin_map', "NOT EXISTS (
                SELECT 1
                  FROM {subcourse} ls
                  JOIN {course_modules} lcm ON lcm.instance = ls.id
                                           AND lcm.module = :moduleid
                                           AND lcm.deletioninprogress = 0
                 WHERE ls.course = {local_redirectafterlogin_map}.courseid
                   AND ls.refcourse = {local_redirectafterlogin_map}.subcourseid)", ['moduleid' => $moduleid]);
        }
        upgrade_plugin_savepoint(true, 2026120102, 'local', 'redirectafterlogin');
    }

    if ($oldversion < 2026122400) {
        // A mapping names its section by id from now on. The section that has the stored number today
        // is the one visitors are being sent to; a number no section has stays 0, which opens none.
        $table = new xmldb_table('local_redirectafterlogin_map');
        $field = new xmldb_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'sectionnum');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $DB->execute("UPDATE {local_redirectafterlogin_map}
                         SET sectionid = COALESCE((
                             SELECT cs.id
                               FROM {course_sections} cs
                              WHERE cs.course = {local_redirectafterlogin_map}.subcourseid
                                AND cs.section = {local_redirectafterlogin_map}.sectionnum), 0)
                       WHERE sectionid = 0");
        upgrade_plugin_savepoint(true, 2026122400, 'local', 'redirectafterlogin');
    }

    if ($oldversion < 2026122401) {
        // The site-wide page after login was stored as /my/ by default and had no effect, because core
        // takes that address for "the home page". It would have one now, over every home page of the
        // site, so the default goes; any other value was typed by somebody and stays.
        if (get_config('local_redirectafterlogin', 'redirecturl') === '/my/') {
            set_config('redirecturl', '', 'local_redirectafterlogin');
        }
        upgrade_plugin_savepoint(true, 2026122401, 'local', 'redirectafterlogin');
    }

    return true;
}
