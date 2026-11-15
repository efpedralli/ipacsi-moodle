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

namespace local_videoprogress;

use core\hook\output\before_standard_top_of_body_html_generation;
use moodle_url;

/**
 * Hook callbacks for local_videoprogress.
 *
 * @package   local_videoprogress
 * @copyright 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Loads skip buttons for every visitor and the progress tracker for logged users.
     *
     * @param before_standard_top_of_body_html_generation $hook
     * @return void
     */
    public static function before_standard_top_of_body_html_generation(before_standard_top_of_body_html_generation $hook): void {
        global $PAGE;

        $PAGE->requires->js(new moodle_url('/local/videoprogress/skipbuttons.js'));

        if (!isloggedin() || isguestuser()) {
            return;
        }

        $PAGE->requires->js(new moodle_url('/local/videoprogress/tracker.js'));
    }
}
