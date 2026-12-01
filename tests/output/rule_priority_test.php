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
 * Tests for the rules table renderable.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\output;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The template escapes the stored URLs once, and trusts only the already formatted cohort name.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(rule_priority::class)]
final class rule_priority_test extends \advanced_testcase {
    /**
     * Render the table for one rule.
     *
     * @param string $loginurl
     * @param string $cohortname The raw name, formatted here as the rules page does.
     * @return string
     */
    private function render(string $loginurl, string $cohortname): string {
        global $PAGE;
        $PAGE->set_url('/local/redirectafterlogin/mapping.php');
        $rule = (object) ['id' => 4, 'cohortid' => 9, 'loginurl' => $loginurl, 'homeurl' => '/my/'];
        $renderable = new rule_priority(
            [$rule],
            [9 => format_string($cohortname)],
            new \moodle_url('/local/redirectafterlogin/mapping.php')
        );
        return $PAGE->get_renderer('core')->render($renderable);
    }

    /**
     * A URL carrying markup is escaped; a plain one is shown as it is.
     *
     * @return void
     */
    public function test_url_markup_is_escaped(): void {
        $this->resetAfterTest();

        $html = $this->render('/x"><script>alert(1)</script>', 'Staff');
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert', $html);

        $html = $this->render('/course/index.php', 'Staff');
        $this->assertStringContainsString('/course/index.php', $html);
    }

    /**
     * The cohort name is escaped once by format_string and not again by the template.
     *
     * @return void
     */
    public function test_cohort_name_is_escaped_once(): void {
        $this->resetAfterTest();

        // Core's format_string() strips what looks like a tag, so a bare "<" is the markup that survives.
        $html = $this->render('/x', 'R&D < Ops');

        $this->assertStringContainsString('R&amp;D &lt; Ops', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringNotContainsString('&amp;lt;', $html);
    }
}
