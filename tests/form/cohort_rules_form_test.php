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
}
