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
 * Single Box form definition.
 *
 * @package    mod_clickableboxes
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_clickableboxes\form;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

/**
 * Single Box form definition.
 *
 * @package    mod_clickableboxes
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class edit_box_form extends \moodleform {
    /**
     * Box edit form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('text', 'boxname', get_string('boxname', 'clickableboxes'), ['size' => '64']);
        $mform->setType('boxname', PARAM_TEXT);

        $mform->addElement('checkbox', 'showboxname', get_string('showboxname', 'clickableboxes'));
        $mform->setDefault('showboxname', 1);

        $mform->addElement('text', 'boxlink', get_string('boxlink', 'clickableboxes'), ['size' => '64']);
        $mform->setType('boxlink', PARAM_RAW);

        $mform->addElement('select', 'boxlinktarget', get_string('boxlinktarget', 'clickableboxes'), [
            1 => get_string('newwindow', 'clickableboxes'),
            0 => get_string('samewindow', 'clickableboxes'),
        ]);
        $mform->setDefault('boxlinktarget', 1);

        $mform->addElement('filemanager', 'boximage', get_string('boximage', 'clickableboxes'), null, [
            'subdirs' => 0, 'maxfiles' => 1, 'accepted_types' => 'web_image',
        ]);

        $mform->addElement('text', 'boximagealt', get_string('boximagealt', 'clickableboxes'), ['size' => '64']);
        $mform->setType('boximagealt', PARAM_TEXT);

        $mform->addElement('editor', 'content', get_string('boxcontent', 'clickableboxes'), null, ['subdirs' => 1]);

        $this->add_action_buttons(true, get_string('savechanges', 'core'));
    }
}
