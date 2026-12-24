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
 * Tests for the event observers.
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
 * The login redirect and the clean-up of the settings of a deleted course.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(observer::class)]
final class observer_test extends \advanced_testcase {
    /**
     * Reset the session property the observer writes.
     *
     * @return void
     */
    protected function setUp(): void {
        global $SESSION;
        parent::setUp();
        $SESSION = new \stdClass();
    }

    /**
     * A member of a cohort whose rule sends logins to /course/index.php, with the plugin enabled.
     *
     * @return \stdClass The user.
     */
    private function member(): \stdClass {
        set_config('enableplugin', 1, 'local_redirectafterlogin');
        $user = $this->getDataGenerator()->create_user();
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $user->id);
        cohort_rules::add((int) $cohort->id, '/course/index.php', null);
        return $user;
    }

    /**
     * Trigger a real login event.
     *
     * @param \stdClass $user
     * @return void
     */
    private function login(\stdClass $user): void {
        \core\event\user_loggedin::create([
            'userid' => $user->id,
            'objectid' => $user->id,
            'other' => ['username' => $user->username],
        ])->trigger();
    }

    /**
     * An empty wantsurl is replaced by the rule's login URL.
     *
     * @return void
     */
    public function test_empty_wantsurl_is_set(): void {
        global $SESSION;
        $this->resetAfterTest();
        $user = $this->member();

        $this->login($user);

        $this->assertSame((new \moodle_url('/course/index.php'))->out(false), $SESSION->wantsurl);
    }

    /**
     * The home page forms of wantsurl.
     *
     * @return array
     */
    public static function home_urls(): array {
        global $CFG;
        return [
            'slash' => ['/'],
            'dashboard' => ['/my/'],
            'absolute front page' => [$CFG->wwwroot . '/'],
            'absolute dashboard' => [$CFG->wwwroot . '/my/'],
        ];
    }

    /**
     * A wantsurl that names a home page is replaced.
     *
     * @param string $wantsurl
     * @return void
     */
    #[DataProvider('home_urls')]
    public function test_home_wantsurl_is_replaced(string $wantsurl): void {
        global $SESSION;
        $this->resetAfterTest();
        $user = $this->member();
        $SESSION->wantsurl = $wantsurl;

        $this->login($user);

        $this->assertSame((new \moodle_url('/course/index.php'))->out(false), $SESSION->wantsurl);
    }

    /**
     * A wantsurl that names another page is kept (the home forms above are the control).
     *
     * @return void
     */
    public function test_other_wantsurl_is_kept(): void {
        global $CFG, $SESSION;
        $this->resetAfterTest();
        $user = $this->member();
        $SESSION->wantsurl = $CFG->wwwroot . '/course/view.php?id=5';

        $this->login($user);

        $this->assertSame($CFG->wwwroot . '/course/view.php?id=5', $SESSION->wantsurl);
    }

    /**
     * A disabled plugin leaves the session alone; enabling it is the control.
     *
     * @return void
     */
    public function test_disabled_plugin_does_nothing(): void {
        global $SESSION;
        $this->resetAfterTest();
        $user = $this->member();
        set_config('enableplugin', 0, 'local_redirectafterlogin');

        $this->login($user);
        $this->assertObjectNotHasProperty('wantsurl', $SESSION);

        set_config('enableplugin', 1, 'local_redirectafterlogin');
        $this->login($user);
        $this->assertNotEmpty($SESSION->wantsurl);
    }

    /**
     * A site administrator is excluded unless the setting includes them.
     *
     * @return void
     */
    public function test_excluded_admin_is_untouched(): void {
        global $SESSION;
        $this->resetAfterTest();
        set_config('enableplugin', 1, 'local_redirectafterlogin');
        $admin = get_admin();
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $admin->id);
        cohort_rules::add((int) $cohort->id, '/course/index.php', null);

        $this->login($admin);
        $this->assertObjectNotHasProperty('wantsurl', $SESSION);

        set_config('includeadmin', 1, 'local_redirectafterlogin');
        $this->login($admin);
        $this->assertSame((new \moodle_url('/course/index.php'))->out(false), $SESSION->wantsurl);
    }

    /**
     * Login destinations that core on its own would take for the home page, and one it would not.
     *
     * @return array The rule's login URL and the script that must be opened.
     */
    public static function home_spellings(): array {
        return [
            'dashboard' => ['/my/', '/my/index.php'],
            'my courses' => ['/my/courses.php', '/my/courses.php'],
            'control: another page' => ['/course/index.php', '/course/index.php'],
        ];
    }

    /**
     * A rule or a site-wide setting naming the Dashboard or "My courses" sends the user there.
     *
     * The answer is core's own function, asked with a home page that is neither of the two: the
     * site's front page, then a cohort home page.
     *
     * @param string $loginurl
     * @param string $script
     * @return void
     */
    #[DataProvider('home_spellings')]
    public function test_a_home_page_works_as_the_login_destination(string $loginurl, string $script): void {
        global $CFG, $SESSION;
        require_once($CFG->dirroot . '/login/lib.php');
        $this->resetAfterTest();
        set_config('enableplugin', 1, 'local_redirectafterlogin');
        set_config('enabledashboard', 1);
        set_config('enablemycourses', 1);
        set_config('defaulthomepage', HOMEPAGE_SITE);

        // The site-wide setting, for a user without a rule.
        set_config('redirecturl', $loginurl, 'local_redirectafterlogin');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->login($user);
        $this->assertSame($CFG->wwwroot . $script, preg_replace('~#.*~', '', core_login_get_return_url()), 'site-wide');

        // The cohort's rule, whose members have a home page too.
        set_config('redirecturl', '', 'local_redirectafterlogin');
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $user->id);
        cohort_rules::add((int) $cohort->id, $loginurl, '/user/preferences.php');
        unset($SESSION->wantsurl);
        $this->login($user);
        $this->assertSame('/user/preferences.php', $CFG->defaulthomepage, 'Precondition: another home page applies.');
        $this->assertSame($CFG->wwwroot . $script, preg_replace('~#.*~', '', core_login_get_return_url()), 'cohort rule');

        // Control: "/" still means the user's home page.
        cohort_rules::update(
            (int) array_key_first(rules::get_all()),
            '/',
            '/user/preferences.php'
        );
        unset($SESSION->wantsurl);
        $this->login($user);
        $this->assertSame($CFG->wwwroot . '/user/preferences.php', core_login_get_return_url(), 'the home page');
    }

    /**
     * The Moodle App's automatic login keeps the page the user opened in the app: no destination is left.
     *
     * @return void
     */
    public function test_the_apps_automatic_login_gets_no_destination(): void {
        global $SCRIPT, $SESSION;
        $this->resetAfterTest();
        $user = $this->member();
        $before = $SCRIPT;

        try {
            $SCRIPT = '/admin/tool/mobile/autologin.php';
            $this->login($user);
            $this->assertObjectNotHasProperty('wantsurl', $SESSION);
            $this->assertObjectNotHasProperty(rules::LANDING, $SESSION);

            $SCRIPT = '/login/index.php';
            $this->login($user);
            $this->assertNotEmpty($SESSION->wantsurl);
            $this->assertSame($SESSION->wantsurl, $SESSION->{rules::LANDING});
        } finally {
            $SCRIPT = $before;
        }
    }

    /**
     * The cohort home page is applied to the login request itself.
     *
     * @return void
     */
    public function test_login_applies_the_cohort_home_page(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('enableplugin', 1, 'local_redirectafterlogin');
        $user = $this->getDataGenerator()->create_user();
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $user->id);
        // The test site disables "My courses", which would make that page a home page loop.
        set_config('enablemycourses', 1);
        cohort_rules::add((int) $cohort->id, null, '/my/courses.php');
        $CFG->defaulthomepage = HOMEPAGE_SITE;

        $this->login($user);

        $this->assertSame('/my/courses.php', $CFG->defaulthomepage);
    }

    /**
     * Deleting a course removes the settings that name it as parent or as linked course, and no other.
     *
     * @return void
     */
    public function test_course_deletion_removes_its_settings(): void {
        global $DB;
        $this->resetAfterTest();
        $parent = $this->getDataGenerator()->create_course();
        $linked = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $othertwo = $this->getDataGenerator()->create_course();
        foreach ([$parent, $other] as $course) {
            $DB->insert_record('local_redirectafterlogin_course', (object) ['courseid' => $course->id, 'enabled' => 1]);
        }
        $DB->insert_record('local_redirectafterlogin_map', (object) [
            'courseid' => $parent->id, 'subcourseid' => $linked->id, 'sectionnum' => 1,
        ]);
        $DB->insert_record('local_redirectafterlogin_map', (object) [
            'courseid' => $other->id, 'subcourseid' => $linked->id, 'sectionnum' => 1,
        ]);
        $DB->insert_record('local_redirectafterlogin_map', (object) [
            'courseid' => $other->id, 'subcourseid' => $othertwo->id, 'sectionnum' => 2,
        ]);

        delete_course($parent, false);
        $this->assertFalse($DB->record_exists('local_redirectafterlogin_course', ['courseid' => $parent->id]));
        $this->assertFalse($DB->record_exists('local_redirectafterlogin_map', ['courseid' => $parent->id]));
        $this->assertTrue($DB->record_exists('local_redirectafterlogin_course', ['courseid' => $other->id]));
        $this->assertSame(2, $DB->count_records('local_redirectafterlogin_map'));

        delete_course($linked, false);
        $this->assertFalse($DB->record_exists('local_redirectafterlogin_map', ['subcourseid' => $linked->id]));
        $this->assertSame(1, $DB->count_records('local_redirectafterlogin_map', ['courseid' => $other->id]));
    }

    /**
     * A guest login keeps the guest's wantsurl, whatever the site setting says.
     *
     * @return void
     */
    public function test_guest_login_is_left_alone(): void {
        global $SESSION;
        $this->resetAfterTest();
        set_config('enableplugin', 1, 'local_redirectafterlogin');
        set_config('redirecturl', '/user/preferences.php', 'local_redirectafterlogin');

        $SESSION->wantsurl = null;
        $this->login(guest_user());
        $this->assertEmpty($SESSION->wantsurl);

        $SESSION->wantsurl = null;
        $this->login($this->getDataGenerator()->create_user());
        $this->assertSame((new \moodle_url('/user/preferences.php'))->out(false), $SESSION->wantsurl);
    }
}
