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

use local_redirectafterlogin\local\section_redirect;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The switch of a parent course and one section choice per course it links.
 *
 * Custom data: 'courseid', 'enabled' (the stored switch), 'canswitch' (whether the user may change
 * it), and 'linked', a list of objects with 'id', 'name' (formatted),
 * 'sections' (section names keyed by section id, empty when the user may not map that course),
 * 'numbers' (the number of each of those sections, keyed by section id) and
 * 'sectionid' (the stored choice, or null).
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class section_redirect_form extends \moodleform {
    /** @var int What {@see self::save()} answers for the switch, among the ids of linked courses. */
    const THESWITCH = 0;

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
        $mform->setDefault('enabled', (int) $this->_customdata['enabled']);
        // What the form showed first: kept as posted when the form is shown again.
        $mform->addElement('hidden', 'shown_enabled', (int) $this->_customdata['enabled']);
        $mform->setType('shown_enabled', PARAM_INT);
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
            $stored = (int) ($course->sectionid ?? 0);
            $options = $course->sections;
            if ($course->sectionid !== null && !isset($options[$stored])) {
                // The stored section was deleted, or is hidden from this user: say so, and change
                // nothing unless they choose another.
                $options = [0 => get_string('sectionunavailable', 'local_redirectafterlogin')] + $options;
                $mform->addElement('select', $name, $course->name, $options);
                $mform->setDefault($name, 0);
            } else {
                $mform->addElement('select', $name, $course->name, $options);
                $mform->setDefault($name, $stored ?: array_key_first($options));
            }
            $mform->addElement('hidden', 'shown_' . $name, $stored);
            $mform->setType('shown_' . $name, PARAM_INT);
            foreach ($course->numbers as $number) {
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
     * The section chosen for each linked course the user may map.
     *
     * "Apply to all" gives every such course the one number chosen beside it, where that course
     * has a section of that number.
     *
     * @param \stdClass $data The submitted data.
     * @return array Section ids keyed by linked course id.
     */
    public function chosen_sections(\stdClass $data): array {
        $chosen = [];
        foreach ($this->_customdata['linked'] as $course) {
            if (!$course->sections) {
                continue;
            }
            if (!empty($data->applyall)) {
                $sectionid = array_search((int) ($data->applyallsection ?? 0), $course->numbers, true);
                if ($sectionid !== false) {
                    $chosen[$course->id] = $sectionid;
                }
            } else if (isset($data->{'section_' . $course->id})) {
                $chosen[$course->id] = (int) $data->{'section_' . $course->id};
            }
        }
        return $chosen;
    }

    /**
     * The section the form showed for each linked course the user may map, for
     * {@see \local_redirectafterlogin\local\section_redirect::save()}.
     *
     * None after "Apply to all", which is a decision about every course whatever each one had.
     *
     * @param \stdClass $data The submitted data.
     * @return array Section ids keyed by linked course id, 0 for a course without a stored choice.
     */
    public function shown_sections(\stdClass $data): array {
        $shown = [];
        if (empty($data->applyall)) {
            foreach ($this->_customdata['linked'] as $course) {
                if ($course->sections) {
                    $shown[$course->id] = (int) ($data->{'shown_section_' . $course->id} ?? 0);
                }
            }
        }
        return $shown;
    }

    /**
     * Save the submitted form.
     *
     * @param \stdClass $data The submitted data.
     * @return array Ids of the linked courses whose choice was not saved, as posted, and
     *     self::THESWITCH when the switch was not.
     */
    public function save(\stdClass $data): array {
        global $DB;

        $courseid = (int) $this->_customdata['courseid'];
        $chosen = $this->chosen_sections($data);
        $unsaved = section_redirect::save(
            $courseid,
            !empty($data->enabled),
            $chosen,
            $this->shown_sections($data),
            !empty($data->shown_enabled)
        );

        // The form is built from the courses, sections and rights of now, so the submitted data holds
        // no choice that is gone since the page was opened: those are read from the post itself.
        $post = $this->_form->getSubmitValues();
        $posted = fn(string $name): int => is_scalar($post[$name] ?? null) ? (int) $post[$name] : 0;
        foreach (array_keys(empty($data->applyall) ? $post : []) as $name) {
            if (!preg_match('~^shown_section_(\d+)$~D', (string) $name, $match) || isset($chosen[(int) $match[1]])) {
                continue;
            }
            $sectionid = $posted('section_' . $match[1]);
            if ($sectionid && $sectionid !== $posted($name)) {
                $unsaved[] = (int) $match[1];
            }
        }

        $enabled = $posted('enabled');
        if (isset($post['enabled']) && $enabled !== $posted('shown_enabled')) {
            if ($enabled !== (int) $DB->get_field(section_redirect::COURSETABLE, 'enabled', ['courseid' => $courseid])) {
                $unsaved[] = self::THESWITCH;
            }
        }
        return $unsaved;
    }
}
