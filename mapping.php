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
 * Version information.
 *
 * Redirect After Login - This Moodle plugin allows administrators to define custom redirection behavior after user login.
                          It supports both global redirects and cohort-based redirects,
                          giving you fine-grained control over post-login navigation
 *
 * @package     local_redirectafterlogin
 * @copyright   Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com> (Coder)
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com> (Maintainer)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_redirectafterlogin\rules;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/cohort/lib.php');
require_once($CFG->libdir . '/formslib.php');

// Enforces the page's required capability (local/redirectafterlogin:manage) and
// sets up the admin page layout, breadcrumb and navigation.
admin_externalpage_setup('local_redirectafterlogin_mapping');

$pageurl = new moodle_url('/local/redirectafterlogin/mapping.php');

/**
 * Renumber sortorder so it stays a dense sequence after inserts and deletes.
 */
function local_redirectafterlogin_resequence(array $rules): void {
    global $DB;

    $sortorder = 0;
    foreach ($rules as $rule) {
        if ((int) $rule->sortorder !== $sortorder) {
            $DB->set_field(rules::TABLE, 'sortorder', $sortorder, ['id' => $rule->id]);
        }
        $sortorder++;
    }
}

// Handle the row actions.
$action = optional_param('action', '', PARAM_ALPHA);
$ruleid = optional_param('ruleid', 0, PARAM_INT);
if ($action && $ruleid) {
    require_sesskey();

    $ordered = array_values(rules::get_all());
    $position = null;
    foreach ($ordered as $index => $rule) {
        if ((int) $rule->id === $ruleid) {
            $position = $index;
            break;
        }
    }

    if ($position !== null) {
        if ($action === 'delete') {
            $DB->delete_records(rules::TABLE, ['id' => $ruleid]);
            array_splice($ordered, $position, 1);
        } else if ($action === 'moveup' && $position > 0) {
            [$ordered[$position - 1], $ordered[$position]] = [$ordered[$position], $ordered[$position - 1]];
        } else if ($action === 'movedown' && $position < count($ordered) - 1) {
            [$ordered[$position], $ordered[$position + 1]] = [$ordered[$position + 1], $ordered[$position]];
        }

        local_redirectafterlogin_resequence($ordered);
        rules::purge_all();
    }

    redirect($pageurl, get_string('changessaved'));
}

$existingrules = rules::get_all();

class cohort_redirect_form extends moodleform {
    public function definition() {
        global $DB;

        $mform = $this->_form;

        $existingrules = $this->_customdata['rules'] ?? [];

        // Load cohorts.
        $cohorts = cohort_get_all_cohorts(0, 0, 0);
        $cohortoptions = [];
        foreach ($cohorts['cohorts'] as $cohort) {
            $cohortoptions[$cohort->id] = format_string($cohort->name);
        }

        // Remove already mapped cohorts.
        foreach ($existingrules as $rule) {
            unset($cohortoptions[$rule->cohortid]);
        }

        if ($existingrules) {
            $mform->addElement('header', 'existingheader', get_string('existingmappings', 'local_redirectafterlogin'));
            $mform->setExpanded('existingheader');

            foreach ($existingrules as $rule) {
                $cohort = $DB->get_record('cohort', ['id' => $rule->cohortid]);
                $cohortname = $cohort
                    ? format_string($cohort->name, true, ['context' => context::instance_by_id($cohort->contextid)])
                    : get_string('missingcohort', 'local_redirectafterlogin', $rule->cohortid);

                $mform->addElement('static', "cohortname_{$rule->id}", '', html_writer::tag('strong', $cohortname));

                foreach (['loginurl', 'homeurl'] as $field) {
                    $name = self::field_name($field, $rule->id);
                    $mform->addElement('text', $name, get_string($field, 'local_redirectafterlogin'), ['size' => 60]);
                    $mform->setType($name, PARAM_RAW);
                    $mform->setDefault($name, $rule->$field);
                }
            }
        }

        $mform->addElement('header', 'addheader', get_string('addmappings', 'local_redirectafterlogin'));
        $mform->setExpanded('addheader', empty($existingrules));

        $availablecount = count($cohortoptions);
        if ($availablecount == 0) {
            $mform->addElement('static', 'nocohorts', '', get_string('allcohortsassigned', 'local_redirectafterlogin'));
        } else {
            $repeatarray = [
                $mform->createElement('select', 'cohortid', get_string('cohort', 'cohort'), $cohortoptions),
                $mform->createElement('text', 'loginurl', get_string('loginurl', 'local_redirectafterlogin'), ['size' => 60]),
                $mform->createElement('text', 'homeurl', get_string('homeurl', 'local_redirectafterlogin'), ['size' => 60]),
            ];
            $repeatoptions = [
                'loginurl' => ['default' => '', 'type' => PARAM_RAW],
                'homeurl' => ['default' => '', 'type' => PARAM_RAW],
            ];

            $this->repeat_elements(
                $repeatarray,
                1, // Always initialize with 1 input only.
                $repeatoptions,
                'mapping_repeats',
                'mapping_add_fields',
                ($availablecount - 1 > 0 ? 1 : 0), // Add button only if more unmapped cohorts.
                get_string('addmappings', 'local_redirectafterlogin')
            );
        }

        $this->add_action_buttons();
    }

    /**
     * Form field name carrying the given URL of an already saved rule.
     *
     * @param string $field Either loginurl or homeurl.
     * @param int $ruleid
     * @return string
     */
    public static function field_name(string $field, int $ruleid): string {
        return "existing_{$field}_{$ruleid}";
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        foreach ($data['loginurl'] ?? [] as $index => $url) {
            if ($error = self::validate_login_url($url)) {
                $errors["loginurl[$index]"] = $error;
            }
        }
        foreach ($data['homeurl'] ?? [] as $index => $url) {
            if ($error = self::validate_home_url($url)) {
                $errors["homeurl[$index]"] = $error;
            }
        }

        foreach ($this->_customdata['rules'] ?? [] as $rule) {
            $loginfield = self::field_name('loginurl', $rule->id);
            if ($error = self::validate_login_url($data[$loginfield] ?? '')) {
                $errors[$loginfield] = $error;
            }
            $homefield = self::field_name('homeurl', $rule->id);
            if ($error = self::validate_home_url($data[$homefield] ?? '')) {
                $errors[$homefield] = $error;
            }
        }

        return $errors;
    }

    /**
     * The login URL may point anywhere, including off site.
     */
    protected static function validate_login_url(?string $url): ?string {
        $url = trim((string) $url);
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) || strpos($url, '/') === 0) {
            return null;
        }

        return get_string('invalidurl', 'local_redirectafterlogin');
    }

    /**
     * The home page URL must be local, because core resolves it through PARAM_LOCALURL, and it
     * must not be the site front page, which would redirect to itself forever.
     */
    protected static function validate_home_url(?string $url): ?string {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        $normalised = rules::normalise_local_url($url);
        if ($normalised === null) {
            return get_string('invalidhomeurl', 'local_redirectafterlogin');
        }
        if (rules::points_at_site_root($normalised)) {
            return get_string('homeurlloop', 'local_redirectafterlogin');
        }

        return null;
    }
}

// Create form.
$mform = new cohort_redirect_form($pageurl, ['rules' => $existingrules]);

// Process form.
if ($mform->is_cancelled()) {
    redirect(new moodle_url('/admin/search.php#linkmodules'));
} else if ($data = $mform->get_data()) {
    foreach ($existingrules as $rule) {
        $loginurl = trim($data->{cohort_redirect_form::field_name('loginurl', $rule->id)} ?? '');
        $homeurl = trim($data->{cohort_redirect_form::field_name('homeurl', $rule->id)} ?? '');
        $DB->update_record(rules::TABLE, (object) [
            'id' => (int) $rule->id,
            'loginurl' => $loginurl === '' ? null : $loginurl,
            'homeurl' => $homeurl === '' ? null : $homeurl,
        ]);
    }

    $sortorder = count($existingrules);
    foreach ($data->cohortid ?? [] as $index => $cohortid) {
        $loginurl = trim($data->loginurl[$index] ?? '');
        $homeurl = trim($data->homeurl[$index] ?? '');
        if ($loginurl === '' && $homeurl === '') {
            continue;
        }
        if ($DB->record_exists(rules::TABLE, ['cohortid' => $cohortid])) {
            continue;
        }
        $DB->insert_record(rules::TABLE, (object) [
            'cohortid' => $cohortid,
            'loginurl' => $loginurl === '' ? null : $loginurl,
            'homeurl' => $homeurl === '' ? null : $homeurl,
            'sortorder' => $sortorder++,
        ]);
    }

    rules::purge_all();
    redirect($pageurl, get_string('changessaved'));
}

// Output.
echo $OUTPUT->header();

echo $OUTPUT->notification(get_string('mappinghelp', 'local_redirectafterlogin'), 'info', false);

$mform->display();

if ($existingrules) {
    echo html_writer::tag('h3', get_string('rulepriority', 'local_redirectafterlogin'));
    // The ordering only changes anything for users who belong to several mapped cohorts.
    if (count($existingrules) > 1) {
        echo html_writer::tag('p', get_string('rulepriority_desc', 'local_redirectafterlogin'));
    }

    $table = new html_table();
    $table->head = [
        get_string('cohort', 'cohort'),
        get_string('loginurl', 'local_redirectafterlogin'),
        get_string('homeurl', 'local_redirectafterlogin'),
        get_string('actions'),
    ];

    $ordered = array_values($existingrules);
    foreach ($ordered as $index => $rule) {
        $cohort = $DB->get_record('cohort', ['id' => $rule->cohortid]);
        $cohortname = $cohort
            ? format_string($cohort->name, true, ['context' => context::instance_by_id($cohort->contextid)])
            : get_string('missingcohort', 'local_redirectafterlogin', $rule->cohortid);

        $actions = '';
        if ($index > 0) {
            $actions .= $OUTPUT->action_icon(
                new moodle_url($pageurl, ['action' => 'moveup', 'ruleid' => $rule->id, 'sesskey' => sesskey()]),
                new pix_icon('t/up', get_string('moveup'))
            );
        }
        if ($index < count($ordered) - 1) {
            $actions .= $OUTPUT->action_icon(
                new moodle_url($pageurl, ['action' => 'movedown', 'ruleid' => $rule->id, 'sesskey' => sesskey()]),
                new pix_icon('t/down', get_string('movedown'))
            );
        }
        $actions .= $OUTPUT->action_icon(
            new moodle_url($pageurl, ['action' => 'delete', 'ruleid' => $rule->id, 'sesskey' => sesskey()]),
            new pix_icon('t/delete', get_string('delete'))
        );

        $table->data[] = [$cohortname, $rule->loginurl, $rule->homeurl, $actions];
    }

    echo html_writer::table($table);
}

echo html_writer::tag('p', html_writer::link(
    new moodle_url('/admin/settings.php', ['section' => 'local_redirectafterlogin']),
    get_string('backtosettings', 'local_redirectafterlogin')
));

echo $OUTPUT->footer();
