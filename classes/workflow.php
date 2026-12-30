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
 * Course workflow: author, statuses, reviews and finalization.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator;

defined('MOODLE_INTERNAL') || die();

/**
 * Course workflow service.
 */
class workflow {
    /** @var string Workflow table. */
    public const TABLE_COURSE = 'local_digiuni_rubr_course';

    /** @var string Expert assignment table. */
    public const TABLE_EXPERT = 'local_digiuni_rubr_expert';

    /** @var string Author assigned; metadata not submitted yet. */
    public const STATUS_PENDING_METADATA = 'pending_metadata';

    /** @var string Metadata submitted for manager review. */
    public const STATUS_METADATA_REVIEW = 'metadata_review';

    /** @var string Metadata approved; author is filling the course. */
    public const STATUS_IN_PROGRESS = 'in_progress';

    /** @var string Rejected at metadata or expertise step; author must revise. */
    public const STATUS_REVISION = 'revision';

    /** @var string Author requested expertise; manager must assign experts. */
    public const STATUS_READY_FOR_EXPERTS = 'ready_for_experts';

    /** @var string Experts assigned; evaluation in progress. */
    public const STATUS_IN_REVIEW = 'in_review';

    /** @var string Two experts completed; outcome is stored. */
    public const STATUS_REVIEWED = 'reviewed';

    /** @var string Rejection stage: metadata. */
    public const STAGE_METADATA = 'metadata';

    /** @var string Rejection stage: expertise. */
    public const STAGE_EXPERTISE = 'expertise';

    /** @var string Final outcome: course opened. */
    public const OUTCOME_OPEN = 'open';

    /** @var string Final outcome: course rejected. */
    public const OUTCOME_REJECTED = 'rejected';

    /**
     * Returns the workflow record for a course.
     *
     * @param int $courseid Course id.
     * @return \stdClass|null
     */
    public static function get_record(int $courseid): ?\stdClass {
        global $DB;

        $record = $DB->get_record(self::TABLE_COURSE, ['courseid' => $courseid]);
        return $record ?: null;
    }

    /**
     * Returns the author id for a course.
     *
     * @param int $courseid Course id.
     * @return int|null
     */
    public static function get_author_id(int $courseid): ?int {
        $record = self::get_record($courseid);
        return ($record && !empty($record->authorid)) ? (int) $record->authorid : null;
    }

    /**
     * Returns whether the user is the recorded author of the course.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return bool
     */
    public static function is_author(int $courseid, int $userid): bool {
        return self::get_author_id($courseid) === $userid;
    }

    /**
     * Returns the current status, or null when the course is not in the workflow.
     *
     * @param int $courseid Course id.
     * @return string|null
     */
    public static function get_status(int $courseid): ?string {
        $record = self::get_record($courseid);
        return $record ? $record->status : null;
    }

    /**
     * Assigns an author to a course and starts the workflow.
     *
     * @param int $courseid Course id.
     * @param int $authorid Author user id (coursecreator role).
     * @param int $managerid Manager user id.
     * @param bool $removeediting Remove course-level editing roles from the author.
     * @return \stdClass
     */
    public static function assign_author(int $courseid, int $authorid, int $managerid, bool $removeediting = true): \stdClass {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        self::assert_manager($courseid, $managerid);

        if ($courseid === SITEID) {
            throw new \moodle_exception('invalidsitecourse', 'local_digiuni_rubricator');
        }

        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
        $author = $DB->get_record('user', ['id' => $authorid], '*', MUST_EXIST);
        if ($author->deleted || $author->suspended || isguestuser($author)) {
            throw new \moodle_exception('invaliduser', 'local_digiuni_rubricator');
        }

        $creatorroleid = enrol_helper::get_role_id('coursecreator');
        if (!user_has_role_assignment($authorid, $creatorroleid)) {
            throw new \moodle_exception('notcoursecreator', 'local_digiuni_rubricator');
        }

        $record = self::get_record($courseid);
        $canchange = !$record
            || in_array($record->status, [self::STATUS_PENDING_METADATA, self::STATUS_METADATA_REVIEW], true)
            || ($record->status === self::STATUS_REVISION && $record->rejectedstage === self::STAGE_METADATA);
        if ($record && !$canchange) {
            throw new \moodle_exception('authorcannotchange', 'local_digiuni_rubricator');
        }

        if (enrol_helper::can_edit_course($courseid, $authorid)) {
            if (enrol_helper::has_inherited_editing($courseid, $authorid)) {
                throw new \moodle_exception('authorinheritediting', 'local_digiuni_rubricator');
            }
            if (!$removeediting) {
                throw new \moodle_exception('authoreditingroles', 'local_digiuni_rubricator');
            }
            enrol_helper::remove_course_editing_roles($courseid, $authorid);
            if (enrol_helper::can_edit_course($courseid, $authorid)) {
                throw new \moodle_exception('authorinheritediting', 'local_digiuni_rubricator');
            }
        }

        enrol_helper::ensure_enrolled($course->id, $authorid, 'teacher');
        course_change_visibility($course->id, false);

        $now = time();
        if ($record) {
            $record->authorid = $authorid;
            $record->status = self::STATUS_PENDING_METADATA;
            $record->rejectedstage = null;
            $record->rejectionreason = null;
            $record->reviewedby = null;
            $record->timereviewed = null;
            $record->outcome = null;
            $record->timefinalized = null;
            $record->timemodified = $now;
            $DB->update_record(self::TABLE_COURSE, $record);
        } else {
            $record = (object) [
                'courseid' => $courseid,
                'authorid' => $authorid,
                'status' => self::STATUS_PENDING_METADATA,
                'rejectedstage' => null,
                'rejectionreason' => null,
                'reviewedby' => null,
                'timereviewed' => null,
                'outcome' => null,
                'timefinalized' => null,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $record->id = $DB->insert_record(self::TABLE_COURSE, $record);
        }

        return $record;
    }

    /**
     * Submits metadata for manager review.
     *
     * @param int $courseid Course id.
     * @param int $authorid Author user id.
     */
    public static function submit_metadata(int $courseid, int $authorid): void {
        $record = self::require_record($courseid);
        if ((int) $record->authorid !== $authorid) {
            throw new \moodle_exception('notauthor', 'local_digiuni_rubricator');
        }
        $allowed = $record->status === self::STATUS_PENDING_METADATA
            || ($record->status === self::STATUS_REVISION && $record->rejectedstage === self::STAGE_METADATA);
        if (!$allowed) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }

        self::update_record($record, [
            'status' => self::STATUS_METADATA_REVIEW,
            'rejectedstage' => null,
            'rejectionreason' => null,
        ]);
    }

    /**
     * Approves metadata and grants the author editing access.
     *
     * @param int $courseid Course id.
     * @param int $managerid Manager user id.
     */
    public static function approve_metadata(int $courseid, int $managerid): void {
        self::assert_manager($courseid, $managerid);
        $record = self::require_record($courseid);
        if ($record->status !== self::STATUS_METADATA_REVIEW) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }
        if (empty($record->authorid)) {
            throw new \moodle_exception('notauthor', 'local_digiuni_rubricator');
        }

        enrol_helper::grant_editing_access($courseid, (int) $record->authorid);

        self::update_record($record, [
            'status' => self::STATUS_IN_PROGRESS,
            'rejectedstage' => null,
            'rejectionreason' => null,
            'reviewedby' => $managerid,
            'timereviewed' => time(),
        ]);
    }

    /**
     * Rejects metadata and sends it back to the author.
     *
     * @param int $courseid Course id.
     * @param int $managerid Manager user id.
     * @param string $reason Optional reason.
     */
    public static function reject_metadata(int $courseid, int $managerid, string $reason = ''): void {
        self::assert_manager($courseid, $managerid);
        $record = self::require_record($courseid);
        if ($record->status !== self::STATUS_METADATA_REVIEW) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }

        self::update_record($record, [
            'status' => self::STATUS_REVISION,
            'rejectedstage' => self::STAGE_METADATA,
            'rejectionreason' => trim($reason),
            'reviewedby' => $managerid,
            'timereviewed' => time(),
        ]);
    }

    /**
     * Submits the filled course for expert assignment.
     *
     * @param int $courseid Course id.
     * @param int $authorid Author user id.
     */
    public static function submit_expertise(int $courseid, int $authorid): void {
        $record = self::require_record($courseid);
        if ((int) $record->authorid !== $authorid) {
            throw new \moodle_exception('notauthor', 'local_digiuni_rubricator');
        }
        $allowed = $record->status === self::STATUS_IN_PROGRESS
            || ($record->status === self::STATUS_REVISION && $record->rejectedstage === self::STAGE_EXPERTISE);
        if (!$allowed) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }

        self::update_record($record, [
            'status' => self::STATUS_READY_FOR_EXPERTS,
            'rejectedstage' => null,
            'rejectionreason' => null,
        ]);
    }

    /**
     * Rejects a request for expert assignment.
     *
     * @param int $courseid Course id.
     * @param int $managerid Manager user id.
     * @param string $reason Optional reason.
     */
    public static function reject_expertise(int $courseid, int $managerid, string $reason = ''): void {
        self::assert_manager($courseid, $managerid);
        $record = self::require_record($courseid);
        if ($record->status !== self::STATUS_READY_FOR_EXPERTS) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }

        self::update_record($record, [
            'status' => self::STATUS_REVISION,
            'rejectedstage' => self::STAGE_EXPERTISE,
            'rejectionreason' => trim($reason),
            'reviewedby' => $managerid,
            'timereviewed' => time(),
        ]);
    }

    /**
     * Returns the evaluation mode for a user/course or null when not allowed.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return string|null rubric_repository::MODE_EXPERT or MODE_SELF.
     */
    public static function get_evaluation_mode(int $courseid, int $userid): ?string {
        $record = self::get_record($courseid);
        if (!$record) {
            return null;
        }

        if (expert_manager::is_assigned($courseid, $userid)) {
            if (in_array($record->status, [self::STATUS_IN_REVIEW, self::STATUS_REVIEWED], true)) {
                return rubric_repository::MODE_EXPERT;
            }
            return null;
        }

        if (!empty($record->authorid) && (int) $record->authorid === $userid) {
            return rubric_repository::MODE_SELF;
        }

        return null;
    }

    /**
     * Finalizes the course when exactly two experts completed their evaluations.
     *
     * @param int $courseid Course id.
     * @return string|null Outcome (open/rejected) when finalized, null otherwise.
     */
    public static function check_finalization(int $courseid): ?string {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        $record = self::get_record($courseid);
        if (!$record || $record->status !== self::STATUS_IN_REVIEW) {
            return null;
        }

        $experts = expert_manager::get_assigned($courseid);
        if (count($experts) !== 2) {
            return null;
        }

        $typeid = course_type::get_type_id($courseid);
        $definition = rubric_repository::load_definition($typeid);
        $scores = [];
        foreach ($experts as $expert) {
            $snapshot = rubric_repository::get_snapshot(
                (int) $expert->userid,
                $courseid,
                rubric_repository::MODE_EXPERT
            );
            if (!rubric_repository::is_complete($snapshot, $definition)) {
                return null;
            }
            $scores[] = (int) ($snapshot['evaluation']['score'] ?? rubric_repository::compute_score($snapshot['criterias']));
        }

        $pass = (int) ($definition['pass'] ?? 0);
        $open = ($scores[0] + $scores[1]) >= (2 * $pass);
        $outcome = $open ? self::OUTCOME_OPEN : self::OUTCOME_REJECTED;

        self::update_record($record, [
            'status' => self::STATUS_REVIEWED,
            'outcome' => $outcome,
            'timefinalized' => time(),
        ]);

        course_change_visibility($courseid, $open);
        return $outcome;
    }

    /**
     * Returns a human-readable status label.
     *
     * @param string|null $status Status constant or null.
     * @return string
     */
    public static function get_status_label(?string $status): string {
        if ($status === null) {
            return get_string('status_none', 'local_digiuni_rubricator');
        }

        $map = [
            self::STATUS_PENDING_METADATA => 'status_pending_metadata',
            self::STATUS_METADATA_REVIEW => 'status_metadata_review',
            self::STATUS_IN_PROGRESS => 'status_in_progress',
            self::STATUS_REVISION => 'status_revision',
            self::STATUS_READY_FOR_EXPERTS => 'status_ready_for_experts',
            self::STATUS_IN_REVIEW => 'status_in_review',
            self::STATUS_REVIEWED => 'status_reviewed',
        ];
        $key = $map[$status] ?? 'status_none';
        return get_string($key, 'local_digiuni_rubricator');
    }

    /**
     * Returns the outcome label.
     *
     * @param string|null $outcome Outcome constant.
     * @return string
     */
    public static function get_outcome_label(?string $outcome): string {
        if ($outcome === self::OUTCOME_OPEN) {
            return get_string('outcome_open', 'local_digiuni_rubricator');
        }
        if ($outcome === self::OUTCOME_REJECTED) {
            return get_string('outcome_rejected', 'local_digiuni_rubricator');
        }
        return '';
    }

    /**
     * Returns the primary action for a course in the management table.
     *
     * @param int $courseid Course id.
     * @return array{label: string, url: \moodle_url|null}
     */
    public static function get_action(int $courseid): array {
        $record = self::get_record($courseid);
        if (!$record) {
            return [
                'label' => get_string('assignauthor', 'local_digiuni_rubricator'),
                'url' => new \moodle_url('/local/digiuni_rubricator/card.php', ['id' => $courseid, 'focus' => 'author']),
            ];
        }

        switch ($record->status) {
            case self::STATUS_METADATA_REVIEW:
                return [
                    'label' => get_string('checkdescription', 'local_digiuni_rubricator'),
                    'url' => new \moodle_url('/course/view.php', ['id' => $courseid]),
                ];
            case self::STATUS_READY_FOR_EXPERTS:
                return [
                    'label' => get_string('generateexperts', 'local_digiuni_rubricator'),
                    'url' => new \moodle_url('/local/digiuni_rubricator/assign.php', ['id' => $courseid]),
                ];
            default:
                return [
                    'label' => get_string('opencard', 'local_digiuni_rubricator'),
                    'url' => new \moodle_url('/local/digiuni_rubricator/card.php', ['id' => $courseid]),
                ];
        }
    }

    /**
     * Ensures the given user may manage the course workflow.
     *
     * @param int $courseid Course id.
     * @param int $managerid Manager user id.
     */
    private static function assert_manager(int $courseid, int $managerid): void {
        $context = \context_course::instance($courseid);
        if (!has_capability('local/digiuni_rubricator:managecourses', $context, $managerid)) {
            throw new \moodle_exception('notallowed', 'local_digiuni_rubricator');
        }
    }

    /**
     * Returns the workflow record or throws if missing.
     *
     * @param int $courseid Course id.
     * @return \stdClass
     */
    public static function require_record(int $courseid): \stdClass {
        $record = self::get_record($courseid);
        if (!$record) {
            throw new \moodle_exception('noworkflow', 'local_digiuni_rubricator');
        }
        return $record;
    }

    /**
     * Updates workflow fields and timemodified.
     *
     * @param \stdClass $record Workflow record.
     * @param array $fields Fields to update.
     */
    private static function update_record(\stdClass $record, array $fields): void {
        global $DB;

        foreach ($fields as $name => $value) {
            $record->{$name} = $value;
        }
        $record->timemodified = time();
        $DB->update_record(self::TABLE_COURSE, $record);
    }

    /**
     * Deletes all rubricator data for a course.
     *
     * @param int $courseid Course id.
     */
    public static function delete_course_data(int $courseid): void {
        global $DB;

        $generateduserids = $DB->get_fieldset_select(
            expert_account_manager::TABLE_ACCOUNT,
            'userid',
            'courseid = :courseid',
            ['courseid' => $courseid]
        );
        $DB->delete_records('local_digiuni_rubricator', ['courseid' => $courseid]);
        $DB->delete_records(self::TABLE_EXPERT, ['courseid' => $courseid]);
        $DB->delete_records(expert_account_manager::TABLE_ACCOUNT, ['courseid' => $courseid]);
        $DB->delete_records(self::TABLE_COURSE, ['courseid' => $courseid]);

        foreach ($generateduserids as $userid) {
            $user = $DB->get_record('user', ['id' => (int) $userid]);
            if ($user && !$user->deleted) {
                delete_user($user);
            }
        }
    }

    /**
     * Cleans up user references when a user is deleted.
     *
     * @param int $userid User id.
     */
    public static function delete_user_data(int $userid): void {
        global $DB;

        $DB->delete_records('local_digiuni_rubricator', ['userid' => $userid]);
        $DB->delete_records(self::TABLE_EXPERT, ['userid' => $userid]);
        $DB->delete_records(expert_account_manager::TABLE_ACCOUNT, ['userid' => $userid]);
        $DB->execute('UPDATE {' . self::TABLE_COURSE . '} SET authorid = NULL WHERE authorid = ?', [$userid]);
        $DB->execute('UPDATE {' . self::TABLE_COURSE . '} SET reviewedby = NULL WHERE reviewedby = ?', [$userid]);
    }
}
