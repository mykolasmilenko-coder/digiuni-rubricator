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
 * Upgrade steps for local_digiuni_rubricator.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_digiuni_rubricator_upgrade($oldversion) {
    global $DB, $CFG;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026122200) {
        // Add evaluation mode to existing snapshots; old rows become non-counted self-assessments.
        $table = new xmldb_table('local_digiuni_rubricator');
        $field = new xmldb_field('mode', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'self');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $oldindex = new xmldb_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
        if ($dbman->index_exists($table, $oldindex)) {
            $dbman->drop_index($table, $oldindex);
        }

        $newindex = new xmldb_index('userid_courseid_mode', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'mode']);
        if (!$dbman->index_exists($table, $newindex)) {
            $dbman->add_index($table, $newindex);
        }

        // Course workflow table.
        $workflow = new xmldb_table('local_digiuni_rubr_course');
        if (!$dbman->table_exists($workflow)) {
            $workflow->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $workflow->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $workflow->add_field('authorid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $workflow->add_field('status', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'pending_metadata');
            $workflow->add_field('rejectedstage', XMLDB_TYPE_CHAR, '20', null, null, null, null);
            $workflow->add_field('rejectionreason', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $workflow->add_field('reviewedby', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $workflow->add_field('timereviewed', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $workflow->add_field('outcome', XMLDB_TYPE_CHAR, '16', null, null, null, null);
            $workflow->add_field('timefinalized', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $workflow->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $workflow->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $workflow->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $workflow->add_key('courseid_fk', XMLDB_KEY_FOREIGN_UNIQUE, ['courseid'], 'course', ['id']);
            $workflow->add_key('authorid_fk', XMLDB_KEY_FOREIGN, ['authorid'], 'user', ['id']);
            $workflow->add_key('reviewedby_fk', XMLDB_KEY_FOREIGN, ['reviewedby'], 'user', ['id']);
            $workflow->add_index('status_ix', XMLDB_INDEX_NOTUNIQUE, ['status']);
            $dbman->create_table($workflow);
        }

        // Expert assignments table.
        $experts = new xmldb_table('local_digiuni_rubr_expert');
        if (!$dbman->table_exists($experts)) {
            $experts->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $experts->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $experts->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $experts->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $experts->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $experts->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $experts->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $experts->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $experts->add_index('courseid_userid_uix', XMLDB_INDEX_UNIQUE, ['courseid', 'userid']);
            $dbman->create_table($experts);
        }

        upgrade_plugin_savepoint(true, 2026122200, 'local', 'digiuni_rubricator');
    }

    if ($oldversion < 2026122900) {
        // Keep authors from changing course visibility; only workflow finalization opens the course.
        $editingroleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        if ($editingroleid) {
            $records = $DB->get_records_select(
                'local_digiuni_rubr_course',
                'authorid IS NOT NULL',
                null,
                '',
                'id, courseid'
            );
            foreach ($records as $record) {
                if (!$DB->record_exists('course', ['id' => $record->courseid])) {
                    continue;
                }
                $context = \context_course::instance($record->courseid);
                role_change_permission((int) $editingroleid, $context, 'moodle/course:visibility', CAP_PROHIBIT);
            }
        }
        upgrade_plugin_savepoint(true, 2026122900, 'local', 'digiuni_rubricator');
    }

    if ($oldversion < 2026123000) {
        // Generated anonymous expert accounts.
        $accounts = new xmldb_table('local_digiuni_rubr_account');
        if (!$dbman->table_exists($accounts)) {
            $accounts->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $accounts->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $accounts->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $accounts->add_field('slot', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, null);
            $accounts->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $accounts->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $accounts->add_field('timesuspended', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $accounts->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $accounts->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $accounts->add_key('userid_fk', XMLDB_KEY_FOREIGN_UNIQUE, ['userid'], 'user', ['id']);
            $accounts->add_index('courseid_slot_uix', XMLDB_INDEX_UNIQUE, ['courseid', 'slot']);
            $dbman->create_table($accounts);
        }

        // Legacy manual expert assignments are removed together with expert snapshots.
        // Only workflow courses that already passed the expert stage are reset; published courses
        // without a workflow record are never touched, and real Moodle users are not deleted.
        $records = $DB->get_records_select(
            'local_digiuni_rubr_course',
            'status = :inreview OR status = :reviewed OR (status = :revision AND rejectedstage = :expertise)',
            [
                'inreview' => 'in_review',
                'reviewed' => 'reviewed',
                'revision' => 'revision',
                'expertise' => 'expertise',
            ],
            '',
            'id, courseid, status'
        );
        $courseids = [];
        foreach ($records as $record) {
            $courseids[] = (int) $record->courseid;
        }

        if ($courseids) {
            [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'crs');
            $DB->delete_records_select('local_digiuni_rubr_expert', "courseid $insql", $params);
            $params['mode'] = 'expert';
            $DB->delete_records_select('local_digiuni_rubricator', "courseid $insql AND mode = :mode", $params);
        }

        $now = time();
        require_once($CFG->dirroot . '/course/lib.php');
        foreach ($records as $record) {
            if ($DB->get_field('course', 'visible', ['id' => $record->courseid])) {
                course_change_visibility((int) $record->courseid, false);
            }
            $DB->update_record('local_digiuni_rubr_course', (object) [
                'id' => $record->id,
                'status' => 'ready_for_experts',
                'rejectedstage' => null,
                'rejectionreason' => null,
                'outcome' => null,
                'timefinalized' => null,
                'timemodified' => $now,
            ]);
        }

        upgrade_plugin_savepoint(true, 2026123000, 'local', 'digiuni_rubricator');
    }

    if ($oldversion < 2026123001) {
        // Moodle requires a non-empty email to consider a profile fully set up.
        $records = $DB->get_records_sql(
            "SELECT a.id, a.userid, u.username
               FROM {local_digiuni_rubr_account} a
               JOIN {user} u ON u.id = a.userid
              WHERE u.email = '' OR u.email IS NULL"
        );
        $now = time();
        foreach ($records as $record) {
            $email = strtolower((string) $record->username) . '@example.com';
            $DB->set_field('user', 'email', $email, ['id' => $record->userid]);
            $DB->set_field('user', 'emailstop', 1, ['id' => $record->userid]);
            $DB->set_field('user', 'maildisplay', 0, ['id' => $record->userid]);
            $DB->set_field('user', 'timemodified', $now, ['id' => $record->userid]);
        }
        upgrade_plugin_savepoint(true, 2026123001, 'local', 'digiuni_rubricator');
    }

    if ($oldversion < 2026123002) {
        // Migrate the old default lifetime (7 days) to the new default (30 days).
        if ((int) get_config('local_digiuni_rubricator', 'expertaccountlifetime') === 7) {
            set_config('expertaccountlifetime', 30, 'local_digiuni_rubricator');
        }
        upgrade_plugin_savepoint(true, 2026123002, 'local', 'digiuni_rubricator');
    }

    return true;
}
