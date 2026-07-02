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
 * Theme callbacks for Ipacsi.
 *
 * @package    theme_ipacsi
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Append SCSS from this theme after Boost’s extra SCSS (see theme_config::get_extra_scss_code()).
 *
 * Edit scss/custom.scss for your overrides. Plain CSS is valid SCSS.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_ipacsi_get_extra_scss($theme) {
    global $CFG;

    $path = $CFG->dirroot . '/theme/ipacsi/scss/custom.scss';
    if (is_readable($path)) {
        return file_get_contents($path);
    }

    return '';
}
