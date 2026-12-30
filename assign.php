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
 * Generate and manage anonymous expert accounts.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$shown = optional_param('shown', 0, PARAM_BOOL);

require_login();
if (isguestuser()) {
    redirect(get_login_url());
}

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($course->id);
require_capability('local/digiuni_rubricator:managecourses', $context);

$cardurl = new moodle_url('/local/digiuni_rubricator/card.php', ['id' => $course->id]);
$record = \local_digiuni_rubricator\workflow::get_record($course->id);
if (!$record || !in_array($record->status, [
    \local_digiuni_rubricator\workflow::STATUS_READY_FOR_EXPERTS,
    \local_digiuni_rubricator\workflow::STATUS_IN_REVIEW,
    \local_digiuni_rubricator\workflow::STATUS_REVIEWED,
], true)) {
    redirect($cardurl, get_string('invalidstatus', 'local_digiuni_rubricator'), null, \core\output\notification::NOTIFY_ERROR);
}

$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_url('/local/digiuni_rubricator/assign.php', ['id' => $course->id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('expertaccountsheading', 'local_digiuni_rubricator'));
$PAGE->set_heading(get_string('expertaccountsheading', 'local_digiuni_rubricator'));
$PAGE->navbar->add(get_string('managecourses', 'local_digiuni_rubricator'),
    new moodle_url('/local/digiuni_rubricator/manage.php'));
$PAGE->navbar->add(format_string($course->fullname));

header('Cache-Control: no-store, no-cache, must-revalidate');

$credentials = \local_digiuni_rubricator\expert_account_manager::consume_credentials($course->id);
$accounts = \local_digiuni_rubricator\expert_account_manager::get_accounts($course->id);
$assignedids = \local_digiuni_rubricator\expert_manager::get_assigned_ids($course->id);
$progress = \local_digiuni_rubricator\expert_manager::get_progress($course->id);
$progressbyuser = [];
foreach ($progress['experts'] as $expert) {
    $progressbyuser[(int) $expert['userid']] = $expert;
}
$lifetime = \local_digiuni_rubricator\expert_account_manager::get_lifetime_seconds();
$isready = $record->status === \local_digiuni_rubricator\workflow::STATUS_READY_FOR_EXPERTS;
$isinreview = $record->status === \local_digiuni_rubricator\workflow::STATUS_IN_REVIEW;
$isreviewed = $record->status === \local_digiuni_rubricator\workflow::STATUS_REVIEWED;

$accountrows = [];
foreach ($accounts as $account) {
    $userid = (int) $account->userid;
    $expert = $progressbyuser[$userid] ?? null;
    $blocked = !empty($account->timesuspended) || !empty($account->suspended) || !empty($account->deleted);
    if (!$expert) {
        $progresslabel = get_string('notstarted', 'local_digiuni_rubricator');
    } else if ($expert['complete']) {
        $progresslabel = get_string('complete', 'local_digiuni_rubricator');
    } else if ($expert['started']) {
        $progresslabel = get_string('partial', 'local_digiuni_rubricator');
    } else {
        $progresslabel = get_string('notstarted', 'local_digiuni_rubricator');
    }
    $score = ($expert && $expert['score'] !== null)
        ? $expert['score'] . ' / ' . $expert['max']
        : '—';

    $accountrows[] = [
        'slot' => (int) $account->slot,
        'fullname' => fullname($account),
        'username' => $account->username,
        'active' => !$blocked,
        'statuslabel' => $blocked
            ? get_string('expertaccount_blocked', 'local_digiuni_rubricator')
            : get_string('expertaccount_active', 'local_digiuni_rubricator'),
        'statusclass' => $blocked ? 'text-bg-danger' : 'text-bg-success',
        'created' => userdate((int) $account->timecreated),
        'expires' => userdate((int) $account->timecreated + $lifetime),
        'lastaccess' => !empty($account->lastaccess)
            ? userdate((int) $account->lastaccess)
            : get_string('expertaccount_never', 'local_digiuni_rubricator'),
        'progress' => $progresslabel,
        'score' => $score,
        'show_reset' => $isinreview && !$blocked,
        'show_recreate' => $isinreview,
        'courseid' => (int) $course->id,
        'sesskey' => sesskey(),
    ];
}

$can_generate = $isready && empty($accounts) && empty($assignedids);
$has_legacy = empty($accounts) && !empty($assignedids);

$templatecontext = [
    'courseid' => (int) $course->id,
    'coursename' => format_string($course->fullname),
    'status' => \local_digiuni_rubricator\workflow::get_status_label($record->status),
    'help' => get_string('expertaccounts_help', 'local_digiuni_rubricator',
        \local_digiuni_rubricator\expert_account_manager::get_lifetime_days()),
    'sesskey' => sesskey(),
    'can_generate' => $can_generate,
    'has_legacy' => $has_legacy,
    'has_accounts' => !empty($accountrows),
    'accountrows' => $accountrows,
    'can_manage' => $isinreview && !empty($accountrows),
    'is_reviewed' => $isreviewed,
    'has_credentials' => !empty($credentials),
    'credentials' => array_values($credentials),
    'show_credentials_gone' => $shown && empty($credentials),
    'lbl_accountsheading' => get_string('expertaccountsheading', 'local_digiuni_rubricator'),
    'lbl_course' => get_string('course', 'local_digiuni_rubricator'),
    'lbl_status' => get_string('status', 'local_digiuni_rubricator'),
    'lbl_generateexperts' => get_string('generateexperts', 'local_digiuni_rubricator'),
    'lbl_generate_confirm' => get_string('generateexperts_confirm', 'local_digiuni_rubricator'),
    'lbl_legacywarning' => get_string('legacyexpertswarning', 'local_digiuni_rubricator'),
    'lbl_expert' => get_string('expert', 'local_digiuni_rubricator'),
    'lbl_account' => get_string('account', 'local_digiuni_rubricator'),
    'lbl_created' => get_string('expertaccount_created', 'local_digiuni_rubricator'),
    'lbl_expires' => get_string('expertaccount_expires', 'local_digiuni_rubricator'),
    'lbl_lastaccess' => get_string('expertaccount_lastaccess', 'local_digiuni_rubricator'),
    'lbl_progress' => get_string('progress', 'local_digiuni_rubricator'),
    'lbl_score' => get_string('score', 'local_digiuni_rubricator'),
    'lbl_resetpassword' => get_string('resetpassword', 'local_digiuni_rubricator'),
    'lbl_reset_confirm' => get_string('resetpassword_confirm', 'local_digiuni_rubricator'),
    'lbl_recreateexpert' => get_string('recreateexpert', 'local_digiuni_rubricator'),
    'lbl_recreate_confirm' => get_string('recreateexpert_confirm', 'local_digiuni_rubricator'),
    'lbl_credentials_once' => get_string('credentials_once', 'local_digiuni_rubricator'),
    'lbl_credentials_gone' => get_string('credentials_gone', 'local_digiuni_rubricator'),
    'lbl_login' => get_string('credentials_login', 'local_digiuni_rubricator'),
    'lbl_password' => get_string('credentials_password', 'local_digiuni_rubricator'),
    'lbl_credentials_copy' => get_string('credentials_copy', 'local_digiuni_rubricator'),
    'lbl_locked' => get_string('expertaccountslocked', 'local_digiuni_rubricator'),
    'lbl_cancel' => get_string('cancel'),
    'cardurl' => $cardurl->out(false),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_digiuni_rubricator/assign', $templatecontext);
echo $OUTPUT->footer();
