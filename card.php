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
 * Course workflow card.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$focus = optional_param('focus', '', PARAM_ALPHA);

require_login();
if (isguestuser()) {
    redirect(get_login_url());
}

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($course->id);
require_capability('local/digiuni_rubricator:managecourses', $context);

$record = \local_digiuni_rubricator\workflow::get_record($course->id);
$status = $record ? $record->status : null;
$author = ($record && !empty($record->authorid))
    ? $DB->get_record('user', ['id' => $record->authorid])
    : null;
$progress = \local_digiuni_rubricator\expert_manager::get_progress($course->id);
$definition = \local_digiuni_rubricator\rubric_repository::load_definition(
    \local_digiuni_rubricator\course_type::get_type_id($course->id)
);
$pass = (int) $definition['pass'];

$canchangeauthor = !$record
    || in_array($status, [
        \local_digiuni_rubricator\workflow::STATUS_PENDING_METADATA,
        \local_digiuni_rubricator\workflow::STATUS_METADATA_REVIEW,
    ], true)
    || ($status === \local_digiuni_rubricator\workflow::STATUS_REVISION
        && $record->rejectedstage === \local_digiuni_rubricator\workflow::STAGE_METADATA);

$authoroptions = [];
if ($canchangeauthor) {
    $currentauthorid = ($record && !empty($record->authorid)) ? (int) $record->authorid : 0;
    $candidates = \local_digiuni_rubricator\expert_manager::get_coursecreator_candidates();
    $foundcurrent = false;
    foreach ($candidates as $candidate) {
        $authoroptions[] = [
            'id' => (int) $candidate->id,
            'name' => fullname($candidate),
            'selected' => (int) $candidate->id === $currentauthorid,
        ];
        if ((int) $candidate->id === $currentauthorid) {
            $foundcurrent = true;
        }
    }
    if ($currentauthorid && !$foundcurrent) {
        $current = $DB->get_record('user', ['id' => $currentauthorid]);
        if ($current) {
            $authoroptions[] = [
                'id' => (int) $current->id,
                'name' => fullname($current),
                'selected' => true,
            ];
        }
    }
}

$expertrows = [];
foreach ($progress['experts'] as $expert) {
    if ($expert['complete']) {
        $state = get_string('complete', 'local_digiuni_rubricator');
        $stateclass = 'text-bg-success';
    } else if ($expert['started']) {
        $state = get_string('partial', 'local_digiuni_rubricator');
        $stateclass = 'text-bg-warning';
    } else {
        $state = get_string('notstarted', 'local_digiuni_rubricator');
        $stateclass = 'text-bg-secondary';
    }
    $expertrows[] = [
        'fullname' => $expert['fullname'],
        'state' => $state,
        'stateclass' => $stateclass,
        'score' => $expert['score'] !== null ? $expert['score'] : '—',
        'max' => $expert['max'] !== null ? $expert['max'] : '—',
        'critical' => $expert['critical'],
        'date' => $expert['timemodified'] ? userdate($expert['timemodified']) : '—',
        'snapshoturl' => $expert['started']
            ? (new moodle_url('/local/digiuni_rubricator/snapshot.php', [
                'courseid' => $course->id,
                'userid' => $expert['userid'],
                'mode' => \local_digiuni_rubricator\rubric_repository::MODE_EXPERT,
            ]))->out(false)
            : '',
    ];
}

$averagedisplay = '';
if ($status === \local_digiuni_rubricator\workflow::STATUS_REVIEWED) {
    $scores = array_values(array_filter(array_column($progress['experts'], 'score'), fn($score) => $score !== null));
    if (count($scores) === 2) {
        $average = ($scores[0] + $scores[1]) / 2;
        $averagedisplay = (floor($average) == $average)
            ? (string) (int) $average
            : number_format($average, 1, '.', '');
    }
}

$rejectedstagelabel = '';
if ($record && $record->rejectedstage) {
    $rejectedstagelabel = get_string('rejectedstage_' . $record->rejectedstage, 'local_digiuni_rubricator');
}

$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_url('/local/digiuni_rubricator/card.php', ['id' => $course->id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('coursecard', 'local_digiuni_rubricator'));
$PAGE->set_heading(get_string('coursecard', 'local_digiuni_rubricator'));
$PAGE->navbar->add(get_string('managecourses', 'local_digiuni_rubricator'),
    new moodle_url('/local/digiuni_rubricator/manage.php'));
$PAGE->navbar->add(format_string($course->fullname));

$templatecontext = [
    'courseid' => (int) $course->id,
    'coursename' => format_string($course->fullname),
    'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
    'hasrecord' => !empty($record),
    'hasauthor' => !empty($author),
    'authorname' => $author ? fullname($author) : '—',
    'status' => \local_digiuni_rubricator\workflow::get_status_label($status),
    'statuscode' => $status ?? '',
    'rejectedstagelabel' => $rejectedstagelabel,
    'rejectionreason' => ($record && !empty($record->rejectionreason)) ? $record->rejectionreason : '',
    'hasrejection' => ($record && !empty($record->rejectionreason)),
    'canchangeauthor' => $canchangeauthor,
    'authoroptions' => $authoroptions,
    'hasauthoroptions' => !empty($authoroptions),
    'authorfocus' => $focus === 'author',
    'is_metadata_review' => $status === \local_digiuni_rubricator\workflow::STATUS_METADATA_REVIEW,
    'is_ready_for_experts' => $status === \local_digiuni_rubricator\workflow::STATUS_READY_FOR_EXPERTS,
    'is_in_review' => $status === \local_digiuni_rubricator\workflow::STATUS_IN_REVIEW,
    'is_reviewed' => $status === \local_digiuni_rubricator\workflow::STATUS_REVIEWED,
    'has_progress' => $progress['assigned'] > 0,
    'expertrows' => $expertrows,
    'ratings' => \local_digiuni_rubricator\expert_manager::format_ratings($progress),
    'pass' => $pass,
    'outcome' => ($record && $record->outcome)
        ? \local_digiuni_rubricator\workflow::get_outcome_label($record->outcome)
        : '',
    'outcomeclass' => ($record && $record->outcome === \local_digiuni_rubricator\workflow::OUTCOME_OPEN)
        ? 'text-bg-success'
        : 'text-bg-danger',
    'averagedisplay' => $averagedisplay,
    'hasaverage' => $averagedisplay !== '',
    'assignurl' => (new moodle_url('/local/digiuni_rubricator/assign.php', ['id' => $course->id]))->out(false),
    'sesskey' => sesskey(),
    'lbl_author' => get_string('authorheading', 'local_digiuni_rubricator'),
    'lbl_selectauthor' => get_string('selectauthor', 'local_digiuni_rubricator'),
    'lbl_selectauthor_help' => get_string('selectauthor_help', 'local_digiuni_rubricator'),
    'lbl_removeediting' => get_string('removeediting', 'local_digiuni_rubricator'),
    'lbl_assignauthor' => get_string('assignauthor', 'local_digiuni_rubricator'),
    'lbl_status' => get_string('status', 'local_digiuni_rubricator'),
    'lbl_average' => get_string('average', 'local_digiuni_rubricator'),
    'lbl_pass' => get_string('passscore', 'local_digiuni_rubricator'),
    'lbl_outcome' => get_string('finalresult', 'local_digiuni_rubricator'),
    'lbl_approve' => get_string('approve', 'local_digiuni_rubricator'),
    'lbl_reject' => get_string('reject', 'local_digiuni_rubricator'),
    'lbl_rejectreason' => get_string('rejectreason', 'local_digiuni_rubricator'),
    'lbl_assignexperts' => get_string('assignexperts', 'local_digiuni_rubricator'),
    'lbl_generateexperts' => get_string('generateexperts', 'local_digiuni_rubricator'),
    'lbl_manageexperts' => get_string('manageexperts', 'local_digiuni_rubricator'),
    'lbl_changepage' => get_string('checkdescription', 'local_digiuni_rubricator'),
    'lbl_coursepage' => get_string('coursepage', 'local_digiuni_rubricator'),
    'lbl_expertprogress' => get_string('expertprogress', 'local_digiuni_rubricator'),
    'lbl_expert' => get_string('experts', 'local_digiuni_rubricator'),
    'lbl_state' => get_string('status', 'local_digiuni_rubricator'),
    'lbl_score' => get_string('score', 'local_digiuni_rubricator'),
    'lbl_max' => get_string('maxscore', 'local_digiuni_rubricator'),
    'lbl_critical' => get_string('critical_label', 'local_digiuni_rubricator'),
    'lbl_date' => get_string('date', 'local_digiuni_rubricator'),
    'lbl_viewsnapshot' => get_string('viewsnapshot', 'local_digiuni_rubricator'),
    'lbl_expertiserejected' => get_string('rejectexpertise', 'local_digiuni_rubricator'),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_digiuni_rubricator/card', $templatecontext);
echo $OUTPUT->footer();
