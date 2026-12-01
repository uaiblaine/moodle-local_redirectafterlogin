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
 * Admin setting holding the site-wide login destination.
 *
 * @package     local_redirectafterlogin
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_redirectafterlogin\admin;

use local_redirectafterlogin\rules;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * A text setting that accepts only a page of this site, as the cohort rules form does.
 *
 * @package     local_redirectafterlogin
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_loginurl extends \admin_setting_configtext {
    /**
     * Refuse a URL that is not a page of this site.
     *
     * @param string $data
     * @return true|string True when valid, else the error message.
     */
    public function validate($data) {
        $error = rules::url_error('loginurl', (string) $data);
        return $error ?? true;
    }
}
