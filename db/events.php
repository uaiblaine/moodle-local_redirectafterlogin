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
 * Event observers of local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// The observers that forget a cached rule run after the commit ('internal' => false): inside the
// transaction of a web service that changes many members, another request would read the old
// memberships and store the old rule again. A cohort's own rule is deleted with that purge.
$observers = [
    [
        'eventname' => '\core\event\user_loggedin',
        'callback' => '\local_redirectafterlogin\observer::user_loggedin',
        // Ahead of observers that may read $SESSION->wantsurl later in the login request.
        'priority' => 1000,
    ],
    [
        'eventname' => '\core\event\cohort_member_added',
        'callback' => '\local_redirectafterlogin\observer::cohort_member_changed',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\cohort_member_removed',
        'callback' => '\local_redirectafterlogin\observer::cohort_member_changed',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\cohort_deleted',
        'callback' => '\local_redirectafterlogin\observer::cohort_deleted',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_assigned',
        'callback' => '\local_redirectafterlogin\observer::role_assignment_changed',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_unassigned',
        'callback' => '\local_redirectafterlogin\observer::role_assignment_changed',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_updated',
        'callback' => '\local_redirectafterlogin\observer::role_changed',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\role_deleted',
        'callback' => '\local_redirectafterlogin\observer::role_changed',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => '\local_redirectafterlogin\observer::user_deleted',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\course_module_deleted',
        'callback' => '\local_redirectafterlogin\observer::course_module_deleted',
    ],
    [
        'eventname' => '\core\event\course_module_updated',
        'callback' => '\local_redirectafterlogin\observer::course_module_updated',
    ],
    [
        'eventname' => '\core\event\course_deleted',
        'callback' => '\local_redirectafterlogin\observer::course_deleted',
    ],
];
