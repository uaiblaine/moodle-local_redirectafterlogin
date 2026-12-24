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
 * Cohort rules: per-cohort login destination and home page, and their priority.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_redirectafterlogin\form\cohort_rules_form;
use local_redirectafterlogin\local\cohort_rules;
use local_redirectafterlogin\output\rule_priority;
use local_redirectafterlogin\rules;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

// Requires login and local/redirectafterlogin:manage, the capability settings.php gives the page.
admin_externalpage_setup('local_redirectafterlogin_mapping');

$pageurl = new moodle_url('/local/redirectafterlogin/mapping.php');
$action = optional_param('action', '', PARAM_ALPHA);
$ruleid = optional_param('ruleid', 0, PARAM_INT);
$cohorts = cohort_rules::visible_cohorts();

if ($action !== '') {
    $rule = $DB->get_record(rules::TABLE, ['id' => $ruleid], '*', MUST_EXIST);
    if (!cohort_rules::can_edit($rule, $cohorts)) {
        throw new moodle_exception('nopermissions', 'error', '', get_string('cohortredirectmappings', 'local_redirectafterlogin'));
    }

    if ($action === 'delete' && !optional_param('confirm', 0, PARAM_BOOL)) {
        // The link only opens this question; the deletion is a POST carrying the session key.
        $name = $cohorts[$rule->cohortid] ?? get_string('missingcohort', 'local_redirectafterlogin', (int) $rule->cohortid);
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('deleterule_confirm', 'local_redirectafterlogin', $name),
            new single_button(
                new moodle_url($pageurl, ['action' => 'delete', 'ruleid' => $rule->id, 'confirm' => 1]),
                get_string('delete'),
                'post',
                single_button::BUTTON_DANGER
            ),
            $pageurl
        );
        echo $OUTPUT->footer();
        die();
    }

    if (!data_submitted()) {
        throw new moodle_exception('invalidrequest');
    }
    require_sesskey();
    match ($action) {
        'delete' => cohort_rules::delete((int) $rule->id),
        'moveup' => cohort_rules::move((int) $rule->id, -1, $cohorts),
        'movedown' => cohort_rules::move((int) $rule->id, 1, $cohorts),
        default => throw new moodle_exception('invalidrequest'),
    };
    redirect($pageurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// Rules of cohorts hidden from the user keep their place in the priority order but are neither
// shown by name nor editable here.
$allrules = rules::get_all();
$existing = array_filter($allrules, fn($rule) => cohort_rules::can_edit($rule, $cohorts));
$mform = new cohort_rules_form($pageurl, ['rules' => $existing, 'cohorts' => $cohorts]);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/admin/settings.php', ['section' => 'local_redirectafterlogin']));
} else if ($data = $mform->get_data()) {
    $conflicts = [];
    foreach ($existing as $rule) {
        $updated = cohort_rules::update(
            (int) $rule->id,
            $data->{cohort_rules_form::field_name('loginurl', (int) $rule->id)} ?? null,
            $data->{cohort_rules_form::field_name('homeurl', (int) $rule->id)} ?? null,
            cohort_rules_form::shown_urls($data, (int) $rule->id)
        );
        if (!$updated) {
            $conflicts[] = $cohorts[$rule->cohortid]
                ?? get_string('missingcohort', 'local_redirectafterlogin', (int) $rule->cohortid);
        }
    }
    $available = cohort_rules_form::available_cohorts($cohorts, $allrules);
    foreach ((array) ($data->cohortid ?? []) as $index => $cohortid) {
        if (isset($available[$cohortid])) {
            cohort_rules::add((int) $cohortid, $data->loginurl[$index] ?? null, $data->homeurl[$index] ?? null);
        }
    }
    if ($conflicts) {
        $message = get_string('changedmeanwhile', 'local_redirectafterlogin', implode(', ', $conflicts));
        redirect($pageurl, $message, null, \core\output\notification::NOTIFY_WARNING);
    }
    redirect($pageurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->notification(get_string('mappinghelp', 'local_redirectafterlogin'), \core\output\notification::NOTIFY_INFO, false);
$mform->display();
if ($allrules) {
    echo $OUTPUT->render(new rule_priority($allrules, $cohorts, $pageurl, array_keys($existing)));
}
echo $OUTPUT->footer();
