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
 * Section redirect of courses linked through mod_subcourse.
 *
 * @package     local_redirectafterlogin
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\local;

use local_redirectafterlogin\rules;

/**
 * Sends visitors of a course linked from a parent course through mod_subcourse to a chosen section.
 *
 * A parent course stores, per linked course, the section number to open
 * (local_redirectafterlogin_map) and a switch (local_redirectafterlogin_course). The redirect fires
 * on the linked course's main page, so writing a mapping changes what every visitor of the linked
 * course sees: {@see self::can_map()} asks for the right to edit both courses, and
 * {@see self::target()} only follows a mapping while a subcourse activity of the parent still
 * points at the linked course.
 *
 * @package     local_redirectafterlogin
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class section_redirect {
    /** @var string Per parent course switch. */
    const COURSETABLE = 'local_redirectafterlogin_course';

    /** @var string Per linked course section number. */
    const MAPTABLE = 'local_redirectafterlogin_map';

    /**
     * Whether mod_subcourse is installed, without which no course links another.
     *
     * @return bool
     */
    public static function subcourse_installed(): bool {
        return \core_component::get_component_directory('mod_subcourse') !== null
            && get_config('mod_subcourse', 'version') !== false;
    }

    /**
     * SQL condition: a subcourse activity of the parent course links the linked course and is not
     * being deleted (a course module in the recycle bin keeps its instance row until the
     * asynchronous deletion ends).
     *
     * @param string $parent SQL expression of the parent course id.
     * @param string $linked SQL expression of the linked course id.
     * @return array [SQL fragment, named parameters]
     */
    private static function live_link_sql(string $parent, string $linked): array {
        global $DB;

        $sql = "EXISTS (SELECT 1
                          FROM {subcourse} ls
                          JOIN {course_modules} lcm ON lcm.instance = ls.id
                                                   AND lcm.module = :subcoursemodule
                                                   AND lcm.deletioninprogress = 0
                         WHERE ls.course = $parent
                           AND ls.refcourse = $linked)";
        return [$sql, ['subcoursemodule' => (int) $DB->get_field('modules', 'id', ['name' => 'subcourse'])]];
    }

    /**
     * The courses a parent course links through its subcourse activities.
     *
     * @param int $courseid The parent course.
     * @return array Course records (id, fullname, category, visible) keyed by id, in course id order.
     */
    public static function linked_courses(int $courseid): array {
        global $DB;

        if (!self::subcourse_installed()) {
            return [];
        }
        [$live, $params] = self::live_link_sql(':courseid', 'c.id');
        $sql = "SELECT c.id, c.fullname, c.category, c.visible
                  FROM {course} c
                 WHERE c.id <> :siteid
                   AND $live
              ORDER BY c.id";
        return $DB->get_records_sql($sql, $params + ['courseid' => $courseid, 'siteid' => SITEID]);
    }

    /**
     * Whether the current user may edit a course and enter it as staff.
     *
     * A role outlives a suspended or ended enrolment, so an active way into the course is asked
     * besides the capability: an active enrolment, or moodle/course:view (a manager, an
     * administrator). Not can_access_course(): for a user without an active enrolment it grants
     * temporary guest access (lib/accesslib.php, try_guestaccess()) in a course open to guests,
     * which would readmit a suspended teacher.
     *
     * @param int $courseid
     * @return bool
     */
    public static function can_edit_course(int $courseid): bool {
        $context = \context_course::instance($courseid);
        if (!has_capability('moodle/course:update', $context)) {
            return false;
        }
        if (!get_course($courseid)->visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
            return false;
        }
        return is_viewing($context) || is_enrolled($context, null, '', true);
    }

    /**
     * Whether the current user may decide where the linked course's main page sends its visitors.
     *
     * The effect lands on the linked course, so editing the parent is not enough: the user must be
     * able to edit both, and to enter both.
     *
     * @param int $parentid
     * @param int $linkedid
     * @return bool
     */
    public static function can_map(int $parentid, int $linkedid): bool {
        return self::can_edit_course($parentid) && self::can_edit_course($linkedid);
    }

    /**
     * Whether the current user may turn the parent's switch on or off.
     *
     * The switch decides whether the stored mappings apply, so it changes what visitors of every
     * mapped course see: the user must be able to map each of them.
     *
     * @param int $parentid
     * @return bool
     */
    public static function can_switch(int $parentid): bool {
        global $DB;

        if (!self::can_edit_course($parentid)) {
            return false;
        }
        // Without mod_subcourse no mapping applies, and {subcourse} may not exist.
        if (!self::subcourse_installed()) {
            return true;
        }
        // Only the mappings that can apply: a row for a deleted course or an activity in the
        // recycle bin applies to nobody, and save() removes it before it asks.
        [$live, $params] = self::live_link_sql('m.courseid', 'm.subcourseid');
        $sql = "SELECT m.subcourseid
                  FROM {" . self::MAPTABLE . "} m
                  JOIN {course} c ON c.id = m.subcourseid
                 WHERE m.courseid = :parentid
                   AND $live";
        foreach ($DB->get_fieldset_sql($sql, $params + ['parentid' => $parentid]) as $linkedid) {
            if (!self::can_map($parentid, (int) $linkedid)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Where the main page of a course sends the current user, if anywhere.
     *
     * @param int $courseid The course whose course/view.php is being displayed.
     * @return \moodle_url|null The section page to open, or null to show the course page.
     */
    public static function target(int $courseid): ?\moodle_url {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/course/lib.php');

        if ($courseid == SITEID || !self::subcourse_installed() || rules::is_excluded((int) $USER->id)) {
            return null;
        }
        // People who edit the course must still reach its main page, or they could not turn
        // editing on for it.
        if (has_capability('moodle/course:update', \context_course::instance($courseid))) {
            return null;
        }

        // The lowest mapping id wins when several parents map the same course.
        [$live, $params] = self::live_link_sql('m.courseid', 'm.subcourseid');
        $sql = "SELECT m.id, m.sectionnum
                  FROM {" . self::MAPTABLE . "} m
                  JOIN {" . self::COURSETABLE . "} p ON p.courseid = m.courseid AND p.enabled = 1
                 WHERE m.subcourseid = :courseid
                   AND $live
              ORDER BY m.id ASC";
        $mappings = $DB->get_records_sql($sql, $params + ['courseid' => $courseid], 0, 1);
        if (!$mappings) {
            return null;
        }
        $mapping = reset($mappings);

        // The section page sends a format without sections back to course/view.php, which would
        // redirect again; a section the user cannot open would leave them no way into the course.
        $modinfo = get_fast_modinfo($courseid);
        if (!course_format_uses_sections($modinfo->get_course()->format)) {
            return null;
        }
        $section = $modinfo->get_section_info((int) $mapping->sectionnum);
        if (!$section || !$section->uservisible) {
            return null;
        }
        return new \moodle_url('/course/section.php', ['id' => $section->id]);
    }

    /**
     * The sections a mapping may name in a linked course: every numbered section but section 0
     * that the current user can see, hidden ones included only for viewhiddensections holders.
     *
     * @param int $linkedid
     * @return array Section names keyed by section number.
     */
    public static function section_options(int $linkedid): array {
        $modinfo = get_fast_modinfo($linkedid);
        $course = $modinfo->get_course();
        $viewhidden = has_capability('moodle/course:viewhiddensections', \context_course::instance($linkedid));
        $options = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if ($section->section > 0 && !$section->component && ($section->uservisible || $viewhidden)) {
                $options[$section->section] = get_string('sectionoption', 'local_redirectafterlogin', [
                    'name' => get_section_name($course, $section),
                    'number' => $section->section,
                ]);
            }
        }
        return $options;
    }

    /**
     * Store a parent course's switch and the sections it maps.
     *
     * The switch changes only when the user may map every course the parent has a mapping for
     * ({@see self::can_switch()}); a section number for a course the parent does not link, that
     * the user may not map, or that the linked course does not offer the user is ignored, whatever
     * the form showed. The change is written to the config log as "sectionredirect_<parent id>".
     *
     * @param int $parentid
     * @param bool $enabled
     * @param array $sections Section numbers keyed by linked course id.
     * @return void
     * @throws \required_capability_exception When the user may not edit or enter the parent.
     */
    public static function save(int $parentid, bool $enabled, array $sections): void {
        global $DB;

        if (!self::can_edit_course($parentid)) {
            throw new \required_capability_exception(
                \context_course::instance($parentid),
                'moodle/course:update',
                'nopermissions',
                ''
            );
        }
        // A mapping no live activity backs any more is removed first: it applies to nobody, and
        // left in place it would keep can_switch() refusing.
        self::forget_unlinked($parentid);
        $before = self::describe($parentid);

        $linked = self::linked_courses($parentid);
        foreach ($sections as $linkedid => $sectionnum) {
            $linkedid = (int) $linkedid;
            $sectionnum = (int) $sectionnum;
            if (
                !isset($linked[$linkedid])
                || !self::can_map($parentid, $linkedid)
                || !array_key_exists($sectionnum, self::section_options($linkedid))
            ) {
                continue;
            }
            $mapping = $DB->get_record(self::MAPTABLE, ['courseid' => $parentid, 'subcourseid' => $linkedid]);
            if ($mapping) {
                $DB->set_field(self::MAPTABLE, 'sectionnum', $sectionnum, ['id' => $mapping->id]);
            } else {
                $DB->insert_record(self::MAPTABLE, (object) [
                    'courseid' => $parentid,
                    'subcourseid' => $linkedid,
                    'sectionnum' => $sectionnum,
                ]);
            }
        }

        // Asked after the mappings are written, so a switch turned on in the same save covers
        // the courses it maps too.
        if (self::can_switch($parentid)) {
            $switch = $DB->get_record(self::COURSETABLE, ['courseid' => $parentid]);
            if ($switch) {
                $DB->set_field(self::COURSETABLE, 'enabled', (int) $enabled, ['id' => $switch->id]);
            } else {
                $DB->insert_record(self::COURSETABLE, (object) ['courseid' => $parentid, 'enabled' => (int) $enabled]);
            }
        }

        $after = self::describe($parentid);
        if ($after !== $before) {
            add_to_config_log('sectionredirect_' . $parentid, $before, $after, 'local_redirectafterlogin');
        }
    }

    /**
     * The stored settings of a parent course, as one line for the config log.
     *
     * @param int $parentid
     * @return string "enabled=<0|1>; <linked id>:<section>, ..."
     */
    private static function describe(int $parentid): string {
        global $DB;

        $enabled = (int) $DB->get_field(self::COURSETABLE, 'enabled', ['courseid' => $parentid]);
        $mappings = [];
        foreach ($DB->get_records(self::MAPTABLE, ['courseid' => $parentid], 'subcourseid') as $mapping) {
            $mappings[] = $mapping->subcourseid . ':' . $mapping->sectionnum;
        }
        return 'enabled=' . $enabled . '; ' . implode(', ', $mappings);
    }

    /**
     * Remove the mappings of a parent course that no live subcourse activity backs any more.
     *
     * Without this, a mapping left by a deleted activity would apply again the day somebody adds
     * a new activity linking the same course, under a switch its author may not control.
     *
     * @param int $parentid
     * @return void
     */
    public static function forget_unlinked(int $parentid): void {
        global $DB;

        if (!self::subcourse_installed()) {
            return;
        }
        [$live, $params] = self::live_link_sql('m.courseid', 'm.subcourseid');
        $stale = $DB->get_fieldset_sql(
            "SELECT m.id FROM {" . self::MAPTABLE . "} m WHERE m.courseid = :parentid AND NOT $live",
            $params + ['parentid' => $parentid]
        );
        if ($stale) {
            $DB->delete_records_list(self::MAPTABLE, 'id', $stale);
        }
    }

    /**
     * Remove every setting that names a course, as parent or as linked course.
     *
     * @param int $courseid
     * @return void
     */
    public static function forget_course(int $courseid): void {
        global $DB;

        $DB->delete_records(self::COURSETABLE, ['courseid' => $courseid]);
        $DB->delete_records_select(
            self::MAPTABLE,
            'courseid = :parentid OR subcourseid = :linkedid',
            ['parentid' => $courseid, 'linkedid' => $courseid]
        );
    }
}
