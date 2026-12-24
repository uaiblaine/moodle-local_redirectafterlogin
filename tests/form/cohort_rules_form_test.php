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
 * Tests for the cohort rules form.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\form;

use local_redirectafterlogin\local\cohort_rules;
use local_redirectafterlogin\rules;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Server-side validation of the URLs, for the existing rules and the new rows.
 *
 * @package    local_redirectafterlogin
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(cohort_rules_form::class)]
final class cohort_rules_form_test extends \advanced_testcase {
    /**
     * Validate the submitted values of a form with one existing rule (id 7) and one free cohort.
     *
     * @param array $data
     * @return array The errors, keyed by element name.
     */
    private function errors(array $data): array {
        $rule = (object) ['id' => 7, 'cohortid' => 1, 'loginurl' => '/a', 'homeurl' => '/b', 'sortorder' => 0];
        $form = new cohort_rules_form('/local/redirectafterlogin/mapping.php', [
            'rules' => [$rule],
            'cohorts' => [1 => 'One', 2 => 'Two'],
        ]);
        return $form->validation($data, []);
    }

    /**
     * An off-site URL in a new row is refused on that row's element; valid paths are not.
     *
     * @return void
     */
    public function test_new_row_errors(): void {
        $this->resetAfterTest();
        $invalid = get_string('invalidurl', 'local_redirectafterlogin');

        $errors = $this->errors([
            'loginurl' => ['https://evil.example/x', '/my/'],
            'homeurl' => ['/my/', '//evil.example'],
        ]);
        $this->assertSame($invalid, $errors['loginurl[0]']);
        $this->assertSame($invalid, $errors['homeurl[1]']);
        $this->assertArrayNotHasKey('loginurl[1]', $errors);
        $this->assertArrayNotHasKey('homeurl[0]', $errors);
    }

    /**
     * An off-site URL in an existing rule's field is refused on that field.
     *
     * @return void
     */
    public function test_existing_rule_errors(): void {
        $this->resetAfterTest();
        $errors = $this->errors([
            'existing_loginurl_7' => 'https://evil.example/x',
            'existing_homeurl_7' => '/my/',
        ]);
        $this->assertSame(get_string('invalidurl', 'local_redirectafterlogin'), $errors['existing_loginurl_7']);
        $this->assertArrayNotHasKey('existing_homeurl_7', $errors);
    }

    /**
     * The front page as a home page is a loop, and as a login destination is fine.
     *
     * @return void
     */
    public function test_home_url_loop(): void {
        $this->resetAfterTest();
        $errors = $this->errors([
            'existing_loginurl_7' => '/',
            'existing_homeurl_7' => '/',
            'loginurl' => ['/'],
            'homeurl' => ['/index.php'],
        ]);
        $loop = get_string('homeurlloop', 'local_redirectafterlogin');
        $this->assertSame($loop, $errors['existing_homeurl_7']);
        $this->assertSame($loop, $errors['homeurl[0]']);
        $this->assertArrayNotHasKey('existing_loginurl_7', $errors);
        $this->assertArrayNotHasKey('loginurl[0]', $errors);
    }

    /**
     * Valid paths and empty fields give no error, and the form uses the same gate as rules.
     *
     * @return void
     */
    public function test_valid_values_give_no_error(): void {
        $this->resetAfterTest();
        $errors = $this->errors([
            'existing_loginurl_7' => '/course/view.php?id=2',
            'existing_homeurl_7' => '',
            'loginurl' => ['', '/my/'],
            'homeurl' => ['/course/index.php', ''],
        ]);
        $this->assertSame([], $errors);
        $this->assertNotNull(rules::url_error('loginurl', 'javascript:alert(1)'));
    }

    /**
     * What the form showed first survives its being shown again, though the stored rule has changed by then.
     *
     * @return void
     */
    public function test_the_urls_first_shown_are_kept_when_the_form_is_shown_again(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $rule = (object) ['id' => 7, 'cohortid' => 1, 'loginurl' => null, 'homeurl' => '/newer', 'sortorder' => 0];
        $form = function () use ($rule): cohort_rules_form {
            return new cohort_rules_form('/local/redirectafterlogin/mapping.php', [
                'rules' => [$rule],
                'cohorts' => [1 => 'One'],
            ]);
        };

        // The first time, the stored values.
        $this->assertMatchesRegularExpression(
            '~<input[^>]*name="shown_existing_homeurl_7"[^>]*value="/newer"~',
            $form()->render()
        );

        // Posted back by a page opened before the change, with an error that shows the form again.
        cohort_rules_form::mock_submit([
            'existing_loginurl_7' => 'https://evil.example/x',
            'existing_homeurl_7' => '/older',
            'shown_existing_loginurl_7' => '',
            'shown_existing_homeurl_7' => '/older',
        ]);
        $again = $form();
        $this->assertNull($again->get_data(), 'Precondition: the form is refused.');
        $this->assertMatchesRegularExpression(
            '~<input[^>]*name="shown_existing_homeurl_7"[^>]*value="/older"~',
            $again->render()
        );

        // And corrected: the write layer is told what was shown.
        cohort_rules_form::mock_submit([
            'existing_loginurl_7' => '/x',
            'existing_homeurl_7' => '/older',
            'shown_existing_loginurl_7' => '',
            'shown_existing_homeurl_7' => '/older',
        ]);
        $this->assertSame(['', '/older'], cohort_rules_form::shown_urls($form()->get_data(), 7));
    }

    /**
     * Post a page that showed some rules, and save it over the rules stored now, as mapping.php does.
     *
     * @param array $shown The rule records the page showed.
     * @param array $changes Posted values that differ from what the page showed.
     * @return array What {@see cohort_rules_form::save()} answers.
     */
    private function post_and_save(array $shown, array $changes): array {
        $post = [];
        foreach ($shown as $rule) {
            $post[cohort_rules_form::field_name('cohortid', (int) $rule->id)] = $rule->cohortid;
            foreach (['loginurl', 'homeurl'] as $field) {
                $name = cohort_rules_form::field_name($field, (int) $rule->id);
                $post[$name] = $post['shown_' . $name] = (string) $rule->$field;
            }
        }
        cohort_rules_form::mock_submit($changes + $post);

        $cohorts = cohort_rules::visible_cohorts();
        $form = new cohort_rules_form('/local/redirectafterlogin/mapping.php', [
            'rules' => array_filter(rules::get_all(), fn($rule) => cohort_rules::can_edit($rule, $cohorts)),
            'cohorts' => $cohorts,
        ]);
        $data = $form->get_data();
        $this->assertNotNull($data, 'Precondition: the form is accepted.');
        return $form->save($data);
    }

    /**
     * The URLs stored for a cohort.
     *
     * @param int $cohortid
     * @return array|null The login URL and the home URL, or null without a rule.
     */
    private function stored(int $cohortid): ?array {
        $rule = array_column(rules::get_all(), null, 'cohortid')[$cohortid] ?? null;
        return $rule ? [$rule->loginurl, $rule->homeurl] : null;
    }

    /**
     * A new rule for a cohort that got one, or was deleted, while the page was open is reported; the other rows are saved.
     *
     * @return void
     */
    public function test_a_new_rule_that_was_not_added_is_reported(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$taken, $free, $deleted] = array_map(fn() => (int) $this->getDataGenerator()->create_cohort()->id, range(1, 3));
        cohort_rules::add($taken, '/first', null);
        cohort_delete_cohort($DB->get_record('cohort', ['id' => $deleted], '*', MUST_EXIST));

        $this->assertSame([$taken, $deleted], $this->post_and_save([], [
            'mapping_repeats' => 3,
            'cohortid' => [$taken, $free, $deleted],
            'loginurl' => ['/second', '/free', ''],
            'homeurl' => ['', '', '/gone'],
        ]));
        $this->assertSame(['/first', null], $this->stored($taken));
        $this->assertSame(['/free', null], $this->stored($free), 'Control: a row that can be added is.');

        // No cohort is left without a rule: the form has no rows for new rules at all.
        $this->assertSame([$taken], $this->post_and_save([], [
            'mapping_repeats' => 1,
            'cohortid' => [$taken],
            'loginurl' => ['/second'],
            'homeurl' => [''],
        ]));
        $this->assertSame(['/first', null], $this->stored($taken));

        // A row without a URL asks for nothing.
        $this->assertSame([], $this->post_and_save([], [
            'mapping_repeats' => 1,
            'cohortid' => [$taken],
            'loginurl' => [' '],
            'homeurl' => [''],
        ]));
    }

    /**
     * The same form sent twice is not a clash: the rule is stored as typed.
     *
     * @return void
     */
    public function test_a_new_rule_sent_twice_is_not_reported(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $cohortid = (int) $this->getDataGenerator()->create_cohort()->id;
        $row = ['mapping_repeats' => 1, 'cohortid' => [$cohortid], 'loginurl' => ['/x'], 'homeurl' => ['/y']];

        $this->assertSame([], $this->post_and_save([], $row));
        $this->assertSame(['/x', '/y'], $this->stored($cohortid));
        $this->assertSame([], $this->post_and_save([], $row));
        $this->assertSame([$cohortid], $this->post_and_save([], ['homeurl' => ['/z']] + $row), 'Control: another URL is.');
        $this->assertSame(['/x', '/y'], $this->stored($cohortid));
    }

    /**
     * An edit of a rule somebody deleted while the page was open is reported; one the user left as shown is not.
     *
     * @return void
     */
    public function test_an_edit_of_a_deleted_rule_is_reported(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$edited, $untouched, $kept] = array_map(fn() => (int) $this->getDataGenerator()->create_cohort()->id, range(1, 3));
        foreach ([$edited, $untouched, $kept] as $cohortid) {
            cohort_rules::add($cohortid, '/old', null);
        }
        $shown = array_column(rules::get_all(), null, 'cohortid');
        cohort_rules::delete((int) $shown[$edited]->id);
        cohort_rules::delete((int) $shown[$untouched]->id);

        $this->assertSame([$edited], $this->post_and_save($shown, [
            cohort_rules_form::field_name('loginurl', (int) $shown[$edited]->id) => '/new',
            cohort_rules_form::field_name('loginurl', (int) $shown[$kept]->id) => '/new',
        ]));
        $this->assertNull($this->stored($edited));
        $this->assertSame(['/new', null], $this->stored($kept), 'Control: the edit of a rule still there is saved.');

        // Clearing a rule that is gone leaves nothing undone.
        $this->assertSame([], $this->post_and_save([$shown[$edited]], [
            cohort_rules_form::field_name('loginurl', (int) $shown[$edited]->id) => '',
        ]));
    }

    /**
     * The form carries the cohort of each rule it shows, to name it once the rule is gone.
     *
     * @return void
     */
    public function test_the_cohort_of_a_shown_rule_is_posted(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $cohortid = (int) $this->getDataGenerator()->create_cohort()->id;
        $ruleid = cohort_rules::add($cohortid, '/x', null);
        $form = new cohort_rules_form('/local/redirectafterlogin/mapping.php', [
            'rules' => rules::get_all(),
            'cohorts' => cohort_rules::visible_cohorts(),
        ]);
        $this->assertMatchesRegularExpression(
            '~<input[^>]*name="existing_cohortid_' . $ruleid . '"[^>]*value="' . $cohortid . '"~',
            $form->render()
        );
    }

    /**
     * A rule of a cohort hidden from the user reads the same whatever URL is guessed, and is never written.
     *
     * @return void
     */
    public function test_a_hidden_rule_answers_every_guess_alike(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $category = $generator->create_category();
        $hidden = (int) $generator->create_cohort(['contextid' => \context_coursecat::instance($category->id)->id])->id;
        $visible = (int) $generator->create_cohort()->id;
        $hiddenrule = cohort_rules::add($hidden, '/secret', null);
        cohort_rules::add($visible, '/secret', null);

        $user = $generator->create_user();
        $roleid = $generator->create_role();
        assign_capability('moodle/cohort:view', CAP_ALLOW, $roleid, SYSCONTEXTID);
        assign_capability('moodle/cohort:view', CAP_PROHIBIT, $roleid, \context_coursecat::instance($category->id)->id);
        role_assign($roleid, $user->id, SYSCONTEXTID);
        $this->setUser($user);
        $this->assertSame([$visible], array_keys(cohort_rules::visible_cohorts()), 'Precondition.');

        $row = fn(int $cohortid, string $url): array => [
            'mapping_repeats' => 1, 'cohortid' => [$cohortid], 'loginurl' => [$url], 'homeurl' => [''],
        ];
        $this->assertSame([$hidden], $this->post_and_save([], $row($hidden, '/secret')));
        $this->assertSame([$hidden], $this->post_and_save([], $row($hidden, '/guess')));
        $this->assertSame([], $this->post_and_save([], $row($visible, '/secret')), 'Control: a visible rule is compared.');

        $shown = (object) ['id' => $hiddenrule, 'cohortid' => $hidden, 'loginurl' => '/was', 'homeurl' => null];
        $name = cohort_rules_form::field_name('loginurl', $hiddenrule);
        $this->assertSame([$hidden], $this->post_and_save([$shown], [$name => '/secret']));
        $this->assertSame([$hidden], $this->post_and_save([$shown], [$name => '/guess']));
        $this->assertSame(['/secret', null], $this->stored($hidden));
    }
}
