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
 * Course metadata form built from course custom fields.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Metadata form.
 */
class metadata_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $courseid = (int) $this->_customdata['courseid'];

        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);

        $handler = \core_course\customfield\course_handler::create();
        $handler->instance_form_definition($mform, $courseid);

        $mform->addElement('submit', 'save', get_string('savemetadata', 'local_digiuni_rubricator'));
        $mform->addElement('submit', 'submit', get_string('submit_metadata', 'local_digiuni_rubricator'));
    }

    /**
     * Adds data-dependent custom field elements.
     */
    public function definition_after_data() {
        $handler = \core_course\customfield\course_handler::create();
        $handler->instance_form_definition_after_data($this->_form, (int) $this->_customdata['courseid']);
    }

    /**
     * Validates custom fields.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        $handler = \core_course\customfield\course_handler::create();
        return $handler->instance_form_validation($data, $files);
    }
}
