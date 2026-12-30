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
 * Workflow POST actions.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login();
if (isguestuser()) {
    redirect(get_login_url());
}

$action = required_param('action', PARAM_ALPHA);
$courseid = required_param('courseid', PARAM_INT);
$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($course->id);

require_sesskey();

$cardurl = new moodle_url('/local/digiuni_rubricator/card.php', ['id' => $course->id]);
$courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
$assignurl = new moodle_url('/local/digiuni_rubricator/assign.php', ['id' => $course->id]);
$assignshownurl = new moodle_url('/local/digiuni_rubricator/assign.php', ['id' => $course->id, 'shown' => 1]);
$manageractions = [
    'assignauthor',
    'approvemetadata',
    'rejectmetadata',
    'rejectexpertise',
    'generateexperts',
    'resetpassword',
    'recreateexpert',
];
$ismanageraction = in_array($action, $manageractions, true);

if ($ismanageraction) {
    require_capability('local/digiuni_rubricator:managecourses', $context);
}

$reason = trim(optional_param('reason', '', PARAM_TEXT));

try {
    switch ($action) {
        case 'assignauthor':
            $authorid = required_param('authorid', PARAM_INT);
            $removeediting = optional_param('removeediting', 0, PARAM_BOOL);
            \local_digiuni_rubricator\workflow::assign_author($course->id, $authorid, (int) $USER->id, (bool) $removeediting);
            redirect($cardurl, get_string('authorassigned', 'local_digiuni_rubricator'), null,
                \core\output\notification::NOTIFY_SUCCESS);

        case 'approvemetadata':
            \local_digiuni_rubricator\workflow::approve_metadata($course->id, (int) $USER->id);
            redirect($cardurl, get_string('metadataapprovedmsg', 'local_digiuni_rubricator'), null,
                \core\output\notification::NOTIFY_SUCCESS);

        case 'rejectmetadata':
            \local_digiuni_rubricator\workflow::reject_metadata($course->id, (int) $USER->id, $reason);
            redirect($cardurl, get_string('metadatarejectedmsg', 'local_digiuni_rubricator'), null,
                \core\output\notification::NOTIFY_SUCCESS);

        case 'submitexpertise':
            \local_digiuni_rubricator\workflow::submit_expertise($course->id, (int) $USER->id);
            redirect($courseurl, get_string('expertsubmitted', 'local_digiuni_rubricator'), null,
                \core\output\notification::NOTIFY_SUCCESS);

        case 'rejectexpertise':
            \local_digiuni_rubricator\workflow::reject_expertise($course->id, (int) $USER->id, $reason);
            redirect($cardurl, get_string('expertiserejected', 'local_digiuni_rubricator'), null,
                \core\output\notification::NOTIFY_SUCCESS);

        case 'generateexperts':
            $credentials = \local_digiuni_rubricator\expert_account_manager::generate_experts(
                $course->id,
                (int) $USER->id
            );
            \local_digiuni_rubricator\expert_account_manager::store_credentials($course->id, $credentials);
            redirect($assignshownurl);

        case 'resetpassword':
            $slot = required_param('slot', PARAM_INT);
            $credential = \local_digiuni_rubricator\expert_account_manager::reset_password(
                $course->id,
                $slot,
                (int) $USER->id
            );
            \local_digiuni_rubricator\expert_account_manager::store_credentials($course->id, [$credential]);
            redirect($assignshownurl);

        case 'recreateexpert':
            $slot = required_param('slot', PARAM_INT);
            $credential = \local_digiuni_rubricator\expert_account_manager::recreate_expert(
                $course->id,
                $slot,
                (int) $USER->id
            );
            \local_digiuni_rubricator\expert_account_manager::store_credentials($course->id, [$credential]);
            redirect($assignshownurl);

        default:
            throw new \moodle_exception('invalidaction', 'local_digiuni_rubricator');
    }
} catch (\moodle_exception $e) {
    $target = $cardurl;
    if ($action === 'submitexpertise') {
        $target = $courseurl;
    } else if (in_array($action, ['generateexperts', 'resetpassword', 'recreateexpert'], true)) {
        $target = $assignurl;
    }
    redirect($target, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
}
