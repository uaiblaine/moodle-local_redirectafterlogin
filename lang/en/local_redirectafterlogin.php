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
 * English strings of local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @category    string
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addmappings'] = 'Add a cohort rule';
$string['allcohortsassigned'] = 'Every cohort already has a rule.';
$string['applytoall'] = 'Apply to all';
$string['applytoall_label'] = 'Same section for every course';
$string['applytoall_label_help'] = 'Saves the settings and sends visitors of every linked course you may change to the section chosen here.

* A course without a section of that number keeps its own choice.

**Example:** choose "Section 1" and click "Apply to all" to open the first section of every linked course.';
$string['cachedef_cohortrules'] = 'Login destination and home page that apply to each user';
$string['cannotmapcourse'] = 'Only people who can edit this course may change where it opens.';
$string['cannotswitch'] = 'Only people who can edit every linked course mapped here may turn this on or off.';
$string['changedmeanwhile'] = 'Not saved, because somebody else changed them while this page was open: {$a}. Your other changes were saved. Check the values shown now, and change them again if you still need to.';
$string['cohortredirectmappings'] = 'Cohort rules';
$string['coursesectionrules'] = 'Linked course sections';
$string['deleterule_confirm'] = 'Delete the rule of the cohort "{$a}"? Its members will follow the site-wide setting from their next login.';
$string['duplicatecohort'] = 'This cohort is already chosen in another new rule.';
$string['enableplugin'] = 'Enable redirects';
$string['enableplugin_desc'] = 'Turns every redirect of the plugin on or off: the login destination, the cohort home pages and the linked course sections. When off, the settings and rules are kept and nothing is redirected.';
$string['enablesectionredirect'] = 'Open linked courses at a section';
$string['enablesectionredirect_help'] = 'Sends people who open a course linked by a subcourse activity of this course to the section chosen for that course below, instead of the course page.

* People who can edit the linked course, and administrators and managers the site settings exempt, still see the course page.
* A link to a specific section of the linked course is followed as it is.
* The section stays the chosen one when the linked course is reordered. If it is deleted, visitors see the course page until you choose another.

**Example:** a learning path course links three courses; enable this and choose "Section 1" for each, so learners land on the first lesson.

Nothing happens while "Enable redirects" is off in the site administration.';
$string['existingmappings'] = 'Existing cohort rules';
$string['hiddencohort'] = 'A cohort you cannot see';
$string['hiddencourse'] = 'A course you cannot see (ID {$a})';
$string['homeurl'] = 'Home page';
$string['homeurl_help'] = 'A page of this site that replaces the site home page for members of the cohort: the logo, the "Home" link and the site address lead there.

* The Dashboard and "My courses" stay reachable.
* Leave it empty to keep the site home page.
* The site front page, and pages that send people back to it (the site course, the Dashboard or "My courses" while disabled), are refused, because they would redirect to themselves.

**Example:** /course/view.php?id=12

Opening the site front page with ?nohomeredirect=1 (for example /?nohomeredirect=1) suspends this home page for the rest of the session; /?nohomeredirect=0 restores it. The parameter is read on the front page only.';
$string['homeurlloop'] = 'The home page cannot be the site front page, or a page that sends people back to it (the site course, or the Dashboard or "My courses" while it is disabled): it would redirect to itself.';
$string['includeadmin'] = 'Redirect administrators';
$string['includeadmin_desc'] = 'When off, site administrators are never redirected: they keep the page they asked for, the site home page and the course pages.';
$string['includemanager'] = 'Redirect managers';
$string['includemanager_desc'] = 'When off, people with a role of the manager archetype assigned at site level are never redirected.';
$string['invalidurl'] = 'Enter a page of this site, as a path starting with / or as a full address on this site.';
$string['linkedsubcourses'] = 'Linked courses';
$string['loginurl'] = 'After login';
$string['loginurl_help'] = 'A page of this site where members of the cohort land once, right after they log in.

* Leave it empty to use the site-wide "Redirect after login" setting.
* Enter / to send members to their home page.
* People who were sent to the login page from another page go back to that page instead.

**Example:** /my/courses.php';
$string['mappinghelp'] = 'Each cohort may set the page its members land on after login and a home page that replaces the site home page for them. A user in several cohorts gets each value from the first rule in the priority list that sets it.';
$string['missingcohort'] = 'Deleted cohort (ID {$a})';
$string['nosubcourses'] = 'This course has no subcourse activity linking another course.';
$string['pluginname'] = 'Redirect after login';
$string['privacy:metadata'] = 'The Redirect after login plugin stores rules about cohorts and courses, not about people. The rule that applies to a user is derived from their cohort membership and roles, which Moodle\'s own privacy providers cover.';
$string['redirectafterlogin:manage'] = 'Manage redirect settings and cohort rules';
$string['redirecturl'] = 'Redirect after login';
$string['redirecturl_desc'] = 'The page of this site users land on right after they log in, when no cohort rule sets one. Leave empty to let Moodle send them to their home page. People who were sent to the login page from another page go back to that page instead. Example: /my/courses.php';
$string['rulepriority'] = 'Rule priority';
$string['rulepriority_desc'] = 'For a user in several of these cohorts, each value comes from the first rule in this list that sets it, so one cohort can supply the login destination and another the home page.';
$string['sectionnumber'] = 'Section {$a}';
$string['sectionoption'] = '{$a->name} (section {$a->number})';
$string['sectionunavailable'] = 'The section chosen before is not available';
$string['subcoursemissing'] = 'The Subcourse activity (mod_subcourse) is not installed, so no course links another.';
