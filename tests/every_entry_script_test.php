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

namespace local_redirectafterlogin;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Holds a rule claimed for every member of a class of files to every member the tree has.
 *
 * A rule such as "every page asks a capability" was held on this fleet by a list of gates, one
 * per member somebody named; the member nobody named was the defect. This test finds the members
 * by glob, so a new page is checked the day it is added; see
 * moodle-dev/docs/security-defect-shapes.md, K6.
 *
 * @package    local_redirectafterlogin
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class every_entry_script_test extends \basic_testcase {
    /** @var string The component under test. */
    private const COMPONENT = 'local_redirectafterlogin';

    /**
     * The rules: a name, the globs that enumerate its members, the regular expression each
     * member must match, and the members exempt from it, each with the reason in a comment.
     */
    private const RULES = [
        // Every page checks a capability: through admin_externalpage_setup() (which asks the
        // capability settings.php gives the page) or require_login() then require_capability().
        'pages_ask_a_capability' => [
            'globs' => ['*.php'],
            'pattern' => '/admin_externalpage_setup\(|require_login\([^;]*;.*require_capability\(/s',
            'exempt' => [
                'version.php', // Not an entry script.
                'settings.php', // Not an entry script.
                'lib.php', // Not an entry script.
            ],
        ],
        // Every state change of a page goes through require_sesskey() or a moodleform, whose
        // get_data() checks the session key itself (lib/formslib.php).
        'pages_check_the_session_key' => [
            'globs' => ['*.php'],
            'pattern' => '/require_sesskey\(\)|->get_data\(\)/',
            'exempt' => [
                'version.php', // Not an entry script.
                'settings.php', // Not an entry script.
                'lib.php', // Not an entry script.
            ],
        ],
    ];

    /**
     * Every (rule, member) pair the tree holds.
     *
     * @return array List of [rule name, path relative to the plugin root].
     */
    public static function members(): array {
        $root = dirname(__DIR__);
        $cases = [];
        foreach (self::RULES as $name => $rule) {
            foreach ($rule['globs'] as $glob) {
                foreach (glob($root . '/' . $glob) as $file) {
                    $relative = substr($file, strlen($root) + 1);
                    if (in_array($relative, $rule['exempt'], true)) {
                        continue;
                    }
                    $cases["{$name}: {$relative}"] = [$name, $relative];
                }
            }
        }
        return $cases;
    }

    /**
     * Each member of each rule's class holds the rule.
     *
     * @param string $name The rule.
     * @param string $relative The member, relative to the plugin root.
     */
    #[DataProvider('members')]
    public function test_every_member_holds_the_rule(string $name, string $relative): void {
        $source = file_get_contents(dirname(__DIR__) . '/' . $relative);
        $this->assertMatchesRegularExpression(
            self::RULES[$name]['pattern'],
            $source,
            "{$relative} does not hold the rule '{$name}'; add the check, or exempt it with the reason."
        );
    }

    /**
     * Every exemption still names a file, so a renamed member cannot keep a stale pass.
     */
    public function test_every_exemption_names_a_file(): void {
        foreach (self::RULES as $name => $rule) {
            foreach ($rule['exempt'] as $relative) {
                $this->assertFileExists(dirname(__DIR__) . '/' . $relative, "Rule '{$name}' exempts a missing file.");
            }
        }
    }
}
