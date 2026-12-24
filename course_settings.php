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
 * Section redirect settings of a parent course.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_redirectafterlogin\form\section_redirect_form;
use local_redirectafterlogin\local\section_redirect;

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);

// Log in before the course is looked up, so the answer to an anonymous visitor does not tell
// which course ids exist.
require_login(null, false);
if (!section_redirect::subcourse_installed()) {
    throw new moodle_exception('subcoursemissing', 'local_redirectafterlogin');
}
$course = get_course($courseid);
if ($course->id == SITEID) {
    throw new moodle_exception('invalidcourseid');
}

require_login($course);
$context = context_course::instance($course->id);
require_capability('moodle/course:update', $context);

$pageurl = new moodle_url('/local/redirectafterlogin/course_settings.php', ['id' => $course->id]);
$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('coursesectionrules', 'local_redirectafterlogin'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$switch = $DB->get_record(section_redirect::COURSETABLE, ['courseid' => $course->id]);
$mappings = $DB->get_records_menu(section_redirect::MAPTABLE, ['courseid' => $course->id], '', 'subcourseid, sectionid');

// A course's name, only for people who may see the course in a listing.
$coursename = function (int $id, ?stdClass $record): string {
    // The course-info check ignores a hidden category; core_course_category::get() answers null there.
    return $record && core_course_category::can_view_course_info($record)
            && core_course_category::get($record->category, IGNORE_MISSING) !== null
        ? format_string($record->fullname, true, ['context' => context_course::instance($id)])
        : get_string('hiddencourse', 'local_redirectafterlogin', $id);
};

// Section names of a linked course are offered only to people who may map it.
$linked = [];
foreach (section_redirect::linked_courses($course->id) as $linkedcourse) {
    $canmap = section_redirect::can_map($course->id, $linkedcourse->id);
    $linked[] = (object) [
        'id' => (int) $linkedcourse->id,
        'name' => $coursename((int) $linkedcourse->id, $linkedcourse),
        'sections' => $canmap ? section_redirect::section_options($linkedcourse->id) : [],
        'numbers' => $canmap ? section_redirect::section_numbers($linkedcourse->id) : [],
        'sectionid' => $mappings[$linkedcourse->id] ?? null,
    ];
}

$mform = new section_redirect_form($pageurl, [
    'courseid' => $course->id,
    'linked' => $linked,
    'enabled' => $switch ? (int) $switch->enabled : 0,
    'canswitch' => section_redirect::can_switch($course->id),
]);

if ($mform->is_cancelled()) {
    redirect(course_get_url($course));
} else if ($data = $mform->get_data()) {
    $conflicts = $mform->save($data);
    if ($conflicts) {
        $records = $DB->get_records_list('course', 'id', $conflicts);
        $names = array_map(fn(int $id): string => $id === section_redirect_form::THESWITCH
            ? get_string('enablesectionredirect', 'local_redirectafterlogin')
            : $coursename($id, $records[$id] ?? null), $conflicts);
        $message = get_string('changedmeanwhile', 'local_redirectafterlogin', implode(', ', $names));
        redirect($pageurl, $message, null, \core\output\notification::NOTIFY_WARNING);
    }
    redirect($pageurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('coursesectionrules', 'local_redirectafterlogin'));
$mform->display();
echo $OUTPUT->footer();
