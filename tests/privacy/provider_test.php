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
 * Tests for the privacy provider.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\privacy;

use core_privacy\local\metadata\null_provider;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The plugin stores nothing about people and says so.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(provider::class)]
final class provider_test extends \advanced_testcase {
    /**
     * The provider is a null provider with a reason that exists, and core finds it compliant.
     *
     * @return void
     */
    public function test_the_plugin_is_a_compliant_null_provider(): void {
        $this->resetAfterTest();

        $this->assertInstanceOf(null_provider::class, new provider());
        $reason = provider::get_reason();
        $this->assertTrue(get_string_manager()->string_exists($reason, 'local_redirectafterlogin'));
        $this->assertNotSame('', get_string($reason, 'local_redirectafterlogin'));
        $this->assertTrue((new \core_privacy\manager())->component_is_compliant('local_redirectafterlogin'));
    }
}
