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
 * Resolves the rubric course type from the course custom field "coursetype".
 *
 * The field is provided by local_digiuni_coursemeta as a select with options
 * (in this order): 1 = Академічний, 2 = Модуль (MOOC), 3 = Micro.
 * The option index is used directly as the rubric type id / file suffix.
 *
 * If the field, its value, or the metadata plugin is not available yet, the
 * method falls back to ACADEMIC (1).
 */
class course_type {
    /** @var int Academic course type. */
    public const ACADEMIC = 1;

    /** @var int MOOC course type. */
    public const MOOC = 2;

    /** @var int Micro course type. */
    public const MICRO = 3;

    /**
     * Returns the rubric type id for a course.
     *
     * @param int $courseid Course id.
     * @return int
     */
    public static function get_type_id(int $courseid): int {
        $handler = \core_course\customfield\course_handler::create();
        foreach ($handler->get_instance_data($courseid, true) as $data) {
            if ($data->get_field()->get('shortname') !== 'coursetype') {
                continue;
            }
            $type = (int) $data->get_value();
            switch ($type) {
                case self::ACADEMIC:
                case self::MOOC:
                case self::MICRO:
                    return $type;
                default:
                    return self::ACADEMIC;
            }
        }
        return self::ACADEMIC;
    }

    /**
     * Returns the human-readable label for a course type.
     *
     * @param int $typeid Course type id.
     * @return string
     */
    public static function get_type_name(int $typeid): string {
        return match ($typeid) {
            self::MOOC => 'Модуль (MOOC)',
            self::MICRO => 'Мікрокурс',
            default => 'Академічний курс',
        };
    }
}
