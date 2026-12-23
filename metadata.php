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
 * Course metadata form for the author.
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
$PAGE->set_context($context);
$PAGE->set_course($course);
$record = \local_digiuni_rubricator\workflow::get_record($course->id);

$is_manager = has_capability('local/digiuni_rubricator:managecourses', $context);
$is_author = $record && !empty($record->authorid) && (int) $record->authorid === (int) $USER->id;
if (!$is_manager && !$is_author) {
    throw new \moodle_exception('notauthor', 'local_digiuni_rubricator',
        new moodle_url('/course/view.php', ['id' => $course->id]));
}
if (!$record) {
    throw new \moodle_exception('noworkflow', 'local_digiuni_rubricator',
        new moodle_url('/course/view.php', ['id' => $course->id]));
}

$editable = $record->status === \local_digiuni_rubricator\workflow::STATUS_PENDING_METADATA
    || ($record->status === \local_digiuni_rubricator\workflow::STATUS_REVISION
        && $record->rejectedstage === \local_digiuni_rubricator\workflow::STAGE_METADATA);

$courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
$metadataurl = new moodle_url('/local/digiuni_rubricator/metadata.php', ['id' => $course->id]);
$PAGE->set_url($metadataurl);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('metadataheading', 'local_digiuni_rubricator'));
$PAGE->set_heading(get_string('metadataheading', 'local_digiuni_rubricator'));
$PAGE->navbar->add(format_string($course->fullname), $courseurl);
$PAGE->navbar->add(get_string('metadataheading', 'local_digiuni_rubricator'));
$handler = \core_course\customfield\course_handler::create();

$formhtml = '';
if ($editable) {
    $form = new \local_digiuni_rubricator\form\metadata_form($metadataurl, ['courseid' => $course->id]);
    $handler->instance_form_before_set_data($course);
    $form->set_data($course);

    if ($form->is_cancelled()) {
        redirect($courseurl);
    }

    if ($data = $form->get_data()) {
        $handler->instance_form_save($data);
        if (optional_param('submit', '', PARAM_RAW)) {
            \local_digiuni_rubricator\workflow::submit_metadata($course->id, (int) $record->authorid);
            redirect($courseurl, get_string('metadatasubmitted', 'local_digiuni_rubricator'), null,
                \core\output\notification::NOTIFY_SUCCESS);
        }
        redirect($metadataurl, get_string('metadatasaved', 'local_digiuni_rubricator'), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }

    $formhtml = $form->render();
}

$templatecontext = [
    'coursename' => format_string($course->fullname),
    'status' => \local_digiuni_rubricator\workflow::get_status_label($record->status),
    'editable' => $editable,
    'formhtml' => $formhtml,
    'hasrejection' => !empty($record->rejectionreason),
    'rejectionreason' => $record->rejectionreason ?? '',
    'rejectedstagelabel' => $record->rejectedstage
        ? get_string('rejectedstage_' . $record->rejectedstage, 'local_digiuni_rubricator')
        : '',
    'courseurl' => $courseurl->out(false),
    'lbl_status' => get_string('status', 'local_digiuni_rubricator'),
    'lbl_metadata_locked' => get_string('metadata_locked', 'local_digiuni_rubricator'),
    'lbl_coursepage' => get_string('coursepage', 'local_digiuni_rubricator'),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_digiuni_rubricator/metadata', $templatecontext);
echo $OUTPUT->footer();
