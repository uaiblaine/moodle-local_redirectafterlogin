# Redirect after login (local_redirectafterlogin)

A Moodle local plugin that decides where people land:

- **After login**: a site-wide page, or a page per cohort, that users open once, right after they
  log in. People who were sent to the login page from another page still go back to that page.
- **As their home page**: a page per cohort that replaces the site home page for its members. The
  logo, the "Home" link and the site address lead there; the Dashboard and "My courses" stay
  reachable.
- **Inside linked courses**: a course that links other courses through
  [Subcourse](https://moodle.org/plugins/mod_subcourse) activities can open each linked course at a
  chosen section instead of its course page.

This repository is a fork of
[E-learningTouch/moodle-local_redirectafterlogin](https://github.com/E-learningTouch/moodle-local_redirectafterlogin),
brought to the uaiblaine fleet standard for Moodle 5.3 (see `CHANGELOG.md`).

## Requirements

- Moodle 5.3 (`$plugin->requires = 2026100500`, `$plugin->supported = [503, 503]`).
- No required dependency. The linked course sections need the optional `mod_subcourse` activity;
  without it the course setting is not offered.

## Installation

1. Copy the plugin to `local/redirectafterlogin` (or install the zip from Site administration >
   Plugins > Install plugins).
2. Visit Site administration > Notifications to finish the installation.
3. Review Site administration > Plugins > Local plugins > Redirect after login: redirects are on
   after installation, with no site-wide page after login until you set one.

## Configuration

### Site-wide settings

Site administration > Plugins > Local plugins > Redirect after login:

| Setting | Stored as | Default | What it does |
|---|---|---|---|
| Enable redirects | `local_redirectafterlogin/enableplugin` | on | Turns every redirect of the plugin on or off; the rules are kept. |
| Redirect after login | `local_redirectafterlogin/redirecturl` | empty | The page users land on after login when no cohort rule sets one, such as `/my/courses.php`. Empty: Moodle's own behaviour. |
| Redirect administrators | `local_redirectafterlogin/includeadmin` | off | When off, site administrators are never redirected. |
| Redirect managers | `local_redirectafterlogin/includemanager` | off | When off, people with a role of the manager archetype at site level are never redirected. |

### Cohort rules

Site administration > Plugins > Local plugins > Cohort rules. Each cohort may have one rule with:

- **After login**: where its members land once after login (empty: the site-wide setting; `/`:
  their home page).
  The Dashboard (`/my/`) and "My courses" (`/my/courses.php`) are opened as they are, whatever the
  member's home page. After a login through an OAuth 2 service that began on the front page or the
  Dashboard, the first page opened passes the member on. A page opened from the Moodle App is left
  as it is.
- **Home page**: the page that replaces the site home page for them. The site front page itself
  is refused, because it would redirect to itself.

A user in several cohorts gets each value from the first rule in the priority list that sets it.
Opening the site front page as `/?nohomeredirect=1` suspends the cohort home page for the rest of
the session; `/?nohomeredirect=0` restores it. The parameter is read on the front page only.

Every URL must be a page of this site, entered as a path (`/course/view.php?id=12`) or as a full
address on this site. Off-site addresses are refused when typed and ignored when found in the
database: Moodle's login page itself discards an off-site destination.

When two people change the rules at the same time, the page keeps the first change of a rule and says
which rules it did not save. That includes a new rule for a cohort that got one, or was deleted, while
the page was open, and an edit of a rule somebody deleted. "Linked course sections" does the same for a
section, a linked course or a switch that can no longer be saved.

Changes to the cohort rules are recorded in Site administration > Reports > Config changes, under
the name `cohortrule_<cohort id>`.

### Linked course sections

In a course with Subcourse activities, Course administration > Linked course sections. Enable
"Open linked courses at a section" and choose a section for each linked course. Visitors of a
linked course's main page are then sent to that section. People who can edit the linked course,
and administrators and managers the site settings exempt, still see the course page; a link to a
specific section is followed as it is. The section stays the chosen one when the linked course is
reordered; if it is deleted, visitors see the course page and the form says that the choice is no
longer available. Changing where a linked course opens requires the right
to edit both courses.

## Capabilities

| Capability | Context | Default | What it allows |
|---|---|---|---|
| `local/redirectafterlogin:manage` | System | Manager | Edit the site-wide settings and the cohort rules (`RISK_CONFIG`, `RISK_PERSONAL`). |

The linked course sections page uses core's `moodle/course:update`, in the parent course and in
each linked course whose section is changed.

## Data stored

| Table | What it keeps | How long |
|---|---|---|
| `local_redirectafterlogin_coh` | One rule per cohort: cohort id, the two URLs, the priority. | Until the rule or the cohort is deleted. |
| `local_redirectafterlogin_course` | Per parent course: whether linked courses open at a section. The `sectionnum` column is unused, kept for schema compatibility with upstream. | Until the course is deleted. |
| `local_redirectafterlogin_map` | Per parent and linked course: the section to open (`sectionid`), with the number it had when it was chosen (`sectionnum`, upstream's column). | Until either course is deleted. |

The plugin stores no personal data. A per-user cache (`cohortrules`, an application cache)
holds the rule that applies to each user, derived from cohort membership and site roles, and is
purged when those change, and at the latest after an hour. The `?nohomeredirect` choice, and the
destination of a login until the first page after it, live in the user's session only.
The plugin makes no outbound connection and uses no external service.

## Privacy

The privacy provider declares that the plugin stores no personal data
(`core_privacy\local\metadata\null_provider`).

## Licence

GNU GPL v3 or later; see `LICENSE`. Original work by E-learning Touch'
(https://www.elearningtouch.com), written by Samar Al Khalil and Deepali Gujarathi.
