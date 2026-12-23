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
 * Course management table.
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
require_capability('local/digiuni_rubricator:managecourses', context_system::instance());

$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;

$total = $DB->count_records_select('course', 'id <> ?', [SITEID]);
$courses = $DB->get_records_select('course', 'id <> ?', [SITEID], 'fullname ASC', '*', $page * $perpage, $perpage);

$courseids = array_keys($courses);
$workflows = [];
$expertsbycourse = [];
if ($courseids) {
    $records = $DB->get_records_list('local_digiuni_rubr_course', 'courseid', $courseids);
    foreach ($records as $record) {
        $workflows[(int) $record->courseid] = $record;
    }
    $expertsbycourse = \local_digiuni_rubricator\expert_manager::get_assigned_for_courses($courseids);
}

$authorids = [];
foreach ($workflows as $workflow) {
    if (!empty($workflow->authorid)) {
        $authorids[] = (int) $workflow->authorid;
    }
}
$authors = $authorids ? $DB->get_records_list('user', 'id', array_unique($authorids)) : [];

$rows = [];
foreach ($courses as $course) {
    $workflow = $workflows[(int) $course->id] ?? null;
    $author = ($workflow && !empty($workflow->authorid)) ? ($authors[(int) $workflow->authorid] ?? null) : null;
    $experts = $expertsbycourse[(int) $course->id] ?? [];
    $progress = $experts
        ? \local_digiuni_rubricator\expert_manager::get_progress((int) $course->id)
        : ['assigned' => 0, 'completed' => 0];
    $action = \local_digiuni_rubricator\workflow::get_action((int) $course->id);

    $outcomeclass = '';
    $outcome = '';
    if ($workflow && $workflow->outcome) {
        $outcome = \local_digiuni_rubricator\workflow::get_outcome_label($workflow->outcome);
        $outcomeclass = $workflow->outcome === \local_digiuni_rubricator\workflow::OUTCOME_OPEN
            ? 'text-bg-success'
            : 'text-bg-danger';
    }

    $rows[] = [
        'coursename' => format_string($course->fullname),
        'courseurl' => (new moodle_url('/local/digiuni_rubricator/card.php', ['id' => $course->id]))->out(false),
        'author' => $author ? fullname($author) : '—',
        'status' => \local_digiuni_rubricator\workflow::get_status_label($workflow ? $workflow->status : null),
        'hasoutcome' => $outcome !== '',
        'outcome' => $outcome,
        'outcomeclass' => $outcomeclass,
        'experts' => \local_digiuni_rubricator\expert_manager::format_names($experts),
        'ratings' => \local_digiuni_rubricator\expert_manager::format_ratings($progress),
        'actionlabel' => $action['label'],
        'actionurl' => $action['url'] ? $action['url']->out(false) : '',
    ];
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/digiuni_rubricator/manage.php', ['page' => $page]);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('manageheading', 'local_digiuni_rubricator'));
$PAGE->set_heading(get_string('manageheading', 'local_digiuni_rubricator'));
$PAGE->navbar->add(get_string('managecourses', 'local_digiuni_rubricator'));

$pagingbar = $OUTPUT->paging_bar($total, $page, $perpage, new moodle_url('/local/digiuni_rubricator/manage.php'));

$templatecontext = [
    'intro' => get_string('manageintro', 'local_digiuni_rubricator'),
    'columns' => [
        'course' => get_string('course', 'local_digiuni_rubricator'),
        'author' => get_string('author', 'local_digiuni_rubricator'),
        'status' => get_string('status', 'local_digiuni_rubricator'),
        'experts' => get_string('experts', 'local_digiuni_rubricator'),
        'ratings' => get_string('ratings', 'local_digiuni_rubricator'),
        'action' => get_string('action', 'local_digiuni_rubricator'),
    ],
    'rows' => $rows,
    'hasrows' => !empty($rows),
    'empty' => get_string('coursesempty', 'local_digiuni_rubricator'),
    'pagingbar' => $pagingbar,
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_digiuni_rubricator/manage', $templatecontext);
echo $OUTPUT->footer();
