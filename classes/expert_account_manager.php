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
 * Generated anonymous expert account management.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator;

defined('MOODLE_INTERNAL') || die();

/**
 * Creates and manages anonymized expert accounts.
 */
class expert_account_manager {
    /** @var string Generated expert account table. */
    public const TABLE_ACCOUNT = 'local_digiuni_rubr_account';

    /** @var int Default account lifetime in days. */
    public const DEFAULT_LIFETIME_DAYS = 30;

    /** @var string Session key storing one-time generated credentials. */
    private const SESSION_KEY = 'local_digiuni_rubricator_credentials';

    /**
     * Returns the configured account lifetime in days.
     *
     * @return int
     */
    public static function get_lifetime_days(): int {
        $days = (int) get_config('local_digiuni_rubricator', 'expertaccountlifetime');
        return $days > 0 ? $days : self::DEFAULT_LIFETIME_DAYS;
    }

    /**
     * Returns the configured account lifetime in seconds.
     *
     * @return int
     */
    public static function get_lifetime_seconds(): int {
        return self::get_lifetime_days() * DAYSECS;
    }

    /**
     * Returns generated accounts for a course, joined with user records.
     *
     * @param int $courseid Course id.
     * @return \stdClass[]
     */
    public static function get_accounts(int $courseid): array {
        global $DB;

        $sql = "SELECT a.id, a.courseid, a.userid, a.slot, a.timecreated, a.timemodified, a.timesuspended,
                       u.username, u.firstname, u.lastname, u.alternatename, u.middlename,
                       u.firstnamephonetic, u.lastnamephonetic, u.email,
                       u.suspended, u.deleted, u.lastaccess
                  FROM {" . self::TABLE_ACCOUNT . "} a
                  JOIN {user} u ON u.id = a.userid
                 WHERE a.courseid = :courseid
              ORDER BY a.slot, a.id";
        return array_values($DB->get_records_sql($sql, ['courseid' => $courseid]));
    }

    /**
     * Returns a generated account record for a course slot.
     *
     * @param int $courseid Course id.
     * @param int $slot Expert slot (1 or 2).
     * @return \stdClass|null
     */
    public static function get_account_by_slot(int $courseid, int $slot): ?\stdClass {
        global $DB;

        if ($slot < 1 || $slot > expert_manager::MAX_EXPERTS) {
            return null;
        }
        $record = $DB->get_record(self::TABLE_ACCOUNT, ['courseid' => $courseid, 'slot' => $slot]);
        return $record ?: null;
    }

    /**
     * Returns whether a user is a generated expert account.
     *
     * @param int $userid User id.
     * @return bool
     */
    public static function is_generated_user(int $userid): bool {
        global $DB;

        return $DB->record_exists(self::TABLE_ACCOUNT, ['userid' => $userid]);
    }

    /**
     * Generates two anonymous expert accounts for a course.
     *
     * @param int $courseid Course id.
     * @param int $managerid Manager user id.
     * @return array<int, array{slot: int, username: string, password: string, fullname: string}>
     */
    public static function generate_experts(int $courseid, int $managerid): array {
        global $DB, $CFG;

        self::assert_manager($courseid, $managerid);
        if (!is_enabled_auth('manual')) {
            throw new \moodle_exception('manualauthdisabled', 'local_digiuni_rubricator');
        }

        $record = workflow::require_record($courseid);
        if ($record->status !== workflow::STATUS_READY_FOR_EXPERTS) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }
        if (!empty(expert_manager::get_assigned_ids($courseid)) || !empty(self::get_accounts($courseid))) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }

        require_once($CFG->dirroot . '/user/lib.php');

        $transaction = $DB->start_delegated_transaction();
        try {
            $now = time();
            $userids = [];
            $credentials = [];
            for ($slot = 1; $slot <= expert_manager::MAX_EXPERTS; $slot++) {
                $created = self::create_account($courseid, $slot);
                $userids[] = $created['userid'];
                $credentials[] = $created['credential'];
            }

            expert_manager::set_experts($courseid, $userids, $managerid);

            foreach ($credentials as $index => $credential) {
                $slot = $index + 1;
                $DB->insert_record(self::TABLE_ACCOUNT, (object) [
                    'courseid' => $courseid,
                    'userid' => $userids[$index],
                    'slot' => $slot,
                    'timecreated' => $now,
                    'timemodified' => $now,
                    'timesuspended' => null,
                ]);
            }
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
            throw $e;
        }

        return $credentials;
    }

    /**
     * Resets the password for a generated expert account.
     *
     * @param int $courseid Course id.
     * @param int $slot Expert slot (1 or 2).
     * @param int $managerid Manager user id.
     * @return array{slot: int, username: string, password: string, fullname: string}
     */
    public static function reset_password(int $courseid, int $slot, int $managerid): array {
        global $DB;

        self::assert_manager($courseid, $managerid);
        if (!is_enabled_auth('manual')) {
            throw new \moodle_exception('manualauthdisabled', 'local_digiuni_rubricator');
        }
        $record = workflow::require_record($courseid);
        if ($record->status === workflow::STATUS_REVIEWED) {
            throw new \moodle_exception('expertslocked', 'local_digiuni_rubricator');
        }
        if ($record->status !== workflow::STATUS_IN_REVIEW) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }

        $account = self::get_account_by_slot($courseid, $slot);
        if (!$account) {
            throw new \moodle_exception('unknownaccount', 'local_digiuni_rubricator');
        }
        $user = $DB->get_record('user', ['id' => $account->userid], '*', MUST_EXIST);
        if ($user->deleted || $user->suspended || !empty($account->timesuspended)) {
            throw new \moodle_exception('accountblocked', 'local_digiuni_rubricator');
        }

        $password = self::generate_password();
        update_internal_user_password($user, $password);
        \core\session\manager::destroy_user_sessions((int) $user->id);
        $DB->set_field(self::TABLE_ACCOUNT, 'timemodified', time(), ['id' => $account->id]);

        return [
            'slot' => $slot,
            'username' => $user->username,
            'password' => $password,
            'fullname' => fullname($user),
        ];
    }

    /**
     * Recreates a generated expert account in a slot, deleting the old user and evaluation.
     *
     * @param int $courseid Course id.
     * @param int $slot Expert slot (1 or 2).
     * @param int $managerid Manager user id.
     * @return array{slot: int, username: string, password: string, fullname: string}
     */
    public static function recreate_expert(int $courseid, int $slot, int $managerid): array {
        global $DB, $CFG;

        self::assert_manager($courseid, $managerid);
        if (!is_enabled_auth('manual')) {
            throw new \moodle_exception('manualauthdisabled', 'local_digiuni_rubricator');
        }
        $record = workflow::require_record($courseid);
        if ($record->status === workflow::STATUS_REVIEWED) {
            throw new \moodle_exception('expertslocked', 'local_digiuni_rubricator');
        }
        if ($record->status !== workflow::STATUS_IN_REVIEW) {
            throw new \moodle_exception('invalidstatus', 'local_digiuni_rubricator');
        }

        $account = self::get_account_by_slot($courseid, $slot);
        if (!$account) {
            throw new \moodle_exception('unknownaccount', 'local_digiuni_rubricator');
        }

        require_once($CFG->dirroot . '/user/lib.php');

        $transaction = $DB->start_delegated_transaction();
        try {
            $now = time();
            $created = self::create_account($courseid, $slot);
            $olduserid = (int) $account->userid;

            // Remove the old expert evaluation/assignment and fully delete the generated Moodle user.
            $DB->delete_records('local_digiuni_rubricator', [
                'courseid' => $courseid,
                'userid' => $olduserid,
                'mode' => rubric_repository::MODE_EXPERT,
            ]);
            $DB->delete_records(workflow::TABLE_EXPERT, ['courseid' => $courseid, 'userid' => $olduserid]);
            $DB->delete_records(self::TABLE_ACCOUNT, ['id' => $account->id]);
            $olduser = $DB->get_record('user', ['id' => $olduserid]);
            if ($olduser && !$olduser->deleted) {
                delete_user($olduser);
            }

            $DB->insert_record(workflow::TABLE_EXPERT, (object) [
                'courseid' => $courseid,
                'userid' => $created['userid'],
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            $DB->insert_record(self::TABLE_ACCOUNT, (object) [
                'courseid' => $courseid,
                'userid' => $created['userid'],
                'slot' => $slot,
                'timecreated' => $now,
                'timemodified' => $now,
                'timesuspended' => null,
            ]);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
            throw $e;
        }

        return $created['credential'];
    }

    /**
     * Suspends generated accounts whose configured lifetime has expired.
     *
     * @return int Number of accounts suspended.
     */
    public static function suspend_expired_accounts(): int {
        global $DB;

        $cutoff = time() - self::get_lifetime_seconds();
        $sql = "SELECT a.id, a.userid
                  FROM {" . self::TABLE_ACCOUNT . "} a
                  JOIN {user} u ON u.id = a.userid
                 WHERE a.timesuspended IS NULL
                   AND a.timecreated <= :cutoff
                   AND u.suspended = 0
                   AND u.deleted = 0";
        $accounts = $DB->get_records_sql($sql, ['cutoff' => $cutoff]);
        $now = time();
        $count = 0;
        foreach ($accounts as $account) {
            $DB->set_field('user', 'suspended', 1, ['id' => $account->userid]);
            $DB->set_field(self::TABLE_ACCOUNT, 'timesuspended', $now, ['id' => $account->id]);
            $DB->set_field(self::TABLE_ACCOUNT, 'timemodified', $now, ['id' => $account->id]);
            \core\session\manager::destroy_user_sessions((int) $account->userid);
            $count++;
        }
        return $count;
    }

    /**
     * Stores one-time credentials in the current manager session.
     *
     * @param int $courseid Course id.
     * @param array $credentials Credentials to show once.
     */
    public static function store_credentials(int $courseid, array $credentials): void {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
        $_SESSION[self::SESSION_KEY][$courseid] = $credentials;
    }

    /**
     * Returns and clears one-time credentials for the current session.
     *
     * @param int $courseid Course id.
     * @return array
     */
    public static function consume_credentials(int $courseid): array {
        if (!isset($_SESSION) || !is_array($_SESSION) || !isset($_SESSION[self::SESSION_KEY][$courseid])) {
            return [];
        }
        $credentials = $_SESSION[self::SESSION_KEY][$courseid];
        unset($_SESSION[self::SESSION_KEY][$courseid]);
        if (empty($_SESSION[self::SESSION_KEY])) {
            unset($_SESSION[self::SESSION_KEY]);
        }
        return is_array($credentials) ? $credentials : [];
    }

    /**
     * Creates one generated user and enrols them as a non-editing teacher.
     *
     * @param int $courseid Course id.
     * @param int $slot Expert slot.
     * @return array{userid: int, credential: array}
     */
    private static function create_account(int $courseid, int $slot): array {
        global $DB, $CFG;

        [$lastname, $username] = self::generate_identity();
        $password = self::generate_password();
        $firstname = 'Expert';

        $user = (object) [
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'username' => $username,
            'password' => $password,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $username . '@example.com',
            'emailstop' => 1,
            'maildisplay' => 0,
            'autosubscribe' => 0,
            'trackforums' => 0,
            'maildigest' => 0,
            'suspended' => 0,
            'deleted' => 0,
        ];
        $userid = user_create_user($user, true, true);
        enrol_helper::ensure_enrolled($courseid, $userid, 'teacher');

        $createduser = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
        return [
            'userid' => (int) $userid,
            'credential' => [
                'slot' => $slot,
                'username' => $username,
                'password' => $password,
                'fullname' => fullname($createduser),
            ],
        ];
    }

    /**
     * Generates a unique six-digit last name and lowercase username.
     *
     * @return array{0: string, 1: string} Last name and username.
     */
    private static function generate_identity(): array {
        global $DB;

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $lastname = (string) random_int(100000, 999999);
            $username = 'expert' . $lastname;
            if (!$DB->record_exists('user', ['username' => $username])) {
                return [$lastname, $username];
            }
        }
        throw new \moodle_exception('usernamegenerationfailed', 'local_digiuni_rubricator');
    }

    /**
     * Generates a random 12-character password satisfying the site policy.
     *
     * @return string
     */
    private static function generate_password(): string {
        $sets = [
            'ABCDEFGHJKLMNPQRSTUVWXYZ',
            'abcdefghijkmnopqrstuvwxyz',
            '23456789',
            '!@#$%*()-_=+?',
        ];
        $all = implode('', $sets);
        $errmsg = '';
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $chars = [];
            foreach ($sets as $set) {
                $chars[] = $set[random_int(0, strlen($set) - 1)];
            }
            for ($i = count($chars); $i < 12; $i++) {
                $chars[] = $all[random_int(0, strlen($all) - 1)];
            }
            for ($i = count($chars) - 1; $i > 0; $i--) {
                $j = random_int(0, $i);
                $tmp = $chars[$i];
                $chars[$i] = $chars[$j];
                $chars[$j] = $tmp;
            }
            $password = implode('', $chars);
            $errmsg = '';
            if (check_password_policy($password, $errmsg)) {
                return $password;
            }
        }
        throw new \moodle_exception('passwordgenerationfailed', 'local_digiuni_rubricator', '', $errmsg);
    }

    /**
     * Ensures the given user may manage the course workflow.
     *
     * @param int $courseid Course id.
     * @param int $managerid Manager user id.
     */
    private static function assert_manager(int $courseid, int $managerid): void {
        if (!has_capability('local/digiuni_rubricator:managecourses',
                \context_course::instance($courseid), $managerid)) {
            throw new \moodle_exception('notallowed', 'local_digiuni_rubricator');
        }
    }
}
