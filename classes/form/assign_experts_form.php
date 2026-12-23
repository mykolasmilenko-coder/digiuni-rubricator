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
 * Expert assignment form.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_digiuni_rubricator\expert_manager;
use local_digiuni_rubricator\workflow;

/**
 * Assigns up to two experts to a course.
 */
class assign_experts_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $courseid = (int) $this->_customdata['courseid'];
        $options = $this->_customdata['options'] ?? [];

        $mform->addElement('hidden', 'courseid', $courseid);
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('autocomplete', 'experts', get_string('selectexperts', 'local_digiuni_rubricator'),
            $options, ['multiple' => true]);
        $mform->setType('experts', PARAM_INT);

        $this->add_action_buttons(false, get_string('saveexperts', 'local_digiuni_rubricator'));
    }

    /**
     * Validates the selected experts.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $experts = $data['experts'] ?? [];
        if (!is_array($experts)) {
            $experts = [$experts];
        }
        $experts = array_values(array_filter(array_map('intval', $experts)));
        if (count($experts) > expert_manager::MAX_EXPERTS) {
            $errors['experts'] = get_string('toomanyexperts', 'local_digiuni_rubricator');
            return $errors;
        }

        $courseid = (int) ($data['courseid'] ?? 0);
        $authorid = workflow::get_author_id($courseid);
        foreach ($experts as $userid) {
            try {
                expert_manager::validate_expert($courseid, $userid, $authorid);
            } catch (\moodle_exception $e) {
                $errors['experts'] = $e->getMessage();
                break;
            }
        }

        return $errors;
    }
}
