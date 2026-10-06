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
 * Per-course section redirect settings page.
 *
 * @package     local_redirectafterlogin
 * @copyright   Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com> (Coder)
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com> (Maintainer)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/formslib.php');

$courseid = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

require_login($course);
$context = context_course::instance($courseid);
require_capability('moodle/course:update', $context);

$PAGE->set_url(new moodle_url('/local/redirectafterlogin/course_settings.php', ['id' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('coursesectionrules', 'local_redirectafterlogin'));
$PAGE->set_heading($course->fullname);

// Load current parent course setting.
$record = $DB->get_record('local_redirectafterlogin_course', ['courseid' => $courseid]);

// Gather subcourse data.
$subcoursedata = []; // Array of objects with ->refcourse, ->fullname, ->sections (dropdown options).
$dbman = $DB->get_manager();
if ($dbman->table_exists('subcourse')) {
    $sql = "SELECT sc.id, sc.refcourse, c.fullname
              FROM {subcourse} sc
              JOIN {course} c ON c.id = sc.refcourse
             WHERE sc.course = :courseid";
    $records = $DB->get_records_sql($sql, ['courseid' => $courseid]);
    foreach ($records as $rec) {
        $childcourse = $DB->get_record('course', ['id' => $rec->refcourse]);
        $sections = [];
        if ($childcourse) {
            $modinfo = get_fast_modinfo($childcourse);
            foreach ($modinfo->get_section_info_all() as $sectioninfo) {
                $num = $sectioninfo->section;
                if ($num == 0) {
                    continue;
                }
                $name = get_section_name($childcourse, $sectioninfo);
                $sections[$num] = $name . " (section {$num})";
            }
        }
        $subcoursedata[] = (object) [
            'refcourse' => $rec->refcourse,
            'fullname' => format_string($rec->fullname),
            'sections' => $sections,
        ];
    }
}

// Load existing per-subcourse mappings.
$existingmaps = $DB->get_records('local_redirectafterlogin_map', ['courseid' => $courseid], '', 'subcourseid, sectionnum, id');

// Collect all section options across all subcourses for "apply to all".
$allsections = [];
foreach ($subcoursedata as $sc) {
    foreach ($sc->sections as $num => $label) {
        if (!isset($allsections[$num])) {
            $allsections[$num] = "Section {$num}";
        }
    }
}
ksort($allsections);

// Handle "Apply to all" action.
$applyall = optional_param('applyall', 0, PARAM_INT);
$applyallsection = optional_param('applyallsection', 1, PARAM_INT);

// Define form.
class course_section_redirect_form extends moodleform {
    public function definition() {
        $mform = $this->_form;

        $subcoursedata = $this->_customdata['subcoursedata'];
        $existingmaps = $this->_customdata['existingmaps'];
        $allsections = $this->_customdata['allsections'];

        if (empty($subcoursedata)) {
            $mform->addElement('static', 'nosubcourses', '',
                get_string('nosubcourses', 'local_redirectafterlogin'));
            return;
        }

        $mform->addElement('hidden', 'id', $this->_customdata['courseid']);
        $mform->setType('id', PARAM_INT);

        $mform->addElement(
            'advcheckbox',
            'enabled',
            get_string('enablesectionredirect', 'local_redirectafterlogin'),
            get_string('enablesectionredirect_desc', 'local_redirectafterlogin')
        );

        // "Apply to all" row.
        if (!empty($allsections)) {
            $applygroup = [];
            $applygroup[] = $mform->createElement('select', 'applyallsection', '', $allsections);
            $applygroup[] = $mform->createElement('submit', 'applyall',
                get_string('applytoall', 'local_redirectafterlogin'));
            $mform->addGroup($applygroup, 'applyallgroup',
                get_string('applytoall_label', 'local_redirectafterlogin'), ' ', false);
        }

        // Per-subcourse section dropdowns.
        $mform->addElement('header', 'subcoursesheader',
            get_string('linkedsubcourses', 'local_redirectafterlogin'));
        $mform->setExpanded('subcoursesheader');

        foreach ($subcoursedata as $sc) {
            $fieldname = 'section_' . $sc->refcourse;
            $mform->addElement(
                'select',
                $fieldname,
                $sc->fullname . " (ID {$sc->refcourse})",
                $sc->sections
            );
            // Set saved value or default to 1.
            $default = 1;
            if (isset($existingmaps[$sc->refcourse])) {
                $default = $existingmaps[$sc->refcourse]->sectionnum;
            }
            $mform->setDefault($fieldname, $default);
        }

        $this->add_action_buttons();
    }
}

$mform = new course_section_redirect_form(null, [
    'courseid' => $courseid,
    'subcoursedata' => $subcoursedata,
    'existingmaps' => $existingmaps,
    'allsections' => $allsections,
]);

// Set default data.
$formdefaults = ['enabled' => $record ? $record->enabled : 0];
$mform->set_data($formdefaults);

// Process form.
if ($mform->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
} else if ($data = $mform->get_data()) {
    // Save enabled toggle.
    if ($record) {
        $record->enabled = $data->enabled;
        $DB->update_record('local_redirectafterlogin_course', $record);
    } else {
        $DB->insert_record('local_redirectafterlogin_course', (object) [
            'courseid' => $courseid,
            'enabled' => $data->enabled,
        ]);
    }

    // Check if "Apply to all" was clicked.
    $isapplyall = !empty($data->applyall);
    $applyallsection = isset($data->applyallsection) ? (int) $data->applyallsection : 1;

    // Save per-subcourse mappings.
    foreach ($subcoursedata as $sc) {
        $fieldname = 'section_' . $sc->refcourse;
        if ($isapplyall) {
            $sectionnum = $applyallsection;
        } else {
            $sectionnum = isset($data->$fieldname) ? (int) $data->$fieldname : 1;
        }

        if (isset($existingmaps[$sc->refcourse])) {
            $maprecord = $existingmaps[$sc->refcourse];
            $maprecord->sectionnum = $sectionnum;
            $DB->update_record('local_redirectafterlogin_map', $maprecord);
        } else {
            $DB->insert_record('local_redirectafterlogin_map', (object) [
                'courseid' => $courseid,
                'subcourseid' => $sc->refcourse,
                'sectionnum' => $sectionnum,
            ]);
        }
    }

    redirect(
        new moodle_url('/local/redirectafterlogin/course_settings.php', ['id' => $courseid]),
        get_string('changessaved'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// Output.
echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
