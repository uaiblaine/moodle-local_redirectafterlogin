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
 * Upgrade steps for local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @copyright   Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com> (Coder)
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com> (Maintainer)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

function xmldb_local_redirectafterlogin_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2025040305) {
        // Create parent course toggle table.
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
            // Table exists from a prior upgrade — ensure sectionnum field is present.
            $field = new xmldb_field('sectionnum', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', 'enabled');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // Create per-subcourse section mapping table.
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
        // Recovery step: some environments have the plugin registered at a version above the
        // original table-creation step (e.g. after a partial DB restore) but are missing the
        // tables entirely, which crashes every course page via the before_http_headers hook.
        // Recreate any missing tables. The table_exists guards make this a no-op where they
        // already exist.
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
        // Cohort rules move out of the cohortmappings JSON config blob and into a table, because
        // each cohort now carries two independent URLs plus an explicit priority.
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
            // Keep the old blob around so a downgrade still finds its data.
            set_config('cohortmappingsmigrated', 1, 'local_redirectafterlogin');
        }

        upgrade_plugin_savepoint(true, 2026091001, 'local', 'redirectafterlogin');
    }

    return true;
}
