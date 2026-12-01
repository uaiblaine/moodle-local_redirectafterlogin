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
 * Tests for the writes to the cohort rules.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\local;

use local_redirectafterlogin\rules;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Refusals of add(), the config log, and the ordering of the rules.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(cohort_rules::class)]
final class cohort_rules_test extends \advanced_testcase {
    /**
     * Rows of the config log written for one cohort rule.
     *
     * @param int $cohortid
     * @return array
     */
    private function log_rows(int $cohortid): array {
        global $DB;
        return array_values($DB->get_records(
            'config_log',
            ['plugin' => 'local_redirectafterlogin', 'name' => 'cohortrule_' . $cohortid],
            'id ASC'
        ));
    }

    /**
     * The sort orders of every rule, in priority order, keyed by cohort id.
     *
     * @return array
     */
    private function order(): array {
        $order = [];
        foreach (rules::get_all() as $rule) {
            $order[(int) $rule->cohortid] = (int) $rule->sortorder;
        }
        return $order;
    }

    /**
     * A rule for a missing cohort is refused; one for an existing cohort is the control.
     *
     * @return void
     */
    public function test_add_refuses_a_missing_cohort(): void {
        global $DB;
        $this->resetAfterTest();
        $cohort = $this->getDataGenerator()->create_cohort();

        $this->assertNull(cohort_rules::add((int) $cohort->id + 100, '/x', null));
        $this->assertSame(0, $DB->count_records(rules::TABLE));

        $this->assertNotNull(cohort_rules::add((int) $cohort->id, '/x', null));
        $this->assertSame(1, $DB->count_records(rules::TABLE));
    }

    /**
     * A second rule for the same cohort is refused and the first stays as it was.
     *
     * @return void
     */
    public function test_add_refuses_a_second_rule_for_the_cohort(): void {
        global $DB;
        $this->resetAfterTest();
        $cohort = $this->getDataGenerator()->create_cohort();
        $other = $this->getDataGenerator()->create_cohort();

        $this->assertNotNull(cohort_rules::add((int) $cohort->id, '/first', null));
        $this->assertNull(cohort_rules::add((int) $cohort->id, '/second', '/my/'));
        $this->assertSame(1, $DB->count_records(rules::TABLE));
        $this->assertSame('/first', $DB->get_field(rules::TABLE, 'loginurl', ['cohortid' => $cohort->id]));

        $this->assertNotNull(cohort_rules::add((int) $other->id, '/second', null));
        $this->assertSame(2, $DB->count_records(rules::TABLE));
    }

    /**
     * Two empty or off-site URLs store nothing; one valid URL is enough, and the bad one is dropped.
     *
     * @return void
     */
    public function test_add_refuses_when_no_url_survives(): void {
        global $DB;
        $this->resetAfterTest();
        $cohort = $this->getDataGenerator()->create_cohort();

        $this->assertNull(cohort_rules::add((int) $cohort->id, null, ''));
        $this->assertNull(cohort_rules::add((int) $cohort->id, 'https://evil.example/x', '//evil.example'));
        $this->assertSame(0, $DB->count_records(rules::TABLE));
        $this->assertSame([], $this->log_rows((int) $cohort->id));

        $this->assertNotNull(cohort_rules::add((int) $cohort->id, 'https://evil.example/x', '/my/'));
        $stored = $DB->get_record(rules::TABLE, ['cohortid' => $cohort->id]);
        $this->assertNull($stored->loginurl);
        $this->assertSame('/my/', $stored->homeurl);
    }

    /**
     * An absolute URL on this site is stored as its path.
     *
     * @return void
     */
    public function test_add_stores_the_root_relative_path(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $cohort = $this->getDataGenerator()->create_cohort();

        cohort_rules::add((int) $cohort->id, $CFG->wwwroot . '/x', $CFG->wwwroot . '/my/');
        $stored = $DB->get_record(rules::TABLE, ['cohortid' => $cohort->id]);
        $this->assertSame('/x', $stored->loginurl);
        $this->assertSame('/my/', $stored->homeurl);
    }

    /**
     * Add, update and delete each write one config log row; an update that changes nothing writes none.
     *
     * @return void
     */
    public function test_every_write_is_logged(): void {
        $this->resetAfterTest();
        $cohort = $this->getDataGenerator()->create_cohort();
        $cohortid = (int) $cohort->id;

        $ruleid = cohort_rules::add($cohortid, '/a', null);
        $rows = $this->log_rows($cohortid);
        $this->assertCount(1, $rows);
        $this->assertNull($rows[0]->oldvalue);
        $this->assertSame('/a | ', $rows[0]->value);

        cohort_rules::update($ruleid, '/a', null);
        $this->assertCount(1, $this->log_rows($cohortid));

        cohort_rules::update($ruleid, '/b', '/my/');
        $rows = $this->log_rows($cohortid);
        $this->assertCount(2, $rows);
        $this->assertSame('/a | ', $rows[1]->oldvalue);
        $this->assertSame('/b | /my/', $rows[1]->value);

        cohort_rules::delete($ruleid);
        $rows = $this->log_rows($cohortid);
        $this->assertCount(3, $rows);
        $this->assertSame('/b | /my/', $rows[2]->oldvalue);
        $this->assertNull($rows[2]->value);
    }

    /**
     * Deleting a rule closes the gap in the order.
     *
     * @return void
     */
    public function test_delete_resequences_densely(): void {
        $this->resetAfterTest();
        $cohorts = [];
        $ids = [];
        for ($i = 0; $i < 3; $i++) {
            $cohorts[$i] = (int) $this->getDataGenerator()->create_cohort()->id;
            $ids[$i] = cohort_rules::add($cohorts[$i], '/r' . $i, null);
        }
        $this->assertSame([$cohorts[0] => 0, $cohorts[1] => 1, $cohorts[2] => 2], $this->order());

        cohort_rules::delete($ids[1]);
        $this->assertSame([$cohorts[0] => 0, $cohorts[2] => 1], $this->order());

        // Deleting a rule that is already gone changes nothing.
        cohort_rules::delete($ids[1]);
        $this->assertSame([$cohorts[0] => 0, $cohorts[2] => 1], $this->order());
    }

    /**
     * Moving past either end does nothing; moving inside the list swaps neighbours.
     *
     * @return void
     */
    public function test_move_at_the_ends_is_a_no_op(): void {
        $this->resetAfterTest();
        $cohorts = [];
        $ids = [];
        for ($i = 0; $i < 3; $i++) {
            $cohorts[$i] = (int) $this->getDataGenerator()->create_cohort()->id;
            $ids[$i] = cohort_rules::add($cohorts[$i], '/r' . $i, null);
        }
        $before = $this->order();

        cohort_rules::move($ids[0], -1);
        cohort_rules::move($ids[2], 1);
        $this->assertSame($before, $this->order());

        cohort_rules::move($ids[0], 1);
        $this->assertSame([$cohorts[1] => 0, $cohorts[0] => 1, $cohorts[2] => 2], $this->order());
        cohort_rules::move($ids[2], -1);
        $this->assertSame([$cohorts[1] => 0, $cohorts[2] => 1, $cohorts[0] => 2], $this->order());
    }
}
