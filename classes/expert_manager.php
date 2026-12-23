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
 * Expert assignment and evaluation progress helpers.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages experts assigned to courses.
 */
class expert_manager {
    /** @var int Maximum experts per course. */
    public const MAX_EXPERTS = 2;

    /**
     * Returns whether the user is assigned as an expert for the course.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return bool
     */
    public static function is_assigned(int $courseid, int $userid): bool {
        global $DB;

        return $DB->record_exists(workflow::TABLE_EXPERT, ['courseid' => $courseid, 'userid' => $userid]);
    }

    /**
     * Returns assigned experts with user names.
     *
     * @param int $courseid Course id.
     * @return \stdClass[]
     */
    public static function get_assigned(int $courseid): array {
        global $DB;

        $sql = "SELECT e.id, e.courseid, e.userid, e.timecreated, e.timemodified,
                       u.firstname, u.lastname, u.alternatename, u.middlename,
                       u.firstnamephonetic, u.lastnamephonetic, u.email
                  FROM {" . workflow::TABLE_EXPERT . "} e
                  JOIN {user} u ON u.id = e.userid
                 WHERE e.courseid = :courseid
              ORDER BY e.id";
        return array_values($DB->get_records_sql($sql, ['courseid' => $courseid]));
    }

    /**
     * Returns assigned expert user ids.
     *
     * @param int $courseid Course id.
     * @return int[]
     */
    public static function get_assigned_ids(int $courseid): array {
        global $DB;

        $ids = $DB->get_fieldset_select(workflow::TABLE_EXPERT, 'userid', 'courseid = :courseid', ['courseid' => $courseid]);
        return array_map('intval', $ids);
    }

    /**
     * Returns assigned experts grouped by course id for a list of courses.
     *
     * @param int[] $courseids Course ids.
     * @return array<int, \stdClass[]>
     */
    public static function get_assigned_for_courses(array $courseids): array {
        global $DB;

        if (empty($courseids)) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'crs');
        $sql = "SELECT e.id, e.courseid, e.userid, e.timecreated, e.timemodified,
                       u.firstname, u.lastname, u.alternatename, u.middlename,
                       u.firstnamephonetic, u.lastnamephonetic, u.email
                  FROM {" . workflow::TABLE_EXPERT . "} e
                  JOIN {user} u ON u.id = e.userid
                 WHERE e.courseid $insql
              ORDER BY e.id";
        $rows = $DB->get_records_sql($sql, $params);
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row->courseid][] = $row;
        }
        return $grouped;
    }

    /**
     * Returns users having any of the given role shortnames in any context.
     *
     * @param string|string[] $roleshortnames Role shortname(s).
     * @param int $excludeid Optional user id to exclude.
     * @return \stdClass[] keyed by user id
     */
    public static function get_role_candidates($roleshortnames, int $excludeid = 0): array {
        global $DB, $CFG;

        $roleids = enrol_helper::get_role_ids((array) $roleshortnames);
        if (empty($roleids)) {
            return [];
        }
        [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'role');
        $params = $roleparams + [
            'guestid' => $CFG->siteguest ?? 0,
        ];
        $exclude = '';
        if ($excludeid) {
            $exclude = ' AND u.id <> :excludeid';
            $params['excludeid'] = $excludeid;
        }

        $sql = "SELECT DISTINCT u.id, u.firstname, u.lastname, u.alternatename, u.middlename,
                       u.firstnamephonetic, u.lastnamephonetic, u.email
                  FROM {user} u
                  JOIN {role_assignments} ra ON ra.userid = u.id
                 WHERE ra.roleid $rolesql
                   AND u.deleted = 0
                   AND u.suspended = 0
                   AND u.id <> :guestid
                   $exclude
              ORDER BY u.lastname, u.firstname";
        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Returns users with the teacher role (non-editing teacher) who can be selected as experts.
     *
     * @param int $excludeid Optional user id to exclude (e.g. author).
     * @return \stdClass[]
     */
    public static function get_teacher_candidates(int $excludeid = 0): array {
        return self::get_role_candidates('teacher', $excludeid);
    }

    /**
     * Returns users with the coursecreator role who can be selected as authors.
     *
     * @param int $excludeid Optional user id to exclude.
     * @return \stdClass[]
     */
    public static function get_coursecreator_candidates(int $excludeid = 0): array {
        return self::get_role_candidates('coursecreator', $excludeid);
    }

    /**
     * Validates that a user can be assigned as an expert.
     *
     * @param int $courseid Course id.
     * @param int $userid Candidate user id.
     * @param int|null $authorid Course author id.
     */
    public static function validate_expert(int $courseid, int $userid, ?int $authorid): void {
        global $DB;

        $user = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
        if ($user->deleted || $user->suspended || isguestuser($user)) {
            throw new \moodle_exception('invalidexpert', 'local_digiuni_rubricator');
        }
        if ($authorid && $userid === $authorid) {
            throw new \moodle_exception('expertauthor', 'local_digiuni_rubricator');
        }

        $teacherroleid = enrol_helper::get_role_id('teacher');
        if (!user_has_role_assignment($userid, $teacherroleid)) {
            throw new \moodle_exception('expertnotteacher', 'local_digiuni_rubricator');
        }
    }

    /**
     * Replaces the expert list for a course.
     *
     * @param int $courseid Course id.
     * @param int[] $userids Selected expert user ids.
     * @param int $managerid Manager user id.
     * @return array{status: string, outcome: string|null}
     */
    public static function set_experts(int $courseid, array $userids, int $managerid): array {
        global $DB;

        if (!has_capability('local/digiuni_rubricator:managecourses', \context_course::instance($courseid), $managerid)) {
            throw new \moodle_exception('notallowed', 'local_digiuni_rubricator');
        }

        $record = workflow::require_record($courseid);
        if ($record->status === workflow::STATUS_REVIEWED) {
            throw new \moodle_exception('expertslocked', 'local_digiuni_rubricator');
        }
        if (!in_array($record->status, [workflow::STATUS_READY_FOR_EXPERTS, workflow::STATUS_IN_REVIEW], true)) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }

        $selected = [];
        foreach ($userids as $userid) {
            $userid = (int) $userid;
            if ($userid > 0) {
                $selected[$userid] = $userid;
            }
        }
        $selected = array_values($selected);
        if (count($selected) > self::MAX_EXPERTS) {
            throw new \moodle_exception('toomanyexperts', 'local_digiuni_rubricator');
        }

        $authorid = !empty($record->authorid) ? (int) $record->authorid : null;
        foreach ($selected as $userid) {
            self::validate_expert($courseid, $userid, $authorid);
        }

        $current = self::get_assigned_ids($courseid);
        $added = array_diff($selected, $current);
        $removed = array_diff($current, $selected);

        $now = time();
        foreach ($added as $userid) {
            enrol_helper::ensure_enrolled($courseid, $userid, 'teacher');
            $DB->insert_record(workflow::TABLE_EXPERT, (object) [
                'courseid' => $courseid,
                'userid' => $userid,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        foreach ($removed as $userid) {
            $DB->delete_records(workflow::TABLE_EXPERT, ['courseid' => $courseid, 'userid' => $userid]);
            // Remove a stale expert evaluation so a later re-assignment starts fresh.
            $DB->delete_records('local_digiuni_rubricator', [
                'courseid' => $courseid,
                'userid' => $userid,
                'mode' => rubric_repository::MODE_EXPERT,
            ]);
        }

        $record->status = count($selected) > 0 ? workflow::STATUS_IN_REVIEW : workflow::STATUS_READY_FOR_EXPERTS;
        $record->rejectedstage = null;
        $record->rejectionreason = null;
        $record->outcome = null;
        $record->timefinalized = null;
        $record->timemodified = $now;
        $DB->update_record(workflow::TABLE_COURSE, $record);

        $outcome = workflow::check_finalization($courseid);
        $status = $DB->get_field(workflow::TABLE_COURSE, 'status', ['courseid' => $courseid]) ?: $record->status;

        return ['status' => $status, 'outcome' => $outcome];
    }

    /**
     * Returns evaluation progress for a course.
     *
     * @param int $courseid Course id.
     * @return array
     */
    public static function get_progress(int $courseid): array {
        $experts = self::get_assigned($courseid);
        $definition = rubric_repository::load_definition(course_type::get_type_id($courseid));
        $status = workflow::get_status($courseid);
        $result = [
            'assigned' => count($experts),
            'completed' => 0,
            'experts' => [],
        ];

        foreach ($experts as $expert) {
            $record = rubric_repository::get_snapshot_record(
                (int) $expert->userid,
                $courseid,
                rubric_repository::MODE_EXPERT
            );
            $snapshot = $record ? rubric_repository::get_snapshot(
                (int) $expert->userid,
                $courseid,
                rubric_repository::MODE_EXPERT
            ) : null;
            // Once finalized, judge completeness by the snapshot's own rubric version
            // so later criteria edits do not make a completed review look partial.
            $complete = ($status === workflow::STATUS_REVIEWED && $snapshot)
                ? rubric_repository::is_complete($snapshot, $snapshot)
                : rubric_repository::is_complete($snapshot, $definition);
            if ($complete) {
                $result['completed']++;
            }

            $score = null;
            $max = null;
            $pass = (int) $definition['pass'];
            $critical = 0;
            if ($snapshot) {
                $score = (int) ($snapshot['evaluation']['score']
                    ?? rubric_repository::compute_score($snapshot['criterias']));
                $max = rubric_repository::max_score($snapshot['criterias']);
                $pass = (int) ($snapshot['pass'] ?? $definition['pass']);
                foreach ($snapshot['criterias'] as $criterion) {
                    $variant = $criterion['evaluation']['variant'] ?? null;
                    if ($variant !== null && (int) $variant < (int) $criterion['threshold']) {
                        $critical++;
                    }
                }
            }

            $result['experts'][] = [
                'userid' => (int) $expert->userid,
                'fullname' => fullname($expert),
                'complete' => $complete,
                'started' => $snapshot !== null,
                'score' => $score,
                'max' => $max,
                'pass' => $pass,
                'critical' => $critical,
                'timemodified' => $record ? (int) $record->timemodified : null,
            ];
        }

        return $result;
    }

    /**
     * Returns the rating display string: "—" or "X из 2".
     *
     * @param array $progress Result of get_progress().
     * @return string
     */
    public static function format_ratings(array $progress): string {
        if (empty($progress['assigned'])) {
            return '—';
        }
        return $progress['completed'] . ' ' . get_string('of', 'local_digiuni_rubricator') . ' ' . self::MAX_EXPERTS;
    }

    /**
     * Returns expert names joined with " / " or "—".
     *
     * @param \stdClass[] $experts Assigned experts.
     * @return string
     */
    public static function format_names(array $experts): string {
        if (empty($experts)) {
            return '—';
        }
        $names = [];
        foreach ($experts as $expert) {
            $names[] = fullname($expert);
        }
        return implode(' / ', $names);
    }
}
