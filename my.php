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
 * My expert assignments.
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

$sql = "SELECT e.id, e.courseid, e.timecreated, c.fullname, w.status
          FROM {" . \local_digiuni_rubricator\workflow::TABLE_EXPERT . "} e
          JOIN {course} c ON c.id = e.courseid
     LEFT JOIN {" . \local_digiuni_rubricator\workflow::TABLE_COURSE . "} w ON w.courseid = e.courseid
         WHERE e.userid = :userid
      ORDER BY c.fullname";
$assignments = $DB->get_records_sql($sql, ['userid' => (int) $USER->id]);

$rows = [];
foreach ($assignments as $assignment) {
    $status = $assignment->status ?? null;
    $definition = \local_digiuni_rubricator\rubric_repository::load_definition(
        \local_digiuni_rubricator\course_type::get_type_id((int) $assignment->courseid)
    );
    $snapshot = \local_digiuni_rubricator\rubric_repository::get_snapshot(
        (int) $USER->id,
        (int) $assignment->courseid,
        \local_digiuni_rubricator\rubric_repository::MODE_EXPERT
    );
    $complete = ($status === \local_digiuni_rubricator\workflow::STATUS_REVIEWED && $snapshot)
        ? \local_digiuni_rubricator\rubric_repository::is_complete($snapshot, $snapshot)
        : \local_digiuni_rubricator\rubric_repository::is_complete($snapshot, $definition);

    if ($complete) {
        $progress = get_string('complete', 'local_digiuni_rubricator');
    } else if ($snapshot) {
        $progress = get_string('partial', 'local_digiuni_rubricator');
    } else {
        $progress = get_string('notstarted', 'local_digiuni_rubricator');
    }

    $actionlabel = '';
    $actionurl = '';
    if ($status === \local_digiuni_rubricator\workflow::STATUS_IN_REVIEW) {
        $actionlabel = $snapshot
            ? get_string('continue', 'local_digiuni_rubricator')
            : get_string('evaluate', 'local_digiuni_rubricator');
        $actionurl = (new moodle_url('/local/digiuni_rubricator/index.php', ['id' => $assignment->courseid]))->out(false);
    } else if ($status === \local_digiuni_rubricator\workflow::STATUS_REVIEWED) {
        $actionlabel = get_string('viewsnapshot', 'local_digiuni_rubricator');
        $actionurl = (new moodle_url('/local/digiuni_rubricator/snapshot.php', [
            'courseid' => $assignment->courseid,
            'userid' => $USER->id,
            'mode' => \local_digiuni_rubricator\rubric_repository::MODE_EXPERT,
        ]))->out(false);
    }

    $rows[] = [
        'coursename' => format_string($assignment->fullname),
        'status' => \local_digiuni_rubricator\workflow::get_status_label($status),
        'progress' => $progress,
        'hasaction' => $actionurl !== '',
        'actionlabel' => $actionlabel,
        'actionurl' => $actionurl,
    ];
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/digiuni_rubricator/my.php');
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('myassignments', 'local_digiuni_rubricator'));
$PAGE->set_heading(get_string('myassignments', 'local_digiuni_rubricator'));
$PAGE->navbar->add(get_string('myassignments', 'local_digiuni_rubricator'));

$templatecontext = [
    'rows' => $rows,
    'hasrows' => !empty($rows),
    'empty' => get_string('noassignments', 'local_digiuni_rubricator'),
    'columns' => [
        'course' => get_string('course', 'local_digiuni_rubricator'),
        'status' => get_string('status', 'local_digiuni_rubricator'),
        'progress' => get_string('progress', 'local_digiuni_rubricator'),
        'action' => get_string('action', 'local_digiuni_rubricator'),
    ],
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_digiuni_rubricator/my', $templatecontext);
echo $OUTPUT->footer();
