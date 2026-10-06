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
 * Strings for component 'local_redirectafterlogin', language 'en'
 *
 * @package    local_redirectafterlogin
 * @category   string
 * @copyright  Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com> (Coder)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addmappings'] = 'Add another mapping';
$string['allcohortsassigned'] = 'All cohorts have already been assigned a redirect.';
$string['backtosettings'] = 'Back to plugin settings';
$string['cohortredirectmappings'] = 'Cohort redirect mappings';
$string['redirectafterlogin:manage'] = 'Configure redirect after login settings and cohort mappings';
$string['cohortredirects'] = 'Cohort-specific redirect URLs';
$string['cohortredirects_desc'] = 'Enter one cohort-to-URL mapping per line, like: cohortid1 => /some/path';
$string['delete'] = 'Delete';
$string['enableplugin'] = 'Enable redirection';
$string['enableplugin_desc'] = 'If unchecked, the plugin will not perform any redirection after login.';
$string['existingmappings'] = 'Existing cohort mappings';
$string['includeadmin'] = 'Apply redirection to administrators';
$string['includeadmin_desc'] = 'If checked, the redirect will also apply to users with the site administrator role.';
$string['includemanager'] = 'Apply redirection to managers';
$string['includemanager_desc'] = 'If checked, the redirect will also apply to users with the site manager role.';
$string['invalidurl'] = 'Please enter a valid URL (absolute or relative path starting with /).';
$string['pluginname'] = 'Redirect After Login';
$string['privacy:metadata'] = 'The Redirect After Login plugin does not store any personal data';
$string['redirecturl'] = 'Redirect URL after login';
$string['redirecturl_desc'] = 'Enter the URL path (relative or absolute) to redirect users to after they log in. Example: /course/view.php?id=28 or https://example.com/custompage';
$string['coursesectionrules'] = 'Section redirect rules';
$string['enablesectionredirect'] = 'Force section 1 redirect for subcourses';
$string['enablesectionredirect_desc'] = 'When enabled, users visiting any linked subcourse (without a specific section) will be automatically redirected to section 1.';
$string['linkedsubcourses'] = 'Linked subcourses';
$string['nosubcourses'] = 'No subcourse activities found in this course.';
$string['sectionnum'] = 'Section to redirect to';
$string['applytoall'] = 'Apply to all';
$string['applytoall_label'] = 'Apply section to all subcourses';
$string['loginurl'] = 'Redirect URL after login';
$string['homeurl'] = 'Permanent home page URL';
$string['invalidhomeurl'] = 'The home page must be a page on this site, entered as a path starting with / or as a full URL on this site.';
$string['homeurlloop'] = 'The home page cannot be the site front page, because it would redirect to itself.';
$string['missingcohort'] = 'Deleted cohort (ID {$a})';
$string['rulepriority'] = 'Rule priority';
$string['rulepriority_desc'] = 'When a user belongs to several mapped cohorts, the first rule in this list that defines a value wins. Each URL is resolved separately, so one cohort can supply the login redirect and another the home page.';
$string['mappinghelp'] = 'The login redirect is applied once, immediately after the user signs in. Leave it empty to fall back to the site wide setting, or enter / to send the user to their home page. The permanent home page replaces the site home page for members of the cohort, so the logo and the Home link lead there instead, while the Dashboard and My courses pages stay reachable. Append ?nohomeredirect=1 to any URL to suspend the custom home page for the rest of your session, which restores the site wide behaviour; combine it with Moodle\'s own redirect=0 to reach the site front page itself.';
