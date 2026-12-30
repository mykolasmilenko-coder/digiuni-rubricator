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
 * Admin settings.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_digiuni_rubricator',
        get_string('pluginname', 'local_digiuni_rubricator')
    );
    $settings->add(new admin_setting_configtext(
        'local_digiuni_rubricator/expertaccountlifetime',
        get_string('expertaccountlifetime', 'local_digiuni_rubricator'),
        get_string('expertaccountlifetime_desc', 'local_digiuni_rubricator'),
        30,
        PARAM_INT
    ));
    $ADMIN->add('localplugins', $settings);

    $ADMIN->add('localplugins', new admin_externalpage(
        'local_digiuni_rubricator_manage',
        get_string('managecourses', 'local_digiuni_rubricator'),
        new moodle_url('/local/digiuni_rubricator/manage.php'),
        'local/digiuni_rubricator:managecourses'
    ));
}
