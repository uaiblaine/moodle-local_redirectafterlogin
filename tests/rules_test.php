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
 * Tests for the resolution of the cohort rules.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin;

use local_redirectafterlogin\local\cohort_rules;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The URL gate, the per-user resolution, the exclusions and the cache coherence of the rules.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(rules::class)]
#[CoversClass(observer::class)]
final class rules_test extends \advanced_testcase {
    /**
     * Accepted URLs and what they reduce to.
     *
     * @return array
     */
    public static function accepted_urls(): array {
        global $CFG;
        return [
            'dashboard' => ['/my/', '/my/'],
            'query string' => ['/course/view.php?id=2', '/course/view.php?id=2'],
            'absolute form' => [$CFG->wwwroot . '/my/', '/my/'],
            'longest stored path' => ['/' . str_repeat('a', 1332), '/' . str_repeat('a', 1332)],
        ];
    }

    /**
     * An on-site URL is reduced to its root-relative path.
     *
     * @param string $url
     * @param string $expected
     * @return void
     */
    #[DataProvider('accepted_urls')]
    public function test_normalise_local_url_accepts(string $url, string $expected): void {
        $this->assertSame($expected, rules::normalise_local_url($url));
    }

    /**
     * Refused URLs.
     *
     * @return array
     */
    public static function refused_urls(): array {
        global $CFG;
        return [
            'empty' => [''],
            'relative' => ['my/'],
            'other host' => ['https://evil.example/x'],
            'host prefix trick' => [$CFG->wwwroot . '.evil.example/x'],
            'protocol relative' => ['//evil.example/x'],
            'backslash' => ['/\\evil'],
            'dot segments' => ['/a/../index.php'],
            'encoded dot segments' => ['/%2e%2e/x'],
            'script scheme' => ['javascript:alert(1)'],
            'one character too long' => ['/' . str_repeat('a', 1333)],
            // Only core's PARAM_LOCALURL test refuses these.
            'markup' => ['/x"><img src=x onerror=alert(1)>'],
            'space' => ['/a b'],
        ];
    }

    /**
     * A URL that is not a page of this site is refused (the accepted cases are the control).
     *
     * @param string $url
     * @return void
     */
    #[DataProvider('refused_urls')]
    public function test_normalise_local_url_refuses(string $url): void {
        $this->assertNull(rules::normalise_local_url($url));
        $this->assertSame('/my/', rules::normalise_local_url('/my/'));
    }

    /**
     * Spellings of the front page, and pages that are not it.
     *
     * @return array
     */
    public static function root_paths(): array {
        return [
            'slash' => ['/', true],
            'index' => ['/index.php', true],
            'slash argument' => ['/index.php/x', true],
            'upper case' => ['/INDEX.PHP', true],
            'encoded' => ['/%69ndex.php', true],
            'query only' => ['/?redirect=0', true],
            'dashboard' => ['/my/', false],
            'course index' => ['/course/index.php', false],
        ];
    }

    /**
     * Every spelling of the front page is recognised.
     *
     * @param string $path
     * @param bool $expected
     * @return void
     */
    #[DataProvider('root_paths')]
    public function test_points_at_site_root(string $path, bool $expected): void {
        $this->assertSame($expected, rules::points_at_site_root($path));
    }

    /**
     * The form's error for each field.
     *
     * @return void
     */
    public function test_url_error(): void {
        $this->assertNull(rules::url_error('loginurl', ''));
        $this->assertNull(rules::url_error('homeurl', '   '));
        $this->assertSame(
            get_string('invalidurl', 'local_redirectafterlogin'),
            rules::url_error('loginurl', 'https://evil.example/x')
        );
        $this->assertSame(
            get_string('homeurlloop', 'local_redirectafterlogin'),
            rules::url_error('homeurl', '/')
        );
        // The front page is a fine place to send a user once.
        $this->assertNull(rules::url_error('loginurl', '/'));
        $this->assertNull(rules::url_error('homeurl', '/my/'));
    }

    /**
     * Create a cohort with one member, and optionally its rule.
     *
     * @param \stdClass $user
     * @param string|null $loginurl
     * @param string|null $homeurl
     * @return \stdClass The cohort.
     */
    private function cohort_with_rule(\stdClass $user, ?string $loginurl, ?string $homeurl): \stdClass {
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $user->id);
        cohort_rules::add((int) $cohort->id, $loginurl, $homeurl);
        return $cohort;
    }

    /**
     * Each field comes from the highest priority cohort that defines it, and moving a rule flips it.
     *
     * @return void
     */
    public function test_get_for_user_priority_per_field(): void {
        global $DB;
        $this->resetAfterTest();
        // Reordering needs the right to edit both rules: an administrator here.
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $this->cohort_with_rule($user, '/a-login', null);
        $b = $this->cohort_with_rule($user, '/b-login', '/b-home');

        $resolved = rules::get_for_user((int) $user->id);
        $this->assertSame('/a-login', $resolved['loginurl']);
        $this->assertSame('/b-home', $resolved['homeurl']);

        $ruleid = (int) $DB->get_field(rules::TABLE, 'id', ['cohortid' => $b->id]);
        cohort_rules::move($ruleid, -1);

        $resolved = rules::get_for_user((int) $user->id);
        $this->assertSame('/b-login', $resolved['loginurl']);
        $this->assertSame('/b-home', $resolved['homeurl']);
    }

    /**
     * A stored off-site URL is skipped; with nothing left the site-wide setting answers.
     *
     * @return void
     */
    public function test_stored_off_site_url_is_skipped(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $first = $this->getDataGenerator()->create_cohort();
        $second = $this->getDataGenerator()->create_cohort();
        cohort_add_member($first->id, $user->id);
        cohort_add_member($second->id, $user->id);
        $DB->insert_record(rules::TABLE, (object) [
            'cohortid' => $first->id, 'loginurl' => 'https://evil.example/x', 'homeurl' => null, 'sortorder' => 0,
        ]);
        set_config('redirecturl', '/my/courses.php', 'local_redirectafterlogin');

        // Only the stored off-site value: the site setting answers.
        $this->assertNull(rules::get_for_user((int) $user->id)['loginurl']);
        $this->assertSame('/my/courses.php', rules::get_login_url((int) $user->id));

        // Control: a later cohort's valid value is used instead.
        $DB->insert_record(rules::TABLE, (object) [
            'cohortid' => $second->id, 'loginurl' => '/second', 'homeurl' => null, 'sortorder' => 1,
        ]);
        rules::purge_all();
        $this->assertSame('/second', rules::get_login_url((int) $user->id));
    }

    /**
     * The home page is never the front page, whatever is stored.
     *
     * @return void
     */
    public function test_get_home_url_never_returns_the_front_page(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $user->id);
        $ruleid = $DB->insert_record(rules::TABLE, (object) [
            'cohortid' => $cohort->id, 'loginurl' => null, 'homeurl' => '/index.php', 'sortorder' => 0,
        ]);
        $this->assertSame('/index.php', rules::get_for_user((int) $user->id)['homeurl']);
        $this->assertNull(rules::get_home_url((int) $user->id));

        $DB->set_field(rules::TABLE, 'homeurl', '/my/', ['id' => $ruleid]);
        rules::purge_all();
        $this->assertSame('/my/', rules::get_home_url((int) $user->id));
    }

    /**
     * The site administrator is excluded unless the setting includes them.
     *
     * @return void
     */
    public function test_site_admin_exclusion(): void {
        $this->resetAfterTest();
        $adminid = (int) get_admin()->id;
        set_config('redirecturl', '/my/courses.php', 'local_redirectafterlogin');

        $this->assertTrue(rules::is_excluded($adminid));
        $this->assertNull(rules::get_login_url($adminid));

        set_config('includeadmin', 1, 'local_redirectafterlogin');
        $this->assertFalse(rules::is_excluded($adminid));
        $this->assertSame('/my/courses.php', rules::get_login_url($adminid));
    }

    /**
     * The manager exclusion reads the archetype, not the role id.
     *
     * @return void
     */
    public function test_manager_exclusion_reads_the_archetype(): void {
        $this->resetAfterTest();
        $systemid = \context_system::instance()->id;
        set_config('redirecturl', '/my/courses.php', 'local_redirectafterlogin');

        $manager = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $secondmanager = create_role('Second manager', 'secondmanager', '', 'manager');
        $teacherrole = create_role('System teacher', 'systemteacher', '', 'editingteacher');
        $this->assertNotEquals(1, $secondmanager);
        role_assign($secondmanager, $manager->id, $systemid);
        role_assign($teacherrole, $teacher->id, $systemid);

        $this->assertTrue(rules::is_excluded((int) $manager->id));
        $this->assertNull(rules::get_login_url((int) $manager->id));

        // Controls: a role of another archetype does not exclude, and the setting lifts the exclusion.
        $this->assertFalse(rules::is_excluded((int) $teacher->id));
        $this->assertSame('/my/courses.php', rules::get_login_url((int) $teacher->id));
        set_config('includemanager', 1, 'local_redirectafterlogin');
        $this->assertFalse(rules::is_excluded((int) $manager->id));
        $this->assertSame('/my/courses.php', rules::get_login_url((int) $manager->id));
    }

    /**
     * Cohort membership events keep the cache in step, with no manual purge.
     *
     * @return void
     */
    public function test_membership_events_purge_the_user(): void {
        // The observers wait for the commit, and a test runs in a transaction unless it opts out.
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_rules::add((int) $cohort->id, '/member-login', null);

        $this->assertNull(rules::get_for_user((int) $user->id)['loginurl']);
        cohort_add_member($cohort->id, $user->id);
        $this->assertSame('/member-login', rules::get_for_user((int) $user->id)['loginurl']);
        cohort_remove_member($cohort->id, $user->id);
        $this->assertNull(rules::get_for_user((int) $user->id)['loginurl']);
    }

    /**
     * Assigning and unassigning a manager archetype role at system level purges the flag.
     *
     * @return void
     */
    public function test_system_role_events_purge_the_manager_flag(): void {
        // The observers wait for the commit, and a test runs in a transaction unless it opts out.
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $roleid = create_role('Second manager', 'secondmanager', '', 'manager');
        $systemid = \context_system::instance()->id;

        $this->assertFalse(rules::get_for_user((int) $user->id)['manager']);
        role_assign($roleid, $user->id, $systemid);
        $this->assertTrue(rules::get_for_user((int) $user->id)['manager']);
        role_unassign($roleid, $user->id, $systemid);
        $this->assertFalse(rules::get_for_user((int) $user->id)['manager']);
    }

    /**
     * Deleting a cohort removes its rule, and the member stops receiving its URL.
     *
     * @return void
     */
    public function test_cohort_deletion_removes_the_rule(): void {
        global $DB;
        // The observers wait for the commit, and a test runs in a transaction unless it opts out.
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $doomed = $this->cohort_with_rule($user, '/doomed', null);
        $kept = $this->getDataGenerator()->create_cohort();
        cohort_rules::add((int) $kept->id, '/kept', null);

        $this->assertSame('/doomed', rules::get_for_user((int) $user->id)['loginurl']);
        cohort_delete_cohort($doomed);

        $this->assertFalse($DB->record_exists(rules::TABLE, ['cohortid' => $doomed->id]));
        $this->assertTrue($DB->record_exists(rules::TABLE, ['cohortid' => $kept->id]));
        $this->assertNull(rules::get_for_user((int) $user->id)['loginurl']);
    }

    /**
     * Home pages that would send the user back to the home page are refused, on save and on use.
     *
     * @return void
     */
    public function test_redirects_home(): void {
        global $DB;
        $this->resetAfterTest();

        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        course_create_sections_if_missing(SITEID, [0, 1]);
        $frontsection = $DB->get_field('course_sections', 'id', ['course' => SITEID, 'section' => 1]);
        $course = $this->getDataGenerator()->create_course(['numsections' => 1]);
        $coursesection = $DB->get_field('course_sections', 'id', ['course' => $course->id, 'section' => 1]);

        $this->assertTrue(rules::redirects_home('/course/view.php?id=' . SITEID));
        $this->assertFalse(rules::redirects_home('/course/view.php?id=' . $course->id));
        $this->assertTrue(rules::redirects_home('/course/section.php?id=' . $frontsection));
        $this->assertFalse(rules::redirects_home('/course/section.php?id=' . $coursesection));

        set_config('enabledashboard', 1);
        set_config('enablemycourses', 1);
        $this->assertFalse(rules::redirects_home('/my/'));
        $this->assertFalse(rules::redirects_home('/my/courses.php'));
        set_config('enabledashboard', 0);
        set_config('enablemycourses', 0);
        $this->assertTrue(rules::redirects_home('/my/'));
        $this->assertTrue(rules::redirects_home('/my/index.php'));
        $this->assertTrue(rules::redirects_home('/my/courses.php'));
        $this->assertNotNull(rules::url_error('homeurl', '/my/courses.php'));
        $this->assertNull(rules::url_error('loginurl', '/my/courses.php'));
    }

    /**
     * A stored home page that has become a loop since it was saved is not applied.
     *
     * @return void
     */
    public function test_home_page_that_became_a_loop_is_not_applied(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $user->id);
        set_config('enablemycourses', 1);
        \local_redirectafterlogin\local\cohort_rules::add((int) $cohort->id, null, '/my/courses.php');
        $this->assertSame('/my/courses.php', rules::get_home_url((int) $user->id));

        set_config('enablemycourses', 0);
        $this->assertNull(rules::get_home_url((int) $user->id));
    }

    /**
     * course/view.php by shortname or idnumber, and scripts with slash arguments, loop as well.
     *
     * @return void
     */
    public function test_redirects_home_other_spellings(): void {
        global $DB;
        $this->resetAfterTest();
        $DB->set_field('course', 'idnumber', 'sitehome', ['id' => SITEID]);
        $site = get_site();
        $course = $this->getDataGenerator()->create_course(['shortname' => 'C1', 'idnumber' => 'c1']);

        $this->assertTrue(rules::redirects_home('/course/view.php?name=' . rawurlencode($site->shortname)));
        $this->assertTrue(rules::redirects_home('/course/view.php?idnumber=sitehome'));
        $this->assertFalse(rules::redirects_home('/course/view.php?name=C1'));
        $this->assertFalse(rules::redirects_home('/course/view.php?idnumber=c1'));
        $this->assertTrue(rules::redirects_home('/course/view.php/x?id=' . SITEID));
        $this->assertFalse(rules::redirects_home('/course/view.php/x?id=' . $course->id));

        set_config('enablemycourses', 0);
        $this->assertTrue(rules::redirects_home('/my/courses.php/x'));
        set_config('enablemycourses', 1);
        $this->assertFalse(rules::redirects_home('/my/courses.php/x'));
    }

    /**
     * A URL that core's cleaning changes (invalid UTF-8) is refused, not returned as it came.
     *
     * @return void
     */
    public function test_normalise_local_url_refuses_what_core_changes(): void {
        $this->assertNull(rules::normalise_local_url("/course/view.php?id=2\xff"));
        $this->assertSame('/course/view.php?id=2', rules::normalise_local_url('/course/view.php?id=2'));
    }

    /**
     * The guest gets no login destination, whatever the site setting says.
     *
     * @return void
     */
    public function test_guest_gets_no_login_url(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('redirecturl', '/user/preferences.php', 'local_redirectafterlogin');
        $this->assertNull(rules::get_login_url((int) $CFG->siteguest));
        $user = $this->getDataGenerator()->create_user();
        $this->assertSame('/user/preferences.php', rules::get_login_url((int) $user->id));
    }

    /**
     * course/view.php skips a name of "0" and strips tags from it; the loop check does the same.
     *
     * @return void
     */
    public function test_redirects_home_mirrors_course_view_cleaning(): void {
        $site = get_site();
        $this->assertTrue(rules::redirects_home('/course/view.php?name=0&id=' . SITEID));
        $this->assertTrue(rules::redirects_home('/course/view.php?name=' . rawurlencode('<b>' . $site->shortname . '</b>')));
        $this->assertFalse(rules::redirects_home('/course/view.php?name[]=x&id=2'));
    }

    /**
     * An id sent as an array to course/section.php is not a course section, and raises nothing.
     *
     * @return void
     */
    public function test_redirects_home_ignores_an_array_section_id(): void {
        $this->assertFalse(rules::redirects_home('/course/section.php?id[]=1'));
        $this->assertFalse(rules::redirects_home('/course/section.php?id=0'));
    }

    /**
     * A page opened by another request before a change is committed does not leave the old rule cached.
     *
     * The read inside the transaction stands for that request: whatever it stores in the cache, it
     * read before the commit. Core's web services change cohort members in one transaction like this.
     *
     * @return void
     */
    public function test_a_change_is_forgotten_after_its_commit(): void {
        global $DB;
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $cohort = $this->cohort_with_rule($user, '/member-login', null);
        $stale = rules::get_for_user((int) $user->id);
        $this->assertSame('/member-login', $stale['loginurl']);

        $transaction = $DB->start_delegated_transaction();
        cohort_remove_member($cohort->id, $user->id);
        \cache::make('local_redirectafterlogin', rules::CACHE)->set((int) $user->id, $stale);
        $transaction->allow_commit();

        $this->assertNull(rules::get_for_user((int) $user->id)['loginurl']);
    }

    /**
     * Every observer that forgets a cached rule runs after the commit; the login's runs at once.
     *
     * The members are read from db/events.php, by what each callback calls.
     *
     * @return void
     */
    public function test_every_observer_that_purges_waits_for_the_commit(): void {
        $observers = [];
        require(__DIR__ . '/../db/events.php');

        $purging = 0;
        foreach ($observers as $observer) {
            $method = new \ReflectionMethod(...explode('::', ltrim($observer['callback'], '\\')));
            $lines = array_slice(
                file($method->getFileName()),
                $method->getStartLine() - 1,
                $method->getEndLine() - $method->getStartLine() + 1
            );
            $purges = preg_match('/rules::purge_|cohort_rules::delete/', implode('', $lines)) === 1;
            if ($method->getName() === 'user_loggedin') {
                $this->assertTrue($observer['internal'] ?? true, 'The login redirect is part of the login.');
                continue;
            }
            $this->assertSame(!$purges, $observer['internal'] ?? true, $observer['eventname']);
            $purging += (int) $purges;
        }
        $this->assertSame(8, $purging);
    }
}
