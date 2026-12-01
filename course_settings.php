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
$mappings = $DB->get_records_menu(section_redirect::MAPTABLE, ['courseid' => $course->id], '', 'subcourseid, sectionnum');

// Section names of a linked course are offered only to people who may map it, and its name only
// to people who may see the course in a listing.
$linked = [];
foreach (section_redirect::linked_courses($course->id) as $linkedcourse) {
    $linkedcontext = context_course::instance($linkedcourse->id);
    $linked[] = (object) [
        'id' => (int) $linkedcourse->id,
        // The course-info check ignores a hidden category; core_course_category::get() answers null there.
        'name' => core_course_category::can_view_course_info($linkedcourse)
                && core_course_category::get($linkedcourse->category, IGNORE_MISSING) !== null
            ? format_string($linkedcourse->fullname, true, ['context' => $linkedcontext])
            : get_string('hiddencourse', 'local_redirectafterlogin', (int) $linkedcourse->id),
        'sections' => section_redirect::can_map($course->id, $linkedcourse->id)
            ? section_redirect::section_options($linkedcourse->id) : [],
        'sectionnum' => $mappings[$linkedcourse->id] ?? null,
    ];
}

$mform = new section_redirect_form($pageurl, [
    'courseid' => $course->id,
    'linked' => $linked,
    'canswitch' => section_redirect::can_switch($course->id),
]);
$mform->set_data(['enabled' => $switch ? (int) $switch->enabled : 0]);

if ($mform->is_cancelled()) {
    redirect(course_get_url($course));
} else if ($data = $mform->get_data()) {
    section_redirect::save($course->id, !empty($data->enabled), $mform->chosen_sections($data));
    redirect($pageurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('coursesectionrules', 'local_redirectafterlogin'));
$mform->display();
echo $OUTPUT->footer();
