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

namespace local_redirectafterlogin;

use local_redirectafterlogin\local\cohort_rules;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The home page override of the after_config hook.
 *
 * after_config() itself returns on CLI_SCRIPT, which PHPUnit always defines, so these tests enter
 * through apply_home_page(), the part past that guard; Behat covers the hook in a request.
 *
 * @package    local_redirectafterlogin
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(hook_callbacks::class)]
final class hook_callbacks_test extends \advanced_testcase {
    /** @var string The site value the override must leave alone or replace. */
    private const SITEHOME = '1';

    /**
     * Enable the plugin and start from a known site home page and an empty request.
     */
    protected function setUp(): void {
        global $CFG, $SESSION;
        parent::setUp();
        $this->resetAfterTest();
        set_config('enableplugin', 1, 'local_redirectafterlogin');
        $CFG->defaulthomepage = self::SITEHOME;
        unset($SESSION->{rules::ESCAPEFLAG});
        $_GET = [];
        unset($SESSION->wantsurl, $SESSION->{rules::LANDING});
    }

    /**
     * Clear the request parameters a test set.
     */
    protected function tearDown(): void {
        $_GET = [];
        parent::tearDown();
    }

    /**
     * Log in a member of a cohort whose rule sets the home page to /course/index.php.
     *
     * @return \stdClass The user.
     */
    private function login_member(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $user->id);
        cohort_rules::add((int) $cohort->id, null, '/course/index.php');
        $this->setUser($user);
        return $user;
    }

    /**
     * A member's home page becomes the cohort's; a user without a rule keeps the site's.
     */
    public function test_member_gets_the_cohort_home_page(): void {
        global $CFG;

        $this->setUser($this->getDataGenerator()->create_user());
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame(self::SITEHOME, $CFG->defaulthomepage);

        $this->login_member();
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame('/course/index.php', $CFG->defaulthomepage);
    }

    /**
     * Administration pages keep the site value, which they show and save.
     */
    public function test_admin_pages_keep_the_site_value(): void {
        global $CFG;

        $this->login_member();
        hook_callbacks::apply_home_page('/admin/settings.php');
        $this->assertSame(self::SITEHOME, $CFG->defaulthomepage);

        hook_callbacks::apply_home_page('/my/index.php');
        $this->assertSame('/course/index.php', $CFG->defaulthomepage);
    }

    /**
     * Nothing is overridden while the plugin is disabled.
     */
    public function test_disabled_plugin_overrides_nothing(): void {
        global $CFG;

        $this->login_member();
        set_config('enableplugin', 0, 'local_redirectafterlogin');
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame(self::SITEHOME, $CFG->defaulthomepage);
    }

    /**
     * The guest is never given a cohort home page.
     */
    public function test_guest_is_left_alone(): void {
        global $CFG;

        $this->setGuestUser();
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame(self::SITEHOME, $CFG->defaulthomepage);
    }

    /**
     * ?nohomeredirect=1 suspends the override for the rest of the session; =0 restores it.
     */
    public function test_escape_parameter_lasts_for_the_session(): void {
        global $CFG;

        $this->login_member();

        $_GET[rules::ESCAPEPARAM] = '1';
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame(self::SITEHOME, $CFG->defaulthomepage);

        // A later request without the parameter stays suspended.
        $_GET = [];
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame(self::SITEHOME, $CFG->defaulthomepage);

        $_GET[rules::ESCAPEPARAM] = '0';
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame('/course/index.php', $CFG->defaulthomepage);
    }

    /**
     * An excluded administrator keeps the site home page until the setting includes them.
     */
    public function test_excluded_admin_keeps_the_site_home_page(): void {
        global $CFG;

        $cohort = $this->getDataGenerator()->create_cohort();
        $admin = get_admin();
        cohort_add_member($cohort->id, $admin->id);
        cohort_rules::add((int) $cohort->id, null, '/course/index.php');
        $this->setAdminUser();

        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame(self::SITEHOME, $CFG->defaulthomepage);

        set_config('includeadmin', 1, 'local_redirectafterlogin');
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame('/course/index.php', $CFG->defaulthomepage);
    }

    /**
     * The escape parameter is read on the front page only.
     */
    public function test_escape_parameter_only_on_the_front_page(): void {
        global $CFG;

        $this->login_member();
        $_GET[rules::ESCAPEPARAM] = '1';
        hook_callbacks::apply_home_page('/my/index.php');
        $this->assertSame('/course/index.php', $CFG->defaulthomepage);

        $CFG->defaulthomepage = self::SITEHOME;
        hook_callbacks::apply_home_page('/index.php');
        $this->assertSame(self::SITEHOME, $CFG->defaulthomepage);
    }

    /**
     * Leave the session as a login of the current user does: the destination unread, in both places.
     *
     * @param string $loginurl Root-relative destination
     * @return string The full address
     */
    private function leave_destination(string $loginurl): string {
        global $SESSION;

        $cohort = $this->getDataGenerator()->create_cohort();
        $user = $this->getDataGenerator()->create_user();
        cohort_add_member($cohort->id, $user->id);
        cohort_rules::add((int) $cohort->id, $loginurl, null);
        $this->setUser($user);
        unset($SESSION->wantsurl);
        \core\event\user_loggedin::create([
            'userid' => $user->id,
            'objectid' => $user->id,
            'other' => ['username' => $user->username],
        ])->trigger();
        $this->assertNotEmpty($SESSION->wantsurl, 'Precondition: the login left a destination.');
        return $SESSION->wantsurl;
    }

    /**
     * The home pages a login may open instead of the destination.
     *
     * @return array
     */
    public static function home_scripts(): array {
        return ['front page' => ['/index.php'], 'dashboard' => ['/my/index.php']];
    }

    /**
     * A home page opened right after the login sends the user on once, and the session is left clean.
     *
     * @param string $script
     * @return void
     */
    #[DataProvider('home_scripts')]
    public function test_a_home_page_after_the_login_passes_the_user_on_once(string $script): void {
        global $SESSION;

        $destination = $this->leave_destination('/course/index.php');
        $target = hook_callbacks::take_landing($script);
        $this->assertNotNull($target);
        $this->assertSame($destination, $target->out(false));
        $this->assertObjectNotHasProperty('wantsurl', $SESSION, 'Nothing is left for a later self-enrolment.');

        $this->assertNull(hook_callbacks::take_landing($script), 'Only the first page is diverted.');
    }

    /**
     * The password login's own redirect page changes nothing, and its arrival ends the destination.
     *
     * The page /login/index.php?testsession= reads $SESSION->wantsurl after this hook has run. The visit
     * to the Dashboard afterwards is the one that must not be diverted.
     *
     * @return void
     */
    public function test_a_password_login_is_not_disturbed(): void {
        global $SESSION;

        foreach (['/course/index.php', '/admin/search.php', '/user/edit.php'] as $loginurl) {
            $destination = $this->leave_destination($loginurl);
            $this->assertNull(hook_callbacks::take_landing('/login/index.php'), $loginurl);
            $this->assertSame($destination, $SESSION->wantsurl, 'The login page still finds it.');
            unset($SESSION->wantsurl);

            $this->assertNull(hook_callbacks::take_landing($loginurl), $loginurl);
            $this->assertNull(hook_callbacks::take_landing('/my/index.php'), "{$loginurl}: a later visit is not diverted");
        }
    }

    /**
     * Pages core shows on the way keep the destination; another page the user opened ends it.
     *
     * @return void
     */
    public function test_only_login_steps_keep_the_destination(): void {
        $steps = ['/admin/tool/mfa/auth.php', '/admin/tool/policy/index.php', '/user/edit.php', '/auth/oauth2/login.php'];
        foreach ($steps as $step) {
            $destination = $this->leave_destination('/course/index.php');
            $this->assertNull(hook_callbacks::take_landing($step), $step);
            $this->assertSame($destination, hook_callbacks::take_landing('/my/index.php')?->out(false), "after {$step}");
        }

        $this->leave_destination('/course/index.php');
        $this->assertNull(hook_callbacks::take_landing('/course/view.php'));
        $this->assertNull(hook_callbacks::take_landing('/my/index.php'), 'The user has moved on.');
    }

    /**
     * No redirect from a home page address with parameters, to the page being shown, or to the home page.
     *
     * @return void
     */
    public function test_no_redirect_where_there_is_nothing_to_pass_on(): void {
        $this->leave_destination('/course/index.php');
        $_GET = ['nohomeredirect' => '1'];
        $this->assertNull(hook_callbacks::take_landing('/index.php'), 'an address with a parameter');
        $_GET = [];

        $method = $_SERVER['REQUEST_METHOD'] ?? null;
        $this->leave_destination('/course/index.php');
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertNull(hook_callbacks::take_landing('/index.php'), 'a posted form');
        $_SERVER['REQUEST_METHOD'] = $method;

        $this->leave_destination('/my/');
        $this->assertNull(hook_callbacks::take_landing('/my/index.php'), 'already on the Dashboard');

        $this->leave_destination('/');
        $this->assertNull(hook_callbacks::take_landing('/my/index.php'), '"/" is the home page, already resolved');

        $this->leave_destination('/course/index.php');
        set_config('enableplugin', 0, 'local_redirectafterlogin');
        $this->assertNull(hook_callbacks::take_landing('/my/index.php'), 'the plugin is off');

        // Control: the same call with nothing in the way.
        set_config('enableplugin', 1, 'local_redirectafterlogin');
        $this->leave_destination('/course/index.php');
        $this->assertNotNull(hook_callbacks::take_landing('/my/index.php'));
    }
}
