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
    /** @var string Table name. */
    private const TABLE = 'local_digiuni_rubricator';

    /**
     * Describes the stored personal data.
     *
     * @param collection $collection Collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            self::TABLE,
            [
                'userid' => 'privacy:metadata:local_digiuni_rubricator:userid',
                'courseid' => 'privacy:metadata:local_digiuni_rubricator:courseid',
                'score' => 'privacy:metadata:local_digiuni_rubricator:score',
                'timemodified' => 'privacy:metadata:local_digiuni_rubricator:timemodified',
            ],
            'privacy:metadata:local_digiuni_rubricator'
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

        $contextlist = new contextlist();
        $courseids = $DB->get_fieldset_select(self::TABLE, 'DISTINCT courseid', 'userid = :userid', ['userid' => $userid]);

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

        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {' . self::TABLE . '} WHERE courseid = :courseid',
            ['courseid' => $context->instanceid]
        );
    }

    /**
     * Exports the user's rubric snapshots.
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

            $records = $DB->get_records(self::TABLE, ['userid' => $userid, 'courseid' => $context->instanceid]);
            foreach ($records as $record) {
                $snapshot = json_decode($record->score, true);
                writer::with_context($context)->export_data(
                    [get_string('privacy:path', 'local_digiuni_rubricator')],
                    (object) [
                        'score' => is_array($snapshot) ? $snapshot : $record->score,
                        'timemodified' => $record->timemodified,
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
            $DB->delete_records(self::TABLE, ['courseid' => $context->instanceid]);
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
            if ($context instanceof \context_course) {
                $DB->delete_records(self::TABLE, ['userid' => $userid, 'courseid' => $context->instanceid]);
            }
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

        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $context->instanceid;
        $DB->delete_records_select(self::TABLE, "courseid = :courseid AND userid $insql", $params);
    }
}
