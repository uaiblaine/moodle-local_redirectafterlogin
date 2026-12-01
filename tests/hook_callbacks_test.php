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
}
