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
 * Assign experts to a course.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/formslib.php');

$courseid = required_param('id', PARAM_INT);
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
], true)) {
    redirect($cardurl, get_string('invalidstatus', 'local_digiuni_rubricator'), null, \core\output\notification::NOTIFY_ERROR);
}

$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_url('/local/digiuni_rubricator/assign.php', ['id' => $course->id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('assignexpertsheading', 'local_digiuni_rubricator'));
$PAGE->set_heading(get_string('assignexpertsheading', 'local_digiuni_rubricator'));
$PAGE->navbar->add(get_string('managecourses', 'local_digiuni_rubricator'),
    new moodle_url('/local/digiuni_rubricator/manage.php'));
$PAGE->navbar->add(format_string($course->fullname));

$authorid = \local_digiuni_rubricator\workflow::get_author_id($course->id) ?: 0;
$current = \local_digiuni_rubricator\expert_manager::get_assigned_ids($course->id);
$candidates = \local_digiuni_rubricator\expert_manager::get_teacher_candidates($authorid);
$options = [];
foreach ($candidates as $candidate) {
    $options[(int) $candidate->id] = fullname($candidate);
}
foreach ($current as $userid) {
    if (!isset($options[$userid])) {
        $user = $DB->get_record('user', ['id' => $userid]);
        if ($user) {
            $options[$userid] = fullname($user);
        }
    }
}

$form = new \local_digiuni_rubricator\form\assign_experts_form(
    new moodle_url('/local/digiuni_rubricator/assign.php', ['id' => $course->id]),
    [
        'courseid' => $course->id,
        'options' => $options,
        'current' => $current,
    ]
);
$form->set_data(['courseid' => $course->id, 'experts' => $current]);

if ($form->is_cancelled()) {
    redirect($cardurl);
}

if ($data = $form->get_data()) {
    $experts = $data->experts ?? [];
    if (!is_array($experts)) {
        $experts = [$experts];
    }
    try {
        \local_digiuni_rubricator\expert_manager::set_experts($course->id, array_map('intval', $experts), (int) $USER->id);
        redirect($cardurl, get_string('expertassigned', 'local_digiuni_rubricator'), null,
            \core\output\notification::NOTIFY_SUCCESS);
    } catch (\moodle_exception $e) {
        $form->set_data(['courseid' => $course->id, 'experts' => $current]);
        \core\notification::error($e->getMessage());
    }
}

$templatecontext = [
    'courseid' => (int) $course->id,
    'coursename' => format_string($course->fullname),
    'status' => \local_digiuni_rubricator\workflow::get_status_label($record->status),
    'formhtml' => $form->render(),
    'is_ready' => $record->status === \local_digiuni_rubricator\workflow::STATUS_READY_FOR_EXPERTS,
    'sesskey' => sesskey(),
    'help' => get_string('assignexperts_help', 'local_digiuni_rubricator'),
    'lbl_course' => get_string('course', 'local_digiuni_rubricator'),
    'lbl_status' => get_string('status', 'local_digiuni_rubricator'),
    'lbl_rejectreason' => get_string('rejectreason', 'local_digiuni_rubricator'),
    'lbl_rejectexpertise' => get_string('rejectexpertise', 'local_digiuni_rubricator'),
    'lbl_cancel' => get_string('cancel'),
    'cardurl' => $cardurl->out(false),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_digiuni_rubricator/assign', $templatecontext);
echo $OUTPUT->footer();
