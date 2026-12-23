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
 * Read-only evaluation snapshot.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);
$mode = optional_param('mode', \local_digiuni_rubricator\rubric_repository::MODE_EXPERT, PARAM_ALPHA);

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
require_login($course, false);
if (isguestuser()) {
    redirect(get_login_url());
}

$context = context_course::instance($course->id);
$is_manager = has_capability('local/digiuni_rubricator:managecourses', $context);
$is_self_mode = $mode === \local_digiuni_rubricator\rubric_repository::MODE_SELF;
$is_expert_mode = $mode === \local_digiuni_rubricator\rubric_repository::MODE_EXPERT;
if (!$is_self_mode && !$is_expert_mode) {
    throw new \moodle_exception('notevaluator', 'local_digiuni_rubricator',
        new moodle_url('/course/view.php', ['id' => $course->id]));
}

if ($userid === 0) {
    if ($is_expert_mode && \local_digiuni_rubricator\expert_manager::is_assigned($course->id, (int) $USER->id)) {
        $userid = (int) $USER->id;
    } else if ($is_self_mode && \local_digiuni_rubricator\workflow::is_author($course->id, (int) $USER->id)) {
        $userid = (int) $USER->id;
    } else {
        throw new \moodle_exception('notevaluator', 'local_digiuni_rubricator',
            new moodle_url('/course/view.php', ['id' => $course->id]));
    }
}

$allowed = false;
if ($is_manager && $is_expert_mode) {
    $allowed = true;
} else if ($is_expert_mode && $userid === (int) $USER->id
        && \local_digiuni_rubricator\expert_manager::is_assigned($course->id, $userid)) {
    $allowed = true;
} else if ($is_self_mode && $userid === (int) $USER->id
        && \local_digiuni_rubricator\workflow::is_author($course->id, $userid)) {
    $allowed = true;
}
if (!$allowed) {
    throw new \moodle_exception('notevaluator', 'local_digiuni_rubricator',
        new moodle_url('/course/view.php', ['id' => $course->id]));
}

$record = \local_digiuni_rubricator\rubric_repository::get_snapshot_record($userid, $course->id, $mode);
$snapshot = $record ? \local_digiuni_rubricator\rubric_repository::get_snapshot($userid, $course->id, $mode) : null;
if (!$snapshot) {
    throw new \moodle_exception('snapshotmissing', 'local_digiuni_rubricator',
        new moodle_url('/course/view.php', ['id' => $course->id]));
}

$evaluator = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
$max = \local_digiuni_rubricator\rubric_repository::max_score($snapshot['criterias']);
$score = (int) ($snapshot['evaluation']['score']
    ?? \local_digiuni_rubricator\rubric_repository::compute_score($snapshot['criterias']));
$pass = (int) ($snapshot['pass'] ?? 0);

$criterias = [];
foreach ($snapshot['criterias'] as $criterion) {
    $evaluation = $criterion['evaluation'] ?? null;
    $variant = $evaluation['variant'] ?? null;
    $lines = [];
    if ($variant !== null && isset($criterion['variants'][$variant])) {
        $value = $criterion['variants'][$variant];
        $lines = is_array($value) ? array_values($value) : [$value];
    } else {
        $lines = ['—'];
    }
    $maxpoints = (int) $criterion['max'] * (int) $criterion['k'];
    $criterias[] = [
        'order' => (int) $criterion['order'],
        'name' => $criterion['name'],
        'sub' => $criterion['sub'] ?? '',
        'k' => (int) $criterion['k'],
        'threshold' => (int) $criterion['threshold'],
        'variant' => $variant,
        'variantlabel' => $variant !== null ? (string) $variant : '—',
        'critical' => $variant !== null && (int) $variant < (int) $criterion['threshold'],
        'answerlines' => $lines,
        'comment' => is_string($evaluation['comment'] ?? null) ? $evaluation['comment'] : '',
        'scoretext' => $variant !== null
            ? $variant . ' × ' . $criterion['k'] . ' = ' . ((int) $variant * (int) $criterion['k'])
                . ' ' . get_string('of', 'local_digiuni_rubricator') . ' ' . $maxpoints
            : '—',
        'belowthreshold' => get_string('belowthreshold', 'local_digiuni_rubricator', $criterion['threshold']),
    ];
}

$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_url('/local/digiuni_rubricator/snapshot.php', [
    'courseid' => $course->id,
    'userid' => $userid,
    'mode' => $mode,
]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('snapshotheading', 'local_digiuni_rubricator'));
$PAGE->set_heading(get_string('snapshotheading', 'local_digiuni_rubricator'));
$PAGE->navbar->add(get_string('pluginname', 'local_digiuni_rubricator'));
$PAGE->requires->css(new moodle_url('/local/digiuni_rubricator/rubricator.css'));

if ($is_manager) {
    $backurl = new moodle_url('/local/digiuni_rubricator/card.php', ['id' => $course->id]);
    $backlabel = get_string('coursecard', 'local_digiuni_rubricator');
} else if ($is_expert_mode) {
    $backurl = new moodle_url('/local/digiuni_rubricator/my.php');
    $backlabel = get_string('myassignments', 'local_digiuni_rubricator');
} else {
    $backurl = new moodle_url('/course/view.php', ['id' => $course->id]);
    $backlabel = format_string($course->fullname);
}

$templatecontext = [
    'coursename' => format_string($course->fullname),
    'evaluator' => fullname($evaluator),
    'modetitle' => $is_self_mode
        ? get_string('selfnotcounted', 'local_digiuni_rubricator')
        : get_string('mode_expert', 'local_digiuni_rubricator'),
    'modenote' => $is_self_mode ? get_string('selfassessmentnote', 'local_digiuni_rubricator') : '',
    'score' => $score,
    'max' => $max,
    'pass' => $pass,
    'date' => userdate((int) $record->timemodified),
    'criterias' => $criterias,
    'backurl' => $backurl->out(false),
    'backlabel' => $backlabel,
    'lbl_evaluator' => get_string('evaluator', 'local_digiuni_rubricator'),
    'lbl_role' => get_string('role', 'local_digiuni_rubricator'),
    'lbl_date' => get_string('date', 'local_digiuni_rubricator'),
    'lbl_score' => get_string('score', 'local_digiuni_rubricator'),
    'lbl_max' => get_string('maxscore', 'local_digiuni_rubricator'),
    'lbl_pass' => get_string('passscore', 'local_digiuni_rubricator'),
    'lbl_criteria' => get_string('criterion', 'local_digiuni_rubricator'),
    'lbl_answer' => get_string('answer', 'local_digiuni_rubricator'),
    'lbl_points' => get_string('points', 'local_digiuni_rubricator'),
    'lbl_comment' => get_string('comment', 'local_digiuni_rubricator'),
    'lbl_number' => get_string('number', 'local_digiuni_rubricator'),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_digiuni_rubricator/snapshot', $templatecontext);
echo $OUTPUT->footer();
