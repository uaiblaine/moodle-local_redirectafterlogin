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
 * Form editing the cohort rules.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\form;

use local_redirectafterlogin\rules;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Edits the URLs of the existing cohort rules and adds rules for cohorts that have none.
 *
 * Custom data: 'rules', the rule records of {@see rules::get_all()}, and 'cohorts', the names of
 * every cohort keyed by id.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cohort_rules_form extends \moodleform {
    /** @var int Rows offered for new rules, the "add" button adding more. */
    const NEWROWS = 1;

    /**
     * Define the form.
     *
     * @return void
     */
    public function definition() {
        $mform = $this->_form;
        $rules = $this->_customdata['rules'];
        $cohorts = $this->_customdata['cohorts'];

        if ($rules) {
            $mform->addElement('header', 'existingheader', get_string('existingmappings', 'local_redirectafterlogin'));
            $mform->setExpanded('existingheader');
            foreach ($rules as $rule) {
                $mform->addElement(
                    'static',
                    'cohortname_' . $rule->id,
                    get_string('cohort', 'cohort'),
                    $cohorts[$rule->cohortid] ?? get_string('missingcohort', 'local_redirectafterlogin', $rule->cohortid)
                );
                foreach (['loginurl', 'homeurl'] as $field) {
                    $name = self::field_name($field, (int) $rule->id);
                    $mform->addElement('text', $name, get_string($field, 'local_redirectafterlogin'), ['size' => 60]);
                    $mform->setType($name, PARAM_RAW_TRIMMED);
                    $mform->setDefault($name, $rule->$field);
                    $mform->addHelpButton($name, $field, 'local_redirectafterlogin');
                    // What the form showed first: kept as posted when the form is shown again, never
                    // read from the database a second time.
                    $mform->addElement('hidden', 'shown_' . $name, $rule->$field);
                    $mform->setType('shown_' . $name, PARAM_RAW_TRIMMED);
                }
            }
        }

        $mform->addElement('header', 'addheader', get_string('addmappings', 'local_redirectafterlogin'));
        $mform->setExpanded('addheader', empty($rules));

        $available = self::available_cohorts($cohorts, $rules);
        if (!$available) {
            $mform->addElement('static', 'nocohorts', '', get_string('allcohortsassigned', 'local_redirectafterlogin'));
        } else {
            $repeat = [
                $mform->createElement('select', 'cohortid', get_string('cohort', 'cohort'), $available),
                $mform->createElement('text', 'loginurl', get_string('loginurl', 'local_redirectafterlogin'), ['size' => 60]),
                $mform->createElement('text', 'homeurl', get_string('homeurl', 'local_redirectafterlogin'), ['size' => 60]),
            ];
            $options = [
                'loginurl' => ['type' => PARAM_RAW_TRIMMED, 'helpbutton' => ['loginurl', 'local_redirectafterlogin']],
                'homeurl' => ['type' => PARAM_RAW_TRIMMED, 'helpbutton' => ['homeurl', 'local_redirectafterlogin']],
            ];
            $this->repeat_elements(
                $repeat,
                self::NEWROWS,
                $options,
                'mapping_repeats',
                'mapping_add_fields',
                count($available) > self::NEWROWS ? 1 : 0,
                get_string('addmappings', 'local_redirectafterlogin')
            );
        }

        $this->add_action_buttons();
    }

    /**
     * The cohorts a new rule may name: the ones without a rule.
     *
     * @param array $cohorts Cohort names keyed by id.
     * @param array $rules Existing rule records.
     * @return array Cohort names keyed by id.
     */
    public static function available_cohorts(array $cohorts, array $rules): array {
        foreach ($rules as $rule) {
            unset($cohorts[$rule->cohortid]);
        }
        return $cohorts;
    }

    /**
     * Name of the field carrying one URL of an existing rule.
     *
     * @param string $field 'loginurl' or 'homeurl'.
     * @param int $ruleid
     * @return string
     */
    public static function field_name(string $field, int $ruleid): string {
        return "existing_{$field}_{$ruleid}";
    }

    /**
     * The two URLs the form showed for an existing rule, for {@see \local_redirectafterlogin\local\cohort_rules::update()}.
     *
     * @param \stdClass $data The submitted data.
     * @param int $ruleid
     * @return array The login URL and the home URL.
     */
    public static function shown_urls(\stdClass $data, int $ruleid): array {
        return array_map(
            fn(string $field): string => (string) ($data->{'shown_' . self::field_name($field, $ruleid)} ?? ''),
            ['loginurl', 'homeurl']
        );
    }

    /**
     * Refuse any URL that is not a page of this site, and a home page that is the site front page.
     *
     * @param array $data
     * @param array $files
     * @return array Errors keyed by element name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $fields = [];
        foreach ($this->_customdata['rules'] as $rule) {
            foreach (['loginurl', 'homeurl'] as $field) {
                $name = self::field_name($field, (int) $rule->id);
                $fields[$name] = [$field, $data[$name] ?? ''];
            }
        }
        foreach (['loginurl', 'homeurl'] as $field) {
            foreach ((array) ($data[$field] ?? []) as $index => $url) {
                $fields["{$field}[{$index}]"] = [$field, $url];
            }
        }

        foreach ($fields as $element => [$field, $url]) {
            if ($error = rules::url_error($field, (string) $url)) {
                $errors[$element] = $error;
            }
        }

        // Two new rows naming one cohort: only the first would be stored.
        $seen = [];
        foreach ((array) ($data['cohortid'] ?? []) as $index => $cohortid) {
            $urls = trim((string) ($data['loginurl'][$index] ?? '')) . trim((string) ($data['homeurl'][$index] ?? ''));
            if ($urls === '') {
                continue;
            }
            if (isset($seen[$cohortid])) {
                $errors["cohortid[{$index}]"] = get_string('duplicatecohort', 'local_redirectafterlogin');
            }
            $seen[$cohortid] = true;
        }
        return $errors;
    }
}
