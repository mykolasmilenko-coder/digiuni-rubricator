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
 * Hook callbacks for the course page notice and cleanup.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator;

defined('MOODLE_INTERNAL') || die();

use core\hook\navigation\primary_extend;
use core\hook\output\before_standard_top_of_body_html_generation;
use core_course\hook\before_course_deleted;
use core_user\hook\before_user_deleted;

/**
 * Hook callbacks.
 */
class hook_callbacks {
    /**
     * Adds plugin links to the primary navigation (top navbar in Boost).
     *
     * @param primary_extend $hook Hook.
     */
    public static function primary_extend(primary_extend $hook): void {
        global $DB, $USER;

        if (!isloggedin() || isguestuser()) {
            return;
        }

        $primaryview = $hook->get_primaryview();
        if (has_capability('local/digiuni_rubricator:managecourses', \context_system::instance())) {
            $primaryview->add(
                get_string('managecourses', 'local_digiuni_rubricator'),
                new \moodle_url('/local/digiuni_rubricator/manage.php'),
                \navigation_node::TYPE_CUSTOM,
                null,
                'local_digiuni_rubricator_manage'
            );
        }

        try {
            $hasassignments = $DB->record_exists('local_digiuni_rubr_expert', ['userid' => (int) $USER->id]);
        } catch (\dml_read_exception $e) {
            $hasassignments = false;
        }
        if ($hasassignments) {
            $primaryview->add(
                get_string('myassignments', 'local_digiuni_rubricator'),
                new \moodle_url('/local/digiuni_rubricator/my.php'),
                \navigation_node::TYPE_CUSTOM,
                null,
                'local_digiuni_rubricator_my'
            );
        }
    }

    /**
     * Adds workflow notices and actions to course pages.
     *
     * @param before_standard_top_of_body_html_generation $hook Hook.
     */
    public static function before_standard_top_of_body_html_generation(
        before_standard_top_of_body_html_generation $hook
    ): void {
        global $PAGE, $USER, $OUTPUT;

        if (!isloggedin() || isguestuser()) {
            return;
        }
        if (!$PAGE->url || !$PAGE->context || $PAGE->context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        if (!$PAGE->url->compare(new \moodle_url('/course/view.php'), URL_MATCH_BASE)) {
            return;
        }
        $course = $PAGE->course;
        if (!$course || empty($course->id)) {
            return;
        }
        $courseid = (int) $course->id;
        if ($courseid === SITEID) {
            return;
        }

        try {
            $record = workflow::get_record($courseid);
        } catch (\dml_read_exception $e) {
            // The plugin code may be newer than the database during an upgrade.
            return;
        }
        if (!$record) {
            return;
        }

        $is_manager = has_capability('local/digiuni_rubricator:managecourses', $PAGE->context);
        $is_author = !empty($record->authorid) && (int) $record->authorid === (int) $USER->id;
        $showmanager = $is_manager && $record->status === workflow::STATUS_METADATA_REVIEW;

        $showexpert = false;
        $experturl = '';
        $expertlabel = '';
        $expertmessage = '';
        if (expert_manager::is_assigned($courseid, (int) $USER->id)) {
            if ($record->status === workflow::STATUS_IN_REVIEW) {
                $showexpert = true;
                $experturl = (new \moodle_url('/local/digiuni_rubricator/index.php', ['id' => $courseid]))->out(false);
                $haspartial = rubric_repository::get_snapshot((int) $USER->id, $courseid, rubric_repository::MODE_EXPERT) !== null;
                $expertlabel = get_string($haspartial ? 'continue' : 'evaluate', 'local_digiuni_rubricator');
                $expertmessage = workflow::get_status_label($record->status);
            } else if ($record->status === workflow::STATUS_REVIEWED) {
                $showexpert = true;
                $experturl = (new \moodle_url('/local/digiuni_rubricator/snapshot.php', [
                    'courseid' => $courseid,
                    'userid' => $USER->id,
                    'mode' => rubric_repository::MODE_EXPERT,
                ]))->out(false);
                $expertlabel = get_string('viewsnapshot', 'local_digiuni_rubricator');
                $expertmessage = workflow::get_outcome_label($record->outcome);
            }
        }

        if (!$showmanager && !$is_author && !$showexpert) {
            return;
        }

        $status = $record->status;
        $showmetadata = $is_author && ($status === workflow::STATUS_PENDING_METADATA
            || ($status === workflow::STATUS_REVISION && $record->rejectedstage === workflow::STAGE_METADATA));
        $showsubmit = $is_author && ($status === workflow::STATUS_IN_PROGRESS
            || ($status === workflow::STATUS_REVISION && $record->rejectedstage === workflow::STAGE_EXPERTISE));
        $showmessage = $is_author;
        $message = '';
        if ($is_author) {
            switch ($status) {
                case workflow::STATUS_PENDING_METADATA:
                    $message = get_string('fillmetadatahint', 'local_digiuni_rubricator');
                    break;
                case workflow::STATUS_METADATA_REVIEW:
                    $message = get_string('metadataonreview', 'local_digiuni_rubricator');
                    break;
                case workflow::STATUS_IN_PROGRESS:
                    $message = workflow::get_status_label($status);
                    break;
                case workflow::STATUS_REVISION:
                    $message = workflow::get_status_label($status);
                    break;
                case workflow::STATUS_READY_FOR_EXPERTS:
                    $message = workflow::get_status_label($status);
                    break;
                case workflow::STATUS_IN_REVIEW:
                    $message = workflow::get_status_label($status);
                    break;
                case workflow::STATUS_REVIEWED:
                    $message = workflow::get_outcome_label($record->outcome);
                    break;
            }
        }

        $actionurl = (new \moodle_url('/local/digiuni_rubricator/action.php'))->out(false);
        $templatecontext = [
            'showmanager' => $showmanager,
            'isauthor' => $is_author,
            'showexpert' => $showexpert,
            'experturl' => $experturl,
            'expertlabel' => $expertlabel,
            'expertmessage' => $expertmessage,
            'lbl_expertmode' => get_string('mode_expert', 'local_digiuni_rubricator'),
            'showmetadata' => $showmetadata,
            'showsubmit' => $showsubmit,
            'showmessage' => $showmessage,
            'message' => $message,
            'hasrejection' => !empty($record->rejectionreason),
            'rejectionreason' => $record->rejectionreason ?? '',
            'rejectedstagelabel' => $record->rejectedstage
                ? get_string('rejectedstage_' . $record->rejectedstage, 'local_digiuni_rubricator')
                : '',
            'courseid' => $courseid,
            'sesskey' => sesskey(),
            'actionurl' => $actionurl,
            'metadataurl' => (new \moodle_url('/local/digiuni_rubricator/metadata.php', ['id' => $courseid]))->out(false),
            'selfassessmenturl' => (new \moodle_url('/local/digiuni_rubricator/index.php', ['id' => $courseid]))->out(false),
            'cardurl' => (new \moodle_url('/local/digiuni_rubricator/card.php', ['id' => $courseid]))->out(false),
            'lbl_metadataonreview' => get_string('metadataonreview', 'local_digiuni_rubricator'),
            'lbl_approve' => get_string('approve', 'local_digiuni_rubricator'),
            'lbl_reject' => get_string('reject', 'local_digiuni_rubricator'),
            'lbl_rejectreason' => get_string('rejectreason', 'local_digiuni_rubricator'),
            'lbl_coursecard' => get_string('coursecard', 'local_digiuni_rubricator'),
            'lbl_fillmetadata' => get_string('fillmetadata', 'local_digiuni_rubricator'),
            'lbl_submitexpertise' => get_string('submitexpertise', 'local_digiuni_rubricator'),
            'lbl_selfassessment' => get_string('selfassessment', 'local_digiuni_rubricator'),
        ];

        $html = $OUTPUT->render_from_template('local_digiuni_rubricator/course_notice', $templatecontext);
        if ($html !== '') {
            // The notice is output before the fixed Boost navbar, so offset it below the navbar.
            $hook->add_html('<div class="local-digiuni-rubricator-course-notice" style="margin-top: 4rem;">'
                . $html . '</div>');
        }
    }

    /**
     * Deletes workflow data before a course is deleted.
     *
     * @param before_course_deleted $hook Hook.
     */
    public static function before_course_deleted(before_course_deleted $hook): void {
        workflow::delete_course_data((int) $hook->course->id);
    }

    /**
     * Cleans up user data before a user is deleted.
     *
     * @param before_user_deleted $hook Hook.
     */
    public static function before_user_deleted(before_user_deleted $hook): void {
        workflow::delete_user_data((int) $hook->user->id);
    }
}
