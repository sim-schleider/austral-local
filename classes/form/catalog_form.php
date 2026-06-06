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
 * @package    local_austral
 * @copyright  2026 Cauquén
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_austral\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->libdir/formslib.php");

class catalog_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'categoryhdr', get_string('add_indicator_hdr', 'local_austral'));

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'nombre', get_string('indicator_name', 'local_austral'), ['size' => '50']);
        $mform->setType('nombre', PARAM_TEXT);
        $mform->addRule('nombre', get_string('name_required', 'local_austral'), 'required', null, 'client');

        $mform->addElement('textarea', 'descripcion', get_string('description', 'local_austral'), ['rows' => '3', 'cols' => '50']);
        $mform->setType('descripcion', PARAM_TEXT);

        $this->add_action_buttons(true, get_string('save_indicator', 'local_austral'));
    }
}
