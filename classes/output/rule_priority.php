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
 * The cohort rules table of the rules page.
 *
 * @package     local_redirectafterlogin
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;

/**
 * The cohort rules in priority order, for templates/rule_priority.mustache.
 *
 * The URLs are passed as plain text and escaped by the template: a holder of the manage
 * capability writes them and an administrator reads them, and the capability carries no RISK_XSS.
 *
 * @package     local_redirectafterlogin
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rule_priority implements renderable, templatable {
    /** @var array Rule records in priority order. */
    private array $rules;

    /** @var array Formatted cohort names keyed by id. */
    private array $cohorts;

    /** @var \moodle_url The rules page. */
    private \moodle_url $pageurl;

    /**
     * Constructor.
     *
     * @param array $rules Rule records in priority order.
     * @param array $cohorts Formatted cohort names keyed by id.
     * @param \moodle_url $pageurl The rules page.
     */
    public function __construct(array $rules, array $cohorts, \moodle_url $pageurl) {
        $this->rules = $rules;
        $this->cohorts = $cohorts;
        $this->pageurl = $pageurl;
    }

    /**
     * Export the rules for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $rules = array_values($this->rules);
        $rows = [];
        foreach ($rules as $position => $rule) {
            $rows[] = [
                'id' => (int) $rule->id,
                'cohort' => $this->cohorts[$rule->cohortid]
                    ?? get_string('missingcohort', 'local_redirectafterlogin', (int) $rule->cohortid),
                'loginurl' => (string) $rule->loginurl,
                'homeurl' => (string) $rule->homeurl,
                'canmoveup' => $position > 0,
                'canmovedown' => $position < count($rules) - 1,
                'deleteurl' => (new \moodle_url($this->pageurl, ['action' => 'delete', 'ruleid' => $rule->id]))->out(false),
            ];
        }
        return [
            'actionurl' => $this->pageurl->out(false),
            'sesskey' => sesskey(),
            'showhelp' => count($rows) > 1,
            'rules' => $rows,
        ];
    }
}
