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
 * Privacy provider for the DigiUni rubricator.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {
    /** @var string Score table. */
    private const TABLE_SCORE = 'local_digiuni_rubricator';

    /** @var string Course workflow table. */
    private const TABLE_COURSE = 'local_digiuni_rubr_course';

    /** @var string Expert assignment table. */
    private const TABLE_EXPERT = 'local_digiuni_rubr_expert';

    /** @var string Generated expert account table. */
    private const TABLE_ACCOUNT = 'local_digiuni_rubr_account';

    /**
     * Describes the stored personal data.
     *
     * @param collection $collection Collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            self::TABLE_SCORE,
            [
                'userid' => 'privacy:metadata:local_digiuni_rubricator:userid',
                'courseid' => 'privacy:metadata:local_digiuni_rubricator:courseid',
                'mode' => 'privacy:metadata:local_digiuni_rubricator:mode',
                'score' => 'privacy:metadata:local_digiuni_rubricator:score',
                'timemodified' => 'privacy:metadata:local_digiuni_rubricator:timemodified',
            ],
            'privacy:metadata:local_digiuni_rubricator'
        );

        $collection->add_database_table(
            self::TABLE_COURSE,
            [
                'authorid' => 'privacy:metadata:local_digiuni_rubr_course:authorid',
                'reviewedby' => 'privacy:metadata:local_digiuni_rubr_course:reviewedby',
                'rejectionreason' => 'privacy:metadata:local_digiuni_rubr_course:rejectionreason',
            ],
            'privacy:metadata:local_digiuni_rubr_course'
        );

        $collection->add_database_table(
            self::TABLE_EXPERT,
            [
                'userid' => 'privacy:metadata:local_digiuni_rubr_expert:userid',
                'courseid' => 'privacy:metadata:local_digiuni_rubr_expert:courseid',
                'timemodified' => 'privacy:metadata:local_digiuni_rubr_expert:timemodified',
            ],
            'privacy:metadata:local_digiuni_rubr_expert'
        );

        $collection->add_database_table(
            self::TABLE_ACCOUNT,
            [
                'userid' => 'privacy:metadata:local_digiuni_rubr_account:userid',
                'courseid' => 'privacy:metadata:local_digiuni_rubr_account:courseid',
                'slot' => 'privacy:metadata:local_digiuni_rubr_account:slot',
                'timecreated' => 'privacy:metadata:local_digiuni_rubr_account:timecreated',
                'timesuspended' => 'privacy:metadata:local_digiuni_rubr_account:timesuspended',
                'timemodified' => 'privacy:metadata:local_digiuni_rubr_account:timemodified',
            ],
            'privacy:metadata:local_digiuni_rubr_account'
        );

        return $collection;
    }

    /**
     * Returns course contexts containing data for a user.
     *
     * @param int $userid User id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $sql = "SELECT DISTINCT courseid
                  FROM {" . self::TABLE_SCORE . "}
                 WHERE userid = :scoreuserid
                UNION
                SELECT DISTINCT courseid
                  FROM {" . self::TABLE_COURSE . "}
                 WHERE authorid = :authorid OR reviewedby = :reviewedby
                UNION
                SELECT DISTINCT courseid
                  FROM {" . self::TABLE_EXPERT . "}
                 WHERE userid = :expertuserid
                UNION
                SELECT DISTINCT courseid
                  FROM {" . self::TABLE_ACCOUNT . "}
                 WHERE userid = :accountuserid";
        $courseids = $DB->get_fieldset_sql($sql, [
            'scoreuserid' => $userid,
            'authorid' => $userid,
            'reviewedby' => $userid,
            'expertuserid' => $userid,
            'accountuserid' => $userid,
        ]);

        $contextlist = new contextlist();
        foreach ($courseids as $courseid) {
            try {
                $contextlist->add_context(\context_course::instance((int) $courseid));
            } catch (\dml_missing_record_exception $e) {
                continue;
            }
        }

        return $contextlist;
    }

    /**
     * Adds users who have data in a context.
     *
     * @param userlist $userlist User list.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }

        $params = ['courseid' => $context->instanceid];
        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {' . self::TABLE_SCORE . '} WHERE courseid = :courseid',
            $params
        );
        $userlist->add_from_sql(
            'authorid',
            'SELECT authorid FROM {' . self::TABLE_COURSE . '}
              WHERE courseid = :courseid AND authorid IS NOT NULL',
            $params
        );
        $userlist->add_from_sql(
            'reviewedby',
            'SELECT reviewedby FROM {' . self::TABLE_COURSE . '}
              WHERE courseid = :courseid AND reviewedby IS NOT NULL',
            $params
        );
        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {' . self::TABLE_EXPERT . '} WHERE courseid = :courseid',
            $params
        );
        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {' . self::TABLE_ACCOUNT . '} WHERE courseid = :courseid',
            $params
        );
    }

    /**
     * Exports the user's rubric snapshots, workflow roles and expert assignments.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }
            $courseid = $context->instanceid;

            $records = $DB->get_records(self::TABLE_SCORE, ['userid' => $userid, 'courseid' => $courseid]);
            foreach ($records as $record) {
                $snapshot = json_decode($record->score, true);
                writer::with_context($context)->export_data(
                    [get_string('privacy:path', 'local_digiuni_rubricator'), $record->mode],
                    (object) [
                        'score' => is_array($snapshot) ? $snapshot : $record->score,
                        'mode' => $record->mode,
                        'timemodified' => $record->timemodified,
                    ]
                );
            }

            $workflow = $DB->get_record(self::TABLE_COURSE, ['courseid' => $courseid]);
            if ($workflow && ((int) $workflow->authorid === $userid || (int) $workflow->reviewedby === $userid)) {
                writer::with_context($context)->export_data(
                    [get_string('privacy:path:workflow', 'local_digiuni_rubricator')],
                    (object) [
                        'author' => ((int) $workflow->authorid === $userid),
                        'reviewer' => ((int) $workflow->reviewedby === $userid),
                        'status' => $workflow->status,
                        'rejectionreason' => $workflow->rejectionreason,
                        'timemodified' => $workflow->timemodified,
                    ]
                );
            }

            $assignments = $DB->get_records(self::TABLE_EXPERT, ['userid' => $userid, 'courseid' => $courseid]);
            foreach ($assignments as $assignment) {
                writer::with_context($context)->export_data(
                    [get_string('privacy:path:experts', 'local_digiuni_rubricator')],
                    (object) [
                        'timecreated' => $assignment->timecreated,
                        'timemodified' => $assignment->timemodified,
                    ]
                );
            }

            $accounts = $DB->get_records(self::TABLE_ACCOUNT, ['userid' => $userid, 'courseid' => $courseid]);
            foreach ($accounts as $account) {
                writer::with_context($context)->export_data(
                    [get_string('privacy:path:expertaccounts', 'local_digiuni_rubricator')],
                    (object) [
                        'slot' => $account->slot,
                        'timecreated' => $account->timecreated,
                        'timesuspended' => $account->timesuspended,
                        'timemodified' => $account->timemodified,
                    ]
                );
            }
        }
    }

    /**
     * Deletes all data in a course context.
     *
     * @param \context $context Context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context instanceof \context_course) {
            $courseid = $context->instanceid;
            $DB->delete_records(self::TABLE_SCORE, ['courseid' => $courseid]);
            $DB->delete_records(self::TABLE_EXPERT, ['courseid' => $courseid]);
            $DB->delete_records(self::TABLE_ACCOUNT, ['courseid' => $courseid]);
            $DB->delete_records(self::TABLE_COURSE, ['courseid' => $courseid]);
        }
    }

    /**
     * Deletes data for one user.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }
            $courseid = $context->instanceid;
            $DB->delete_records(self::TABLE_SCORE, ['userid' => $userid, 'courseid' => $courseid]);
            $DB->delete_records(self::TABLE_EXPERT, ['userid' => $userid, 'courseid' => $courseid]);
            $DB->delete_records(self::TABLE_ACCOUNT, ['userid' => $userid, 'courseid' => $courseid]);
            $DB->execute(
                'UPDATE {' . self::TABLE_COURSE . '} SET authorid = NULL WHERE courseid = ? AND authorid = ?',
                [$courseid, $userid]
            );
            $DB->execute(
                'UPDATE {' . self::TABLE_COURSE . '} SET reviewedby = NULL WHERE courseid = ? AND reviewedby = ?',
                [$courseid, $userid]
            );
        }
    }

    /**
     * Deletes data for several users in a course context.
     *
     * @param approved_userlist $userlist Approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'usr');
        $params['courseid'] = $context->instanceid;

        $DB->delete_records_select(self::TABLE_SCORE, "courseid = :courseid AND userid $insql", $params);
        $DB->delete_records_select(self::TABLE_EXPERT, "courseid = :courseid AND userid $insql", $params);
        $DB->delete_records_select(self::TABLE_ACCOUNT, "courseid = :courseid AND userid $insql", $params);
        $DB->execute(
            'UPDATE {' . self::TABLE_COURSE . "} SET authorid = NULL WHERE courseid = :courseid AND authorid $insql",
            $params
        );
        $DB->execute(
            'UPDATE {' . self::TABLE_COURSE . "} SET reviewedby = NULL WHERE courseid = :courseid AND reviewedby $insql",
            $params
        );
    }
}
