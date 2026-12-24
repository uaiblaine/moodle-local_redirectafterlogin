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
 * Tests for the linked course sections form.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\form;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * What the form shows for a stored section, and what it hands to the save.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(section_redirect_form::class)]
final class section_redirect_form_test extends \advanced_testcase {
    /**
     * A form over three linked courses whose sections have ids unlike their numbers.
     *
     * Course 10 has a stored choice, course 20 none, and course 30 one that is not offered any more.
     *
     * @return section_redirect_form
     */
    private function form(): section_redirect_form {
        $linked = [];
        foreach ([10 => 102, 20 => null, 30 => 999] as $id => $sectionid) {
            $linked[] = (object) [
                'id' => $id,
                'name' => 'Course ' . $id,
                'sections' => [$id * 10 + 1 => 'One', $id * 10 + 2 => 'Two'],
                'numbers' => [$id * 10 + 1 => 1, $id * 10 + 2 => 2],
                'sectionid' => $sectionid,
            ];
        }
        return new section_redirect_form('/local/redirectafterlogin/course_settings.php', [
            'courseid' => 5,
            'linked' => $linked,
            'enabled' => 1,
            'canswitch' => true,
        ]);
    }

    /**
     * The option selected in one course's choice.
     *
     * @param string $html
     * @param int $courseid
     * @return string The option's text
     */
    private function selected(string $html, int $courseid): string {
        preg_match('~<select[^>]*name="section_' . $courseid . '".*?</select>~s', $html, $select);
        $this->assertSame(1, preg_match('~<option[^>]*\bselected\b[^>]*>([^<]*)<~', $select[0], $option));
        return trim($option[1]);
    }

    /**
     * The stored section is selected; one that is gone is said to be, and only where there was one.
     *
     * @return void
     */
    public function test_a_section_that_is_gone_is_told(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $html = $this->form()->render();
        $gone = get_string('sectionunavailable', 'local_redirectafterlogin');

        $this->assertSame('Two', $this->selected($html, 10));
        $this->assertSame('One', $this->selected($html, 20));
        $this->assertSame($gone, $this->selected($html, 30));
        $this->assertSame(1, substr_count($html, $gone));
    }

    /**
     * The save is given section ids, and the ones shown first; "Apply to all" gives each course its section of a number.
     *
     * @return void
     */
    public function test_chosen_and_shown_sections(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $post = [
            'enabled' => 1,
            'shown_enabled' => 0,
            'section_10' => 101,
            'shown_section_10' => 102,
            'section_20' => 201,
            'shown_section_20' => 0,
            'section_30' => 0,
            'shown_section_30' => 999,
        ];

        section_redirect_form::mock_submit($post);
        $form = $this->form();
        $data = $form->get_data();
        $this->assertSame([10 => 101, 20 => 201, 30 => 0], $form->chosen_sections($data));
        $this->assertSame([10 => 102, 20 => 0, 30 => 999], $form->shown_sections($data));
        $this->assertSame(0, (int) $data->shown_enabled, 'What was shown, not what is stored now.');

        section_redirect_form::mock_submit($post + ['applyallsection' => 2, 'applyall' => 'Apply']);
        $form = $this->form();
        $data = $form->get_data();
        $this->assertSame([10 => 102, 20 => 202, 30 => 302], $form->chosen_sections($data));
        $this->assertSame([], $form->shown_sections($data), 'A decision about every course, whatever it had.');
    }
}
