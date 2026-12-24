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
            'sectionid' => $linkedformat === 'topics' ? $this->section_id($linked, 2) : 0,
        ]);
        return [$parent, $linked, $instance];
    }

    /**
     * The id of the section that has a number in a course now.
     *
     * @param \stdClass $course
     * @param int $number
     * @return int
     */
    private function section_id(\stdClass $course, int $number): int {
        return (int) get_fast_modinfo($course->id)->get_section_info($number)->id;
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
     * A format without sections cannot take a section page, which would redirect back, although the course keeps the
     * sections it had before its format changed.
     *
     * @return void
     */
    public function test_format_without_sections_gives_no_target(): void {
        $this->resetAfterTest();
        [, $linked] = $this->linked_pair();
        $sectionid = $this->section_id($linked, 2);
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $this->setUser($student);
        $this->assertNotNull(section_redirect::target((int) $linked->id), 'control: the format with sections');

        $this->setAdminUser();
        update_course((object) ['id' => $linked->id, 'format' => 'singleactivity', 'activitytype' => 'forum']);
        $this->setUser($student);

        $section = get_fast_modinfo($linked->id)->get_section_info_by_id($sectionid);
        $this->assertTrue($section->uservisible, 'precondition: the section is still there');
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

        section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 2)]);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));

        // Control: with the right on the linked course as well the mapping is written.
        $generator->enrol_user($user->id, $linked->id, 'editingteacher');
        section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 2)]);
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
        section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 2)]);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));

        // Control: once the enrolment is active again the mapping is written.
        $instance = $DB->get_record('enrol', ['courseid' => $linked->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        enrol_get_plugin('manual')->update_user_enrol($instance, $user->id, ENROL_USER_ACTIVE);
        section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 2)]);
        $this->assertSame(1, $DB->count_records(section_redirect::MAPTABLE));
    }

    /**
     * A section of another course, or a course the parent does not link, is ignored.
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

        $foreign = $this->section_id($unlinked, 2);
        section_redirect::save((int) $parent->id, true, [$linked->id => $foreign, $unlinked->id => $foreign]);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));

        section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 3)]);
        $this->assertSame(1, $DB->count_records(section_redirect::MAPTABLE));
        $this->assertSame(3, (int) $DB->get_field(section_redirect::MAPTABLE, 'sectionnum', ['subcourseid' => $linked->id]));
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE, ['subcourseid' => $unlinked->id]));
    }

    /**
     * A teacher of the parent only may not turn on a mapping written for a course they cannot
     * edit; a teacher of both may.
     *
     * @return void
     */
    public function test_switch_needs_the_right_on_every_mapped_course(): void {
        global $DB;
        $this->resetAfterTest();
        [$parent, $linked] = $this->linked_pair();
        $DB->set_field(section_redirect::COURSETABLE, 'enabled', 0, ['courseid' => $parent->id]);
        $generator = $this->getDataGenerator();
        $teacher = $generator->create_and_enrol($parent, 'editingteacher');
        $this->setUser($teacher);

        $this->assertFalse(section_redirect::can_switch((int) $parent->id));
        section_redirect::save((int) $parent->id, true, []);
        $this->assertSame(0, (int) $DB->get_field(section_redirect::COURSETABLE, 'enabled', ['courseid' => $parent->id]));

        // Control: with the right on the linked course the switch follows the post.
        $generator->enrol_user($teacher->id, $linked->id, 'editingteacher');
        $this->assertTrue(section_redirect::can_switch((int) $parent->id));
        section_redirect::save((int) $parent->id, true, []);
        $this->assertSame(1, (int) $DB->get_field(section_redirect::COURSETABLE, 'enabled', ['courseid' => $parent->id]));
    }

    /**
     * save() refuses a user who may not edit the parent, whoever called it.
     *
     * @return void
     */
    public function test_save_refuses_without_the_right_on_the_parent(): void {
        global $DB;
        $this->resetAfterTest();
        [$parent, $linked] = $this->linked_pair();
        $DB->delete_records(section_redirect::COURSETABLE);
        $student = $this->getDataGenerator()->create_and_enrol($parent, 'student');
        $this->setUser($student);

        try {
            section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 3)]);
            $this->fail('A student saved the settings of the parent course.');
        } catch (\required_capability_exception $e) {
            $this->assertSame(0, $DB->count_records(section_redirect::COURSETABLE));
            $this->assertSame(2, (int) $DB->get_field(section_redirect::MAPTABLE, 'sectionnum', ['subcourseid' => $linked->id]));
        }
    }

    /**
     * Deleting the subcourse activity deletes the mapping it backed, so a new activity linking
     * the same course does not revive it; a second activity linking it keeps the mapping.
     *
     * @return void
     */
    public function test_deleted_activity_removes_its_mapping(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$parent, $linked, $instance] = $this->linked_pair();
        $second = $this->getDataGenerator()->create_module('subcourse', ['course' => $parent->id, 'refcourse' => $linked->id]);

        \core_courseformat\formatactions::cm($parent->id)->delete($instance->cmid);
        $this->assertSame(1, $DB->count_records(section_redirect::MAPTABLE));

        \core_courseformat\formatactions::cm($parent->id)->delete($second->cmid);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));
    }

    /**
     * An activity in the recycle bin (deletion in progress) links nothing.
     *
     * @return void
     */
    public function test_activity_being_deleted_gives_no_target(): void {
        global $DB;
        $this->resetAfterTest();
        [, $linked, $instance] = $this->linked_pair();
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $this->setUser($student);
        $this->assertNotNull(section_redirect::target((int) $linked->id));

        $DB->set_field('course_modules', 'deletioninprogress', 1, ['id' => $instance->cmid]);
        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * Hidden sections are offered only to people who may see hidden sections.
     *
     * @return void
     */
    public function test_section_options_hide_hidden_sections(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['numsections' => 3]);
        $DB->set_field('course_sections', 'visible', 0, ['course' => $course->id, 'section' => 2]);
        rebuild_course_cache($course->id, true);
        $user = $generator->create_and_enrol($course, 'editingteacher');
        $this->setUser($user);
        $first = $this->section_id($course, 1);
        $second = $this->section_id($course, 2);
        $this->assertArrayHasKey($second, section_redirect::section_options((int) $course->id));

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('moodle/course:viewhiddensections', CAP_PROHIBIT, $roleid, \context_course::instance($course->id));
        get_fast_modinfo($course->id, 0, true);
        $options = section_redirect::section_options((int) $course->id);
        $this->assertArrayNotHasKey($second, $options);
        $this->assertArrayHasKey($first, $options);
    }

    /**
     * save() writes the change to the config log.
     *
     * @return void
     */
    public function test_save_is_logged(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$parent, $linked] = $this->linked_pair();

        section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 3)]);
        $log = $DB->get_record('config_log', ['name' => 'sectionredirect_' . $parent->id, 'plugin' => 'local_redirectafterlogin']);
        [$two, $three] = [$this->section_id($linked, 2), $this->section_id($linked, 3)];
        $this->assertSame("enabled=1; {$linked->id}:2 (id {$two})", $log->oldvalue);
        $this->assertSame("enabled=1; {$linked->id}:3 (id {$three})", $log->value);
    }

    /**
     * Pointing the activity at another course removes the mapping it backed, and a stale mapping
     * no longer locks a teacher of the parent out of the switch.
     *
     * @return void
     */
    public function test_repointed_activity_removes_its_mapping(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$parent, $linked, $instance] = $this->linked_pair();
        $other = $this->getDataGenerator()->create_course();

        // What the activity's settings form does: subcourse_update_instance() writes refcourse,
        // then core triggers course_module_updated.
        $DB->set_field('subcourse', 'refcourse', $other->id, ['id' => $instance->id]);
        $cm = get_coursemodule_from_instance('subcourse', $instance->id, $parent->id, false, MUST_EXIST);
        \core\event\course_module_updated::create_from_cm($cm)->trigger();
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));

        // A stale row written directly, as before the plugin removed them, does not block a
        // teacher of the parent only: save() removes it before asking can_switch().
        $DB->insert_record(section_redirect::MAPTABLE, (object) [
            'courseid' => $parent->id, 'subcourseid' => $linked->id, 'sectionnum' => 2,
        ]);
        $teacher = $this->getDataGenerator()->create_and_enrol($parent, 'editingteacher');
        $this->setUser($teacher);
        section_redirect::save((int) $parent->id, false, []);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));
        $this->assertSame(0, (int) $DB->get_field(section_redirect::COURSETABLE, 'enabled', ['courseid' => $parent->id]));
    }

    /**
     * A suspended teacher of a linked course open to guests is not readmitted by guest access.
     *
     * can_access_course() would grant temporary guest access there and answer true.
     *
     * @return void
     */
    public function test_guest_access_does_not_readmit_a_suspended_teacher(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $parent = $generator->create_course();
        $linked = $generator->create_course(['numsections' => 4]);
        $generator->create_module('subcourse', ['course' => $parent->id, 'refcourse' => $linked->id]);
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $linked->id, 'enrol' => 'guest']);
        $DB->set_field('enrol', 'password', '', ['courseid' => $linked->id, 'enrol' => 'guest']);
        $user = $generator->create_and_enrol($parent, 'editingteacher');
        $generator->enrol_user($user->id, $linked->id, 'editingteacher', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->setUser($user);

        // The convenient facts: the capability, and core's access check through guest access.
        $this->assertTrue(has_capability('moodle/course:update', \context_course::instance($linked->id)));
        $this->assertTrue(can_access_course(get_course($linked->id), null, '', true));

        $this->assertFalse(section_redirect::can_edit_course((int) $linked->id));
        section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 2)]);
        $this->assertSame(0, $DB->count_records(section_redirect::MAPTABLE));

        // Control: an active enrolment again, and the mapping is written.
        $instance = $DB->get_record('enrol', ['courseid' => $linked->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        enrol_get_plugin('manual')->update_user_enrol($instance, $user->id, ENROL_USER_ACTIVE);
        $this->assertTrue(section_redirect::can_edit_course((int) $linked->id));
        section_redirect::save((int) $parent->id, true, [$linked->id => $this->section_id($linked, 2)]);
        $this->assertSame(1, $DB->count_records(section_redirect::MAPTABLE));
    }

    /**
     * can_switch() asks only about mappings that can apply: neither an activity in the recycle bin
     * nor a row naming a deleted course blocks the switch or breaks the page.
     *
     * @return void
     */
    public function test_switch_ignores_mappings_that_cannot_apply(): void {
        global $DB;
        $this->resetAfterTest();
        [$parent, , $instance] = $this->linked_pair();
        $teacher = $this->getDataGenerator()->create_and_enrol($parent, 'editingteacher');
        $this->setUser($teacher);
        $this->assertFalse(section_redirect::can_switch((int) $parent->id));

        // The activity goes to the recycle bin: its mapping no longer counts.
        $DB->set_field('course_modules', 'deletioninprogress', 1, ['id' => $instance->cmid]);
        $this->assertTrue(section_redirect::can_switch((int) $parent->id));

        // A course removed from {course} without its deletion path (the observer never ran) while
        // a live activity still links it: its row neither counts nor throws.
        $DB->set_field('course_modules', 'deletioninprogress', 0, ['id' => $instance->cmid]);
        $this->assertFalse(section_redirect::can_switch((int) $parent->id));
        $linkedid = $DB->get_field(section_redirect::MAPTABLE, 'subcourseid', ['courseid' => $parent->id]);
        $DB->delete_records('course', ['id' => $linkedid]);
        \core\context_helper::reset_caches();
        $this->assertTrue(section_redirect::can_switch((int) $parent->id));
    }

    /**
     * The linked course opens at the section chosen, wherever it is moved; once deleted, at its main page.
     *
     * @return void
     */
    public function test_target_follows_the_chosen_section(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        [, $linked] = $this->linked_pair();
        $student = $this->getDataGenerator()->create_and_enrol($linked, 'student');
        $chosen = $this->section_id($linked, 2);
        $expected = (new \moodle_url('/course/section.php', ['id' => $chosen]))->out(false);

        $this->setAdminUser();
        $section = get_fast_modinfo($linked->id)->get_section_info(2);
        \core_courseformat\formatactions::section($linked)->move_at($section, 4);
        $this->assertSame($chosen, $this->section_id($linked, 4), 'Precondition: the section has another number.');
        $this->setUser($student);
        $this->assertSame($expected, section_redirect::target((int) $linked->id)?->out(false));

        $this->setAdminUser();
        course_delete_section($linked->id, 4, true);
        $this->assertNotEmpty($this->section_id($linked, 2), 'Another section has the old number.');
        $this->setUser($student);
        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * A stored section id of another course opens nothing.
     *
     * @return void
     */
    public function test_a_section_of_another_course_gives_no_target(): void {
        global $DB;
        $this->resetAfterTest();
        [$parent, $linked] = $this->linked_pair();
        $this->setUser($this->getDataGenerator()->create_and_enrol($linked, 'student'));
        $this->assertNotNull(section_redirect::target((int) $linked->id));

        $DB->set_field(section_redirect::MAPTABLE, 'sectionid', $this->section_id($parent, 1), ['subcourseid' => $linked->id]);
        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * Between the deployment of the code and its upgrade, a visitor sees the course page.
     *
     * @return void
     */
    public function test_no_target_before_the_upgrade(): void {
        $this->resetAfterTest();
        [, $linked] = $this->linked_pair();
        $this->setUser($this->getDataGenerator()->create_and_enrol($linked, 'student'));
        $this->assertNotNull(section_redirect::target((int) $linked->id));

        set_config('version', section_redirect::SECTIONIDVERSION - 1, 'local_redirectafterlogin');
        $this->assertNull(section_redirect::target((int) $linked->id));
    }

    /**
     * A page that still shows older settings changes only what its user changed, the switch included.
     *
     * @return void
     */
    public function test_save_does_not_undo_a_change_made_meanwhile(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$parent, $linked] = $this->linked_pair();
        [$parentid, $linkedid] = [(int) $parent->id, (int) $linked->id];
        [$one, $two, $three] = array_map(fn(int $number): int => $this->section_id($linked, $number), [1, 2, 3]);
        $stored = fn(): int => (int) $DB->get_field(section_redirect::MAPTABLE, 'sectionid', ['subcourseid' => $linkedid]);
        $enabled = fn(): int => (int) $DB->get_field(section_redirect::COURSETABLE, 'enabled', ['courseid' => $parentid]);

        // Somebody else chooses section 3 and turns the switch off, while a page showing 2 and "on" is open.
        $this->assertSame([], section_redirect::save($parentid, false, [$linkedid => $three], [$linkedid => $two], true));
        $this->assertSame([$three, 0], [$stored(), $enabled()], 'control: nothing in the way');

        // That page is saved with nothing changed on it.
        $this->assertSame([], section_redirect::save($parentid, true, [$linkedid => $two], [$linkedid => $two], true));
        $this->assertSame([$three, 0], [$stored(), $enabled()]);

        // And with another section chosen on it: refused and reported.
        $conflicts = section_redirect::save($parentid, true, [$linkedid => $one], [$linkedid => $two], true);
        $this->assertSame([$linkedid], $conflicts);
        $this->assertSame($three, $stored());

        // Control: a page opened after the other's change writes both.
        $this->assertSame([], section_redirect::save($parentid, true, [$linkedid => $one], [$linkedid => $three], false));
        $this->assertSame([$one, 1], [$stored(), $enabled()]);
    }
}
