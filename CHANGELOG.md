# Changelog

## [Unreleased]

The fixes of the second audit (RAL-1 to RAL-5), as 1.2.0+uai.4 (2026122401), with two upgrade steps.

### Upgrade notes

- `/my/` and `/my/courses.php` now work as a page after login. A cohort rule or a site-wide setting
  that holds one of them had no effect until now, and starts to send people there.
- The site-wide page after login is empty by default. A stored `/my/`, the old default, had no effect
  and is emptied by the upgrade, so nobody's landing page changes; set it again to send everybody to
  the Dashboard.
- `local_redirectafterlogin_map` gains the column `sectionid`, filled with the section that has the
  stored number today. A mapping that had already drifted to another section keeps that one: check it in
  the course's "Linked course sections".

### Changed

- Release zips and GitHub downloads now carry `lang/pt_br`, with every other language in the
  repository: many sites install straight from GitHub. The package for the Moodle plugins
  directory stays English-only and is built apart.

### Fixed

- RAL-1: `/my/` and `/my/courses.php`, the example both help texts give, were replaced by the user's
  home page after login.
- RAL-2: the page after login was skipped after an OAuth 2 login that began on the front page or the
  Dashboard, and stayed in the session, where a later self-enrolment ended on it. The first page after
  the login now passes the user on. A page opened from the Moodle App is no longer given a destination
  that nothing reads.
- RAL-3: a cohort or role change made through a web service cleared the cached rule before the change
  was committed, so another request could store the old rule again until the next login. The caches are
  cleared after the commit, and an entry lives an hour at most.
- RAL-4: saving the cohort rules, or a course's linked sections, wrote back everything the page had
  shown, undoing a change somebody else had made meanwhile. What the user did not change is left alone,
  and a clash is reported and not saved. So is what can no longer be saved at all, which used to be
  dropped under "Changes saved": a new rule for a cohort that got one or was deleted, an edit of a
  deleted rule, a section or a linked course that is gone, and a switch the user may not change any more.
- RAL-5: a linked course opened at a section number, so reordering it sent visitors to another section.
  The section chosen is now stored by id. When it is deleted, visitors see the course page and the
  form says so.
- Two follow-ups of the third review, with no security effect: the loop check of
  `/course/section.php` ignores an `id` sent as an array, as `course/view.php`'s already did; and
  `section_redirect::can_switch()` does not query `{subcourse}` when mod_subcourse is not
  installed, like `linked_courses()` and `forget_unlinked()`.

## [2026120103] - 2026-12-01 (fork 1.2.0+uai.3)

External security review, third round (revalidation of 2026120102).

### Fixed

- NEW-01: a teacher whose enrolment in a linked course is suspended or ended, in a course open to
  password-less guest access, could still map it: `can_access_course()` grants temporary guest
  access there. `section_redirect::can_edit_course()` now asks `is_viewing()` or an active
  enrolment, and the course's visibility.
- NEW-02: `can_switch()` counts only the mappings that can apply (a live activity, an existing
  course): an activity in the recycle bin no longer freezes the switch, and a row naming a
  deleted course no longer breaks the page.
- NEW-03: `cohort_rules::move()` checks the moved rule as well as its neighbour.
- NEW-04: the help and README say `?nohomeredirect` works on the front page only; the name of a
  linked course in a hidden category is masked; a rule the user may not change is exported
  without its id and delete link; `course/view.php?id=` arrays are ignored.

## [2026120102] - 2026-12-01 (fork 1.2.0+uai.2)

External security review, second round.

### Fixed

- SEC-01: the switch "Open linked courses at a section" changes only for a user who may map
  every linked course the parent has a mapping for (the form freezes it otherwise), and `save()`
  checks the parent itself. Deleting a subcourse activity deletes the mapping it backed, so a new
  activity linking the same course does not revive it; so does pointing the activity at another
  course, and an upgrade step removes the mappings left by earlier deletions. Activities in the
  recycle bin link nothing.
- SEC-02: "Redirect administrators" is on the settings page of site administrators only, so a
  manager cannot subject administrators to redirects.
- SEC-03: home page loops through `course/view.php?name=`/`idnumber=` of the site course and
  through slash arguments (`/my/courses.php/x`) are refused; the write layer drops a looping home
  page as well as the form.
- SEC-04: system cohorts are listed only to holders of `moodle/cohort:view` or `:manage` at system
  level; rules of cohorts hidden from the user are shown masked and cannot be edited, deleted or
  swapped with.
- SEC-05: `?nohomeredirect` is read on the front page only; the home page override is skipped on
  AJAX and web service requests.
- SEC-06: `course_settings.php` logs in before looking up the course, refuses where mod_subcourse
  is missing, masks the names of linked courses the user cannot list, and offers hidden sections
  only to holders of `moodle/course:viewhiddensections`.
- SEC-07: a guest login gets no login destination.
- SEC-08: reordering cohort rules and saving the linked course sections are written to the config
  log (`cohortrule_order`, `sectionredirect_<course id>`).
- SEC-09: a URL that core's cleaning changes is refused instead of returned as it came.
- SEC-10: the 2026091001 migration skips legacy values the column cannot hold; a `sectionid`
  link to a course page is followed; two new rules for one cohort are refused in the form.

Refuted, with the reason in the pull request: renaming the admin directory (`$CFG->admin` is
deprecated on 5.x and moodle-cs refuses it), pinning the fleet's own workflow by SHA (no secret),
`MOODLE_INTERNAL` in function-only files (the fleet sniff forbids it), double escaping of cohort
names in the select (QuickForm prints option text as given), and the observer on CLI (an
in-memory `$CFG` change there has no effect).

## [2026120100] - 2026-12-01 (fork 1.2.0+uai.1)

First release of the uaiblaine fork, branch `MOODLE_503_STABLE`. `main` keeps mirroring upstream.

### Changed

- Moodle 5.3 only (`requires = 2026100500`, `supported = [503, 503]`). The legacy
  `local_redirectafterlogin_after_config()` callback and the code that created the "Local plugins"
  admin category are gone: 5.3 has the `after_config` hook and creates the category itself.
- Every URL (cohort rules, the site-wide "Redirect after login") must be a page of this site, typed
  as a path or a full address on this site, and is stored as its path. Off-site addresses were
  accepted before but Moodle's login page drops them anyway (`core_login_get_return_url()`);
  `https://<site host>.example.org/` passed that check and is now refused. A stored value that is
  not a local page (the 2026091001 upgrade copied the old JSON setting unchecked) is ignored.
- The manager exemption reads roles of the manager archetype assigned at site level, instead of
  the role with id 1.
- Linked course sections: changing where a linked course opens needs `moodle/course:update` in
  that course too, and an active way into both courses (a role kept after the enrolment was
  suspended or ended no longer counts); the redirect only follows a mapping while a Subcourse activity of the parent
  still links the course; people who can edit the linked course, hidden sections and course
  formats without sections are never redirected (the last one looped). The settings page and its
  menu entry are offered only where mod_subcourse is installed, and the hard-coded English
  section labels are strings.
- The cohort rules page moves and deletes rules by POST with the session key in the body; a
  deletion asks for confirmation first. Rule changes are written to the config log as
  `cohortrule_<cohort id>`.
- Code moved out of the entry scripts: `classes/form/`, `classes/local/cohort_rules.php`,
  `classes/local/section_redirect.php`, `classes/output/rule_priority.php` and the
  `rule_priority` template (no `html_writer`).
- Strings rewritten in sentence case with help texts; `lang/pt_br` added; `lang/fr` kept in step.
- Fleet tooling: CI workflow, readiness tests, `LICENSE`/`COPYING.txt`, `.gitattributes`.
  Upstream's French `DOCS.md` and `TECHNICAL.md` are replaced by `README.md`.

### Fixed

- Stored XSS on the cohort rules page: the URLs were printed unescaped in the priority table, so a
  holder of `local/redirectafterlogin:manage` (managers by default, no `RISK_XSS`) could run a
  script in an administrator's browser.
- After a cohort is deleted, its rule is deleted and every cached rule is purged (core deletes the
  memberships without `cohort_member_removed` events). Role assignments at site level, role
  definition changes, user deletion and course deletion keep the cache and the course tables in
  step.
- An administrator in a cohort with a home page, with "Redirect administrators" on, saw and could
  save the cohort's page as the site's default home page: the override no longer applies on
  `/admin/` pages.
- Home pages that loop are refused when saved and ignored when used: every spelling of the front
  page (`/index.php/x`, percent-encoded forms), the site course and its sections, and the
  Dashboard or "My courses" while the site disables them. Dot segments are refused.
- The `cachedef_cohortrules` string was missing.

## Upstream history (E-learning Touch')

- **2026100600**: version bump.
- **2026091001**: per-cohort permanent home page (`after_config` hook overriding
  `$CFG->defaulthomepage` in memory); cohort rules moved from the `cohortmappings` JSON setting
  to the `local_redirectafterlogin_coh` table with a login URL, a home URL and a priority; the
  `cohortrules` cache; the `?nohomeredirect` escape; `sesskey` on the delete and reorder actions.
- **2026072001**: upgrade step recreating the course tables missing after a partial restore.
- **2026072000**: version bump.
- **2025040307**: capability `local/redirectafterlogin:manage`, given to managers; the cohort
  page became an admin external page.
- **2025040306**: site-wide redirect after login, cohort redirects, administrator and manager
  exemptions, section redirect of Subcourse-linked courses, null privacy provider.
- **2025040305**: course tables, login observer, `before_http_headers` hook.
