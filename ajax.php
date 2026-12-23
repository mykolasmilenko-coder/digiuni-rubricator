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
 * Saves the current user's rubric answers.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');

/**
 * Sends a JSON error response and stops.
 *
 * @param int $status HTTP status.
 * @param string $error Error code shown to the client.
 */
function local_digiuni_rubricator_json_error(int $status, string $error): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $error]);
    exit;
}

$courseid = required_param('courseid', PARAM_INT);
$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

require_login($course, false);
if (isguestuser()) {
    local_digiuni_rubricator_json_error(403, 'noguest');
}

$mode = \local_digiuni_rubricator\workflow::get_evaluation_mode($courseid, (int) $USER->id);
if ($mode === null) {
    local_digiuni_rubricator_json_error(403, 'notevaluator');
}
if ($mode === \local_digiuni_rubricator\rubric_repository::MODE_EXPERT) {
    $workflowrecord = \local_digiuni_rubricator\workflow::get_record($courseid);
    if (!$workflowrecord || $workflowrecord->status !== \local_digiuni_rubricator\workflow::STATUS_IN_REVIEW) {
        local_digiuni_rubricator_json_error(403, 'expertslocked');
    }
}

require_sesskey();

$raw = required_param('answers', PARAM_RAW);
if (!is_string($raw) || strlen($raw) > 262144) {
    local_digiuni_rubricator_json_error(400, 'payloadtoolarge');
}

try {
    $answers = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
} catch (\JsonException $e) {
    local_digiuni_rubricator_json_error(400, 'invalidpayload');
}

if (!is_array($answers) || count($answers) > 100) {
    local_digiuni_rubricator_json_error(400, 'invalidpayload');
}

foreach ($answers as $order => $answer) {
    if (!is_numeric($order) || !is_array($answer)) {
        local_digiuni_rubricator_json_error(400, 'invalidpayload');
    }
    if (isset($answer['variant']) && $answer['variant'] !== null && !is_numeric($answer['variant'])) {
        local_digiuni_rubricator_json_error(400, 'invalidpayload');
    }
    if (isset($answer['comment']) && !is_string($answer['comment'])) {
        local_digiuni_rubricator_json_error(400, 'invalidpayload');
    }
}

$typeid = \local_digiuni_rubricator\course_type::get_type_id($courseid);
$definition = \local_digiuni_rubricator\rubric_repository::load_definition($typeid);
$snapshot = \local_digiuni_rubricator\rubric_repository::apply_answers($definition, $answers);
\local_digiuni_rubricator\rubric_repository::save_snapshot($USER->id, $courseid, $snapshot, $mode);

$outcome = null;
if ($mode === \local_digiuni_rubricator\rubric_repository::MODE_EXPERT) {
    $outcome = \local_digiuni_rubricator\workflow::check_finalization($courseid);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => true,
    'score' => $snapshot['evaluation']['score'],
    'finalized' => $outcome !== null,
    'outcome' => $outcome,
]);
