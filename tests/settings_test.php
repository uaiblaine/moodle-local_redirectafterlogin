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

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Who sees which setting on the plugin's settings page.
 *
 * @package    local_redirectafterlogin
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class settings_test extends \advanced_testcase {
    /**
     * The settings on the plugin's page, as the admin tree builds it for the current user.
     *
     * @return array Setting names.
     */
    private function setting_names(): array {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $page = admin_get_root(true, true)->locate('local_redirectafterlogin');
        $this->assertNotNull($page, 'The settings page is not in the tree for this user.');
        // The page keys each setting by plugin and name run together.
        return array_map(
            fn($setting) => $setting->name,
            array_values((array) $page->settings)
        );
    }

    /**
     * "Redirect administrators" is on the page of an administrator, not of a manager, who may
     * edit the rest of the page.
     *
     * @return void
     */
    public function test_includeadmin_is_for_administrators_only(): void {
        $this->resetAfterTest();

        $this->setAdminUser();
        $this->assertContains('includeadmin', $this->setting_names());

        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id, \context_system::instance()->id);
        $this->setUser($manager);
        $names = $this->setting_names();
        $this->assertNotContains('includeadmin', $names);
        $this->assertContains('includemanager', $names);
    }

    /**
     * A new site has no site-wide page after login: a default would take everybody off their home page.
     *
     * @return void
     */
    public function test_there_is_no_default_page_after_login(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->assertContains('redirecturl', $this->setting_names());
        $setting = admin_get_root()->locate('local_redirectafterlogin')->settings->local_redirectafterloginredirecturl;
        $this->assertSame('', $setting->get_defaultsetting());
    }
}
