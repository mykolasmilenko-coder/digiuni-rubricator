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
 * Course rubric self-assessment page.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);

require_login($course, false);
if (isguestuser()) {
    redirect(get_login_url());
}

$context = context_course::instance($course->id);
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_url('/local/digiuni_rubricator/index.php', ['id' => $course->id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('pluginname', 'local_digiuni_rubricator'));
$PAGE->set_heading(get_string('heading', 'local_digiuni_rubricator'));
$PAGE->navbar->add(get_string('pluginname', 'local_digiuni_rubricator'));

$typeid = \local_digiuni_rubricator\course_type::get_type_id($course->id);
$definition = \local_digiuni_rubricator\rubric_repository::load_definition($typeid);
$saved = \local_digiuni_rubricator\rubric_repository::get_snapshot($USER->id, $course->id);
$merged = \local_digiuni_rubricator\rubric_repository::normalise_variants(
    \local_digiuni_rubricator\rubric_repository::merge($definition, $saved)
);

$initialscore = \local_digiuni_rubricator\rubric_repository::compute_score($merged['criterias']);
$initialmax = \local_digiuni_rubricator\rubric_repository::max_score($merged['criterias']);
$initialcount = count($merged['criterias']);
$initialevaluated = 0;
foreach ($merged['criterias'] as $criterion) {
    if (($criterion['evaluation']['variant'] ?? null) !== null) {
        $initialevaluated++;
    }
}
$initialpass = (int) $definition['pass'];

$boot = [
    'courseid' => (int) $course->id,
    'sesskey' => sesskey(),
    'ajaxurl' => (new moodle_url('/local/digiuni_rubricator/ajax.php'))->out(false),
    'criteria' => $merged['criterias'],
    'type' => $typeid,
    'typename' => $typeid === \local_digiuni_rubricator\course_type::MICRO ? 'Мікрокурс' : 'Академічний курс',
    'pass' => $initialpass,
    'version' => $definition['version'],
    'initialscore' => $initialscore,
    'initialmax' => $initialmax,
    'initialcount' => $initialcount,
    'initialevaluated' => $initialevaluated,
];

$bootjson = json_encode(
    $boot,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
if ($bootjson === false) {
    throw new \coding_exception('Unable to encode rubric boot data');
}

$templatecontext = [
    'bootjson' => $bootjson,
    'coursename' => format_string($course->fullname),
    'initialscore' => $initialscore,
    'initialmax' => $initialmax,
    'initialcount' => $initialcount,
    'initialevaluated' => $initialevaluated,
    'initialpass' => $initialpass,
];

$PAGE->requires->css(new moodle_url('/local/digiuni_rubricator/rubricator.css'));
$PAGE->requires->js(new moodle_url('/local/digiuni_rubricator/rubricator.js'));

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_digiuni_rubricator/rubricator', $templatecontext);
echo $OUTPUT->footer();
