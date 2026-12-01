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
 * Form of a parent course's section redirect settings.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The switch of a parent course and one section choice per course it links.
 *
 * Custom data: 'courseid', 'canswitch' (whether the user may change the switch), and 'linked', a
 * list of objects with 'id', 'name' (formatted),
 * 'sections' (section names keyed by number, empty when the user may not map that course) and
 * 'sectionnum' (the stored choice, or null).
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class section_redirect_form extends \moodleform {
    /**
     * Define the form.
     *
     * @return void
     */
    public function definition() {
        $mform = $this->_form;
        $linked = $this->_customdata['linked'];

        $mform->addElement('hidden', 'id', $this->_customdata['courseid']);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('advcheckbox', 'enabled', get_string('enablesectionredirect', 'local_redirectafterlogin'));
        $mform->addHelpButton('enabled', 'enablesectionredirect', 'local_redirectafterlogin');
        if (!$this->_customdata['canswitch']) {
            // The save keeps the stored value whatever is posted (section_redirect::save()); this says why.
            $mform->freeze('enabled');
            $mform->addElement('static', 'cannotswitch', '', get_string('cannotswitch', 'local_redirectafterlogin'));
        }

        $mform->addElement('header', 'subcoursesheader', get_string('linkedsubcourses', 'local_redirectafterlogin'));
        $mform->setExpanded('subcoursesheader');
        if (!$linked) {
            $mform->addElement('static', 'nosubcourses', '', get_string('nosubcourses', 'local_redirectafterlogin'));
        }

        $allsections = [];
        foreach ($linked as $course) {
            if (!$course->sections) {
                $mform->addElement(
                    'static',
                    'section_' . $course->id,
                    $course->name,
                    get_string('cannotmapcourse', 'local_redirectafterlogin')
                );
                continue;
            }
            $name = 'section_' . $course->id;
            $mform->addElement('select', $name, $course->name, $course->sections);
            $mform->setDefault($name, $course->sectionnum ?? array_key_first($course->sections));
            foreach (array_keys($course->sections) as $number) {
                $allsections[$number] = get_string('sectionnumber', 'local_redirectafterlogin', $number);
            }
        }

        if (count($allsections) > 0) {
            ksort($allsections);
            $mform->addGroup([
                $mform->createElement('select', 'applyallsection', '', $allsections),
                $mform->createElement('submit', 'applyall', get_string('applytoall', 'local_redirectafterlogin')),
            ], 'applyallgroup', get_string('applytoall_label', 'local_redirectafterlogin'), ' ', false);
            $mform->addHelpButton('applyallgroup', 'applytoall_label', 'local_redirectafterlogin');
        }

        $this->add_action_buttons();
    }

    /**
     * The section number chosen for each linked course the user may map.
     *
     * "Apply to all" gives every such course the one number chosen beside it, where that course
     * has a section of that number.
     *
     * @param \stdClass $data The submitted data.
     * @return array Section numbers keyed by linked course id.
     */
    public function chosen_sections(\stdClass $data): array {
        $chosen = [];
        foreach ($this->_customdata['linked'] as $course) {
            if (!$course->sections) {
                continue;
            }
            if (!empty($data->applyall)) {
                $number = (int) ($data->applyallsection ?? 0);
                if (isset($course->sections[$number])) {
                    $chosen[$course->id] = $number;
                }
            } else if (isset($data->{'section_' . $course->id})) {
                $chosen[$course->id] = (int) $data->{'section_' . $course->id};
            }
        }
        return $chosen;
    }
}
