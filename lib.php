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
 * Local plugin library callbacks.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Adds management and expert assignment links to the global navigation.
 *
 * @param global_navigation $navigation Navigation tree.
 */
function local_digiuni_rubricator_extend_navigation(global_navigation $navigation): void {
    global $DB, $USER;

    if (!isloggedin() || isguestuser()) {
        return;
    }

    if (has_capability('local/digiuni_rubricator:managecourses', context_system::instance())) {
        $navigation->add(
            get_string('managecourses', 'local_digiuni_rubricator'),
            new moodle_url('/local/digiuni_rubricator/manage.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_digiuni_rubricator_manage'
        );
    }

    try {
        $hasexpertassignments = $DB->record_exists('local_digiuni_rubr_expert', ['userid' => (int) $USER->id]);
    } catch (\dml_read_exception $e) {
        $hasexpertassignments = false;
    }

    if ($hasexpertassignments) {
        $navigation->add(
            get_string('myassignments', 'local_digiuni_rubricator'),
            new moodle_url('/local/digiuni_rubricator/my.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_digiuni_rubricator_my'
        );
    }
}
