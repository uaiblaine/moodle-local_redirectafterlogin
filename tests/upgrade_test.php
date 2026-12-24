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
 * Tests for the upgrade steps of the fork.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin;

use PHPUnit\Framework\Attributes\CoversFunction;

/**
 * What an upgrade from the release before the section ids does to stored settings.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversFunction('xmldb_local_redirectafterlogin_upgrade')]
final class upgrade_test extends \advanced_testcase {
    /**
     * Run the upgrade as a site on version 2026120103 does.
     *
     * @return void
     */
    private function upgrade(): void {
        global $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/local/redirectafterlogin/db/upgrade.php');

        set_config('version', 2026120103, 'local_redirectafterlogin');
        xmldb_local_redirectafterlogin_upgrade(2026120103);
    }

    /**
     * Each mapping is given the section of its own linked course that has its number, and none when there is none.
     *
     * @return void
     */
    public function test_mappings_are_given_the_section_of_their_number(): void {
        global $DB;
        $this->resetAfterTest();
        $first = $this->getDataGenerator()->create_course(['numsections' => 3]);
        $second = $this->getDataGenerator()->create_course(['numsections' => 3]);
        $ids = [];
        foreach ([[$first, 2], [$second, 3], [$second, 77]] as $index => [$course, $number]) {
            $ids[] = $DB->insert_record('local_redirectafterlogin_map', (object) [
                'courseid' => 1000 + $index, 'subcourseid' => $course->id, 'sectionnum' => $number,
            ]);
        }

        $this->upgrade();

        $section = fn(\stdClass $course, int $number): int =>
            (int) $DB->get_field('course_sections', 'id', ['course' => $course->id, 'section' => $number], MUST_EXIST);
        $stored = fn(int $id): int => (int) $DB->get_field('local_redirectafterlogin_map', 'sectionid', ['id' => $id]);
        $this->assertSame($section($first, 2), $stored($ids[0]));
        $this->assertSame($section($second, 3), $stored($ids[1]));
        $this->assertSame(0, $stored($ids[2]));
    }

    /**
     * The old default of the site-wide page after login is emptied; a page somebody typed is kept.
     *
     * @return void
     */
    public function test_the_inert_default_login_page_is_emptied(): void {
        $this->resetAfterTest();
        foreach (['/my/' => '', '/my/courses.php' => '/my/courses.php', '' => ''] as $before => $after) {
            set_config('redirecturl', $before, 'local_redirectafterlogin');
            $this->upgrade();
            $this->assertSame($after, get_config('local_redirectafterlogin', 'redirecturl'), "'{$before}'");
        }
    }
}
