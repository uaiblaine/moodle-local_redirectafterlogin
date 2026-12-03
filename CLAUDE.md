# Claude instructions for `local_redirectafterlogin`

Fleet-wide standards live in `~/dev/CLAUDE.md`; this file keeps only what is true for this plugin.

Plugin context: a Moodle **local** plugin ("Redirect after login"), a **fork of
E-learningTouch/moodle-local_redirectafterlogin**. It sets `$SESSION->wantsurl` after login (site-wide
URL or per-cohort rule), overrides `$CFG->defaulthomepage` per request for cohorts with a home page
(after_config hook), and sends visitors of a course linked by a mod_subcourse activity to a chosen
section (before_http_headers hook). Own tables `local_redirectafterlogin_coh`, `_course`, `_map`;
no personal data (null privacy provider). Supports Moodle **5.3 only** (`$plugin->requires =
2026100500`, `$plugin->supported = [503, 503]`). Mounted on m503, m503b and the mini cluster at
`local/redirectafterlogin` (`plugins.conf` line `auto`).

## Fork rules

- Branches: `MOODLE_503_STABLE` is where work lands (meant to be the default branch); `main` is a
  fast-forward mirror of `upstream/main` and never carries fork commits. Remotes: `origin` =
  uaiblaine, `upstream` = E-learningTouch.
- **Version numbers keep upstream's scheme** (`YYYYMMDDXX` of the day): a fork bump takes the day's
  date above upstream's last number, so an upstream merge never lands below an applied savepoint.
  On a `version.php` conflict keep the higher number and the fork's `requires`/`supported`;
  `$plugin->release` is upstream's plus `+uai.<n>`.
- Sync: `git merge upstream/main` on a `sync/upstream-<date>` branch. Upstream rewrites whole
  files ("Add files via upload"), so expect conflicts in every touched file: port the upstream
  change onto the fork's structure (`classes/local/`, `classes/form/`, templates), never take
  upstream's version of an entry script. Upstream's `DOCS.md`/`TECHNICAL.md` (French) are deleted
  in the fork; fork changes go to `CHANGELOG.md`, in English, upstream entries summarised under
  "Upstream history".
- `lang/en`, `lang/pt_br` and `lang/fr` move in lockstep and sorted; `pt_br` and `fr` ship (never
  export-ignored); the plugins directory package is built English-only on request.

## Agent orchestration budget (fleet rule, repeated here on purpose)

Section 6 of `~/dev/CLAUDE.md` is the authority. Every subagent gets the model and effort of its
role from its `fleet-*` agent definition, never the session model: `fleet-sweeper` (haiku,
mechanical), `fleet-checker` (haiku, checklists), `fleet-reader` (sonnet, readers),
`fleet-verifier` (sonnet high, refuters), `fleet-fixer` (sonnet, scoped implementation),
`fleet-implementer` (opus high, open design), `fleet-synthesist` (opus high, consolidation). No
long command inside a subagent: `mdl ci --matrix`, `mdl mutate` and Behat run from the main
session in a background command. Workflows only on the user's opt-in, under 10 agents.

## Commands

```sh
mdl ci moodle-local_redirectafterlogin --branch MOODLE_503_STABLE   # one leg
mdl ci moodle-local_redirectafterlogin --matrix --behat             # tier-3 gate
mdl phpunit m503b local_redirectafterlogin
mdl behat m503b @local_redirectafterlogin
```

`.mdl-ci.yml` installs `moodle-mod_subcourse` in the local gate: the section redirect tests skip on
GitHub, where mod_subcourse is absent.

## Code layout

```
classes/rules.php                  who gets which URL; normalise_local_url() and url_error() are the
                                   one URL rule every door calls (form, admin setting, observer, hook)
classes/local/cohort_rules.php     every write to the cohort rules (+ cache purge, config log)
classes/local/section_redirect.php linked course sections: can_map(), save(), target()
classes/hook_callbacks.php         after_config (home page), before_http_headers (section redirect)
classes/observer.php               login redirect; cache and table upkeep on core events
classes/form/, classes/output/, templates/rule_priority.mustache
mapping.php, course_settings.php   thin entry scripts
```

## Architecture gotchas

- The home page works by setting `$CFG->defaulthomepage` to a path in memory: core's
  `get_home_page()` then reports `HOMEPAGE_URL` (lib/moodlelib.php `get_default_home_page_url()`,
  same test as `rules::normalise_local_url()`). `index.php` redirects `HOMEPAGE_URL` whatever its
  parameters, so every spelling of the front page is refused as a home page, and `/?nohomeredirect=1`
  is the only way back to the front page. The parameter is read on the front page only (SEC-05):
  read anywhere, a link or an embedded image could flip it by GET.
- `can_edit_course()` never uses `can_access_course()`: in a course open to guests it grants temporary
  guest access and readmits a teacher whose enrolment is suspended (NEW-01). Use `is_viewing()` or
  `is_enrolled(..., true)`.
- Never override on `/admin/` pages: admin/classes/setting.php reads `$CFG->defaulthomepage` to show
  and save the site setting.
- Core's login page drops a `wantsurl` that does not start with `$CFG->wwwroot`
  (`core_login_get_return_url()`): off-site login URLs never worked through it, and a host-prefix
  trick passed it, hence local paths only.
- The `cohortrules` cache holds the URLs AND the manager flag per user; anything that changes
  cohort membership, system role assignments or role definitions must purge it. Core deletes
  memberships without events on cohort deletion, user deletion and privacy deletion.
- The section redirect changes what every visitor of the LINKED course sees: writes need
  `moodle/course:update` in both courses (`section_redirect::can_map()`), and `target()` re-checks
  the subcourse link, the section's visibility and that the format uses sections (section.php sends
  a sectionless format back to view.php: a loop).
- `local_redirectafterlogin_course.sectionnum` is unused; kept so the schema matches upstream's.
