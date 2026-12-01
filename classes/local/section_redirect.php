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
     * The courses a parent course links through its subcourse activities.
     *
     * @param int $courseid The parent course.
     * @return array Course records (id, fullname) keyed by id, in course id order.
     */
    public static function linked_courses(int $courseid): array {
        global $DB;

        if (!self::subcourse_installed()) {
            return [];
        }
        $sql = "SELECT DISTINCT c.id, c.fullname
                  FROM {subcourse} s
                  JOIN {course} c ON c.id = s.refcourse
                 WHERE s.course = :courseid
              ORDER BY c.id";
        return $DB->get_records_sql($sql, ['courseid' => $courseid]);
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
        foreach ([$parentid, $linkedid] as $courseid) {
            // A role outlives a suspended or ended enrolment, so ask for an active way into the
            // course as well (active enrolment, or a course:view holder such as a manager).
            if (
                !has_capability('moodle/course:update', \context_course::instance($courseid))
                || !can_access_course(get_course($courseid), null, '', true)
            ) {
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
        $sql = "SELECT m.id, m.sectionnum
                  FROM {" . self::MAPTABLE . "} m
                  JOIN {" . self::COURSETABLE . "} p ON p.courseid = m.courseid AND p.enabled = 1
                 WHERE m.subcourseid = :courseid
                   AND EXISTS (SELECT 1
                                 FROM {subcourse} s
                                WHERE s.course = m.courseid
                                  AND s.refcourse = m.subcourseid)
              ORDER BY m.id ASC";
        $mappings = $DB->get_records_sql($sql, ['courseid' => $courseid], 0, 1);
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
     * The sections a mapping may name in a linked course: every numbered section but section 0.
     *
     * @param int $linkedid
     * @return array Section names keyed by section number.
     */
    public static function section_options(int $linkedid): array {
        $modinfo = get_fast_modinfo($linkedid);
        $course = $modinfo->get_course();
        $options = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if ($section->section > 0 && !$section->component) {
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
     * A section number for a course the parent does not link, that the current user may not map,
     * or that the linked course does not have is ignored, whatever the form showed.
     *
     * @param int $parentid
     * @param bool $enabled
     * @param array $sections Section numbers keyed by linked course id.
     * @return void
     */
    public static function save(int $parentid, bool $enabled, array $sections): void {
        global $DB;

        $switch = $DB->get_record(self::COURSETABLE, ['courseid' => $parentid]);
        if ($switch) {
            $DB->set_field(self::COURSETABLE, 'enabled', (int) $enabled, ['id' => $switch->id]);
        } else {
            $DB->insert_record(self::COURSETABLE, (object) ['courseid' => $parentid, 'enabled' => (int) $enabled]);
        }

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
