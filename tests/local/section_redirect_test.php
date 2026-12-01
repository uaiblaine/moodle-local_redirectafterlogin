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
 * Tests for the section redirect of courses linked through mod_subcourse.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\local;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Where a linked course's main page sends a visitor, and who may write the mapping.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(section_redirect::class)]
final class section_redirect_test extends \advanced_testcase {
    /**
     * Skip every test when mod_subcourse is not installed.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        if (!section_redirect::subcourse_installed()) {
            $this->markTestSkipped('mod_subcourse is not installed.');
        }
    }

    /**
     * Create a parent course linking a second course, with the mapping to section 2 enabled.
     *
     * @param string $linkedformat Format of the linked course.
     * @return array The parent, the linked course and the subcourse instance.
     */
    private function linked_pair(string $linkedformat = 'topics'): array {
        global $DB;
        $generator = $this->getDataGenerator();
        $parent = $generator->create_course(['format' => 'topics', 'numsections' => 4]);
        $linked = $generator->create_course(['format' => $linkedformat, 'numsections' => 4, 'activitytype' => 'forum']);
        $instance = $generator->create_module('subcourse', ['course' => $parent->id, 'refcourse' => $linked->id]);
        $DB->insert_record(section_redirect::COURSETABLE, (object) ['courseid' => $parent->id, 'enabled' => 1]);
        $DB->insert_record(section_redirect::MAPTABLE, (object) [
            'courseid' => $parent->id, 'subcourseid' => $linked->id, 'sectionnum' => 2,
        ]);
        return [$parent, $linked, $instance];
    }

    /**
     * The section page expected for a section of a course.
     *
     * @param \stdClass $course
     * @param int $number
     * @return string
     */
    private function section_url(\stdClass $course, int $number): string {
        $section = get_fast_modinfo($course)->get_section_info($number);
        return (new \moodle_url('/course/section.php', ['id' => $section->id]))->out(false);
    }

    /**
     * An enrolled student is sent to the mapped section.
     *
     * @return void
     */
    public function test_target_for_a_student(): void {
        $this->resetAfterTest();
        [, $linked] = $this->linked_pair();
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $this->setUser($student);

        $target = section_redirect::target((int) $linked->id);
        $this->assertNotNull($target);
        $this->assertSame($this->section_url($linked, 2), $target->out(false));
    }

    /**
     * The switch of the parent course turns the redirect off.
     *
     * @return void
     */
    public function test_disabled_switch_gives_no_target(): void {
        global $DB;
        $this->resetAfterTest();
        [$parent, $linked] = $this->linked_pair();
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $this->setUser($student);
        $this->assertNotNull(section_redirect::target((int) $linked->id));

        $DB->set_field(section_redirect::COURSETABLE, 'enabled', 0, ['courseid' => $parent->id]);
        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * The mapping stops applying once the parent no longer has a subcourse activity for the course.
     *
     * @return void
     */
    public function test_deleted_subcourse_gives_no_target(): void {
        $this->resetAfterTest();
        [, $linked, $instance] = $this->linked_pair();
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $this->setUser($student);
        $this->assertNotNull(section_redirect::target((int) $linked->id));

        \core_courseformat\formatactions::cm($instance->course)->delete((int) $instance->cmid);
        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * Someone who edits the linked course keeps its main page.
     *
     * @return void
     */
    public function test_editing_teacher_gives_no_target(): void {
        $this->resetAfterTest();
        [, $linked] = $this->linked_pair();
        $teacher = $this->getDataGenerator()->create_and_enrol($linked, 'editingteacher');
        $this->setUser($teacher);

        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * A section the student cannot open gives no target.
     *
     * @return void
     */
    public function test_hidden_section_gives_no_target(): void {
        global $DB;
        $this->resetAfterTest();
        [, $linked] = $this->linked_pair();
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $this->setUser($student);
        $this->assertNotNull(section_redirect::target((int) $linked->id));

        $DB->set_field('course_sections', 'visible', 0, ['course' => $linked->id, 'section' => 2]);
        rebuild_course_cache((int) $linked->id, true);
        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * A format without sections cannot take a section page, which would redirect back.
     *
     * @return void
     */
    public function test_format_without_sections_gives_no_target(): void {
        $this->resetAfterTest();
        [, $linked] = $this->linked_pair('singleactivity');
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $this->setUser($student);

        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * The site course never redirects.
     *
     * @return void
     */
    public function test_site_course_gives_no_target(): void {
        $this->resetAfterTest();
        [, $linked] = $this->linked_pair();
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $this->setUser($student);

        $this->assertNull(section_redirect::target(SITEID));
        $this->assertNotNull(section_redirect::target((int) $linked->id));
    }

    /**
     * Roles that may not edit the linked course.
     *
     * @return array
     */
    public static function roles_without_the_right(): array {
        return [
            'student' => ['student'],
            'non-editing teacher' => ['teacher'],
        ];
    }

    /**
     * Editing the parent is not enough to write a mapping that changes the linked course.
     *
     * @param string $linkedrole The role the parent's editor holds in the linked course.
     * @return void
     */
    #[DataProvider('roles_without_the_right')]
    public function test_save_refuses_without_the_right_on_the_linked_course(string $linkedrole): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $parent = $generator->create_course();
        $linked = $generator->create_course(['numsections' => 4]);
        $generator->create_module('subcourse', ['course' => $parent->id, 'refcourse' => $linked->id]);
        $user = $generator->create_and_enrol($parent, 'editingteacher');
        $generator->enrol_user($user->id, $linked->id, $linkedrole);
        $this->setUser($user);

        section_redirect::save((int) $parent->id, true, [$linked->id => 2]);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));

        // Control: with the right on the linked course as well the mapping is written.
        $generator->enrol_user($user->id, $linked->id, 'editingteacher');
        section_redirect::save((int) $parent->id, true, [$linked->id => 2]);
        $key = ['courseid' => $parent->id, 'subcourseid' => $linked->id];
        $this->assertSame(2, (int) $DB->get_field(section_redirect::MAPTABLE, 'sectionnum', $key));
    }

    /**
     * An editing teacher whose enrolment in the linked course is suspended keeps the role, and
     * still may not change where that course opens.
     *
     * @return void
     */
    public function test_save_refuses_a_suspended_teacher_of_the_linked_course(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $parent = $generator->create_course();
        $linked = $generator->create_course(['numsections' => 4]);
        $generator->create_module('subcourse', ['course' => $parent->id, 'refcourse' => $linked->id]);
        $user = $generator->create_and_enrol($parent, 'editingteacher');
        $generator->enrol_user($user->id, $linked->id, 'editingteacher', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->setUser($user);

        // The suspended enrolment leaves the capability in place: the convenient fact.
        $this->assertTrue(has_capability('moodle/course:update', \context_course::instance($linked->id)));
        section_redirect::save((int) $parent->id, true, [$linked->id => 2]);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));

        // Control: once the enrolment is active again the mapping is written.
        $instance = $DB->get_record('enrol', ['courseid' => $linked->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        enrol_get_plugin('manual')->update_user_enrol($instance, $user->id, ENROL_USER_ACTIVE);
        section_redirect::save((int) $parent->id, true, [$linked->id => 2]);
        $this->assertSame(1, $DB->count_records(section_redirect::MAPTABLE));
    }

    /**
     * A section number the linked course lacks, or a course the parent does not link, is ignored.
     *
     * @return void
     */
    public function test_save_ignores_unknown_sections_and_courses(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $parent = $generator->create_course();
        $linked = $generator->create_course(['numsections' => 4]);
        $unlinked = $generator->create_course(['numsections' => 4]);
        $generator->create_module('subcourse', ['course' => $parent->id, 'refcourse' => $linked->id]);
        $user = $generator->create_user();
        foreach ([$parent, $linked, $unlinked] as $course) {
            $generator->enrol_user($user->id, $course->id, 'editingteacher');
        }
        $this->setUser($user);

        section_redirect::save((int) $parent->id, true, [$linked->id => 99, $unlinked->id => 2]);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));

        section_redirect::save((int) $parent->id, true, [$linked->id => 3]);
        $this->assertSame(1, $DB->count_records(section_redirect::MAPTABLE));
        $this->assertSame(3, (int) $DB->get_field(section_redirect::MAPTABLE, 'sectionnum', ['subcourseid' => $linked->id]));
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE, ['subcourseid' => $unlinked->id]));
    }
}
