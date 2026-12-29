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
 * Manual enrolment and role helpers for the course workflow.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator;

defined('MOODLE_INTERNAL') || die();

/**
 * Ensures course-level roles/enrolments required by the workflow.
 */
class enrol_helper {
    /**
     * Returns a role id by shortname, throwing if not found.
     *
     * @param string $shortname Role shortname.
     * @return int
     */
    public static function get_role_id(string $shortname): int {
        global $DB;

        $roleid = $DB->get_field('role', 'id', ['shortname' => $shortname]);
        if (!$roleid) {
            throw new \moodle_exception('invalidrole', 'local_digiuni_rubricator', '', $shortname);
        }
        return (int) $roleid;
    }

    /**
     * Returns role ids for several shortnames, ignoring missing roles.
     *
     * @param string[] $shortnames Role shortnames.
     * @return int[]
     */
    public static function get_role_ids(array $shortnames): array {
        global $DB;

        if (empty($shortnames)) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($shortnames, SQL_PARAMS_NAMED, 'roles');
        $ids = $DB->get_fieldset_select('role', 'id', "shortname $insql", $params);
        return array_map('intval', $ids);
    }

    /**
     * Returns (creating if needed) a manual enrolment instance for the course.
     *
     * @param int $courseid Course id.
     * @return \stdClass
     */
    public static function get_manual_instance(int $courseid): \stdClass {
        global $DB;

        require_capability('local/digiuni_rubricator:managecourses', \context_course::instance($courseid));

        $plugin = enrol_get_plugin('manual');
        if (!$plugin) {
            throw new \moodle_exception('manualenrolmissing', 'local_digiuni_rubricator');
        }

        $instances = enrol_get_instances($courseid, false);
        foreach ($instances as $instance) {
            if ($instance->enrol === 'manual') {
                if ((int) $instance->status !== ENROL_INSTANCE_ENABLED) {
                    $plugin->update_status($instance, ENROL_INSTANCE_ENABLED);
                    $instance->status = ENROL_INSTANCE_ENABLED;
                }
                return $instance;
            }
        }

        $course = get_course($courseid);
        $instanceid = $plugin->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'enrolperiod' => 0,
            'roleid' => 0,
            'customint6' => 1,
        ]);
        if (!$instanceid) {
            throw new \moodle_exception('manualenrolmissing', 'local_digiuni_rubricator');
        }

        $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
        return $instance;
    }

    /**
     * Ensures the user is manually enrolled and has the given role in the course.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @param string $roleshortname Role shortname.
     */
    public static function ensure_enrolled(int $courseid, int $userid, string $roleshortname): void {
        global $DB;

        if (!in_array($roleshortname, ['teacher', 'editingteacher'], true)) {
            throw new \moodle_exception('invalidrole', 'local_digiuni_rubricator', '', $roleshortname);
        }
        require_capability('local/digiuni_rubricator:managecourses', \context_course::instance($courseid));

        $roleid = self::get_role_id($roleshortname);
        $instance = self::get_manual_instance($courseid);
        $context = \context_course::instance($courseid);

        $enrolment = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
        if (!$enrolment) {
            $plugin = enrol_get_plugin('manual');
            $plugin->enrol_user($instance, $userid, $roleid, 0, 0, ENROL_USER_ACTIVE);
        } else {
            if ((int) $enrolment->status !== ENROL_USER_ACTIVE) {
                $plugin = enrol_get_plugin('manual');
                $plugin->update_user_enrol($instance, $userid, ENROL_USER_ACTIVE);
            }
            if (!$DB->record_exists('role_assignments', [
                'roleid' => $roleid,
                'userid' => $userid,
                'contextid' => $context->id,
            ])) {
                role_assign($roleid, $userid, $context->id);
            }
        }
    }

    /**
     * Grants course editing access to the author (editingteacher).
     *
     * @param int $courseid Course id.
     * @param int $userid Author user id.
     */
    public static function grant_editing_access(int $courseid, int $userid): void {
        require_capability('local/digiuni_rubricator:managecourses', \context_course::instance($courseid));

        $editingroleid = self::get_role_id('editingteacher');
        $teacherroleid = self::get_role_id('teacher');
        $context = \context_course::instance($courseid);

        self::ensure_enrolled($courseid, $userid, 'editingteacher');

        if (user_has_role_assignment($userid, $teacherroleid, $context->id)) {
            role_unassign($teacherroleid, $userid, $context->id);
        }
        if (!user_has_role_assignment($userid, $editingroleid, $context->id)) {
            role_assign($editingroleid, $userid, $context->id);
        }

        // Authors may edit course content, but only workflow finalization may change course visibility.
        role_change_permission($editingroleid, $context, 'moodle/course:visibility', CAP_PROHIBIT);
    }

    /**
     * Returns whether the user can edit the course (including inherited rights).
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return bool
     */
    public static function can_edit_course(int $courseid, int $userid): bool {
        $context = \context_course::instance($courseid);
        return has_capability('moodle/course:update', $context, $userid);
    }

    /**
     * Returns whether the user has inherited (not course-level) editing rights.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return bool
     */
    public static function has_inherited_editing(int $courseid, int $userid): bool {
        global $DB;

        $context = \context_course::instance($courseid);
        $editingarchetypes = ['manager', 'editingteacher'];
        $roles = get_user_roles($context, $userid, true);
        $archetypes = $DB->get_records_menu('role', null, '', 'id, archetype');
        $parentids = array_map('intval', $context->get_parent_context_ids(true));
        foreach ($roles as $role) {
            if ((int) $role->contextid === (int) $context->id) {
                continue;
            }
            $archetype = $archetypes[$role->roleid] ?? '';
            if (in_array($archetype, $editingarchetypes, true)
                && in_array((int) $role->contextid, $parentids, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Removes course-level editing roles from the user.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     */
    public static function remove_course_editing_roles(int $courseid, int $userid): void {
        global $DB;

        require_capability('local/digiuni_rubricator:managecourses', \context_course::instance($courseid));

        $context = \context_course::instance($courseid);
        $roles = get_user_roles($context, $userid, false);
        $archetypes = $DB->get_records_menu('role', null, '', 'id, archetype');
        foreach ($roles as $role) {
            $archetype = $archetypes[$role->roleid] ?? '';
            if (in_array($archetype, ['manager', 'editingteacher'], true)) {
                role_unassign_all([
                    'roleid' => $role->roleid,
                    'userid' => $userid,
                    'contextid' => $context->id,
                ]);
            }
        }
    }
}
