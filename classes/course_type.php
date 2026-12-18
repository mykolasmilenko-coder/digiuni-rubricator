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
 * Course type resolution.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator;

defined('MOODLE_INTERNAL') || die();

/**
 * Resolves the rubric course type.
 *
 * Stub: the course custom field is not defined yet. When it is, replace the
 * body of get_type_id() with a lookup through
 * \core_course\customfield\course_handler::create()->get_instance_data($courseid, true).
 * Expected values: 1 = academic course, 2 = micro course.
 */
class course_type {
    /** @var int Academic course type. */
    public const ACADEMIC = 1;

    /** @var int Micro course type. */
    public const MICRO = 2;

    /**
     * Returns the rubric type id for a course.
     *
     * @param int $courseid Course id.
     * @return int
     */
    public static function get_type_id(int $courseid): int {
        // TODO: read the course custom field once its shortname is defined.
        return self::ACADEMIC;
    }
}
