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

require_once(__DIR__ . '/../../config.php');

$courseid = optional_param('courseid', 0, PARAM_INT);

if ($courseid) {
    require_login($courseid);
    $context = context_course::instance($courseid);
    require_capability('local/austral:manage', $context);
    $PAGE->set_url('/local/austral/manage_catalog.php', ['courseid' => $courseid]);
    $PAGE->set_context($context);
    $PAGE->set_title(get_string('catalog_title', 'local_austral'));
    $PAGE->set_heading($COURSE->fullname);
    $PAGE->set_pagelayout('course');
} else {
    require_once($CFG->libdir . '/adminlib.php');
    admin_externalpage_setup('local_austral_catalog');
}

$id = optional_param('id', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

$url = new moodle_url('/local/austral/manage_catalog.php', ['courseid' => $courseid]);
$form = new \local_austral\form\catalog_form($url);

// Save logic.
if ($data = $form->get_data()) {
    if ($data->id) {
        $DB->update_record('austral_secciones', $data);
        \core\notification::success(get_string('cat_updated', 'local_austral'));
    } else {
        $DB->insert_record('austral_secciones', $data);
        \core\notification::success(get_string('cat_created', 'local_austral'));
    }
    redirect($url);
}

// Delete logic.
if ($action === 'delete' && $id && confirm_sesskey()) {
    $DB->delete_records('austral_secciones', ['id' => $id]);
    \core\notification::success(get_string('cat_deleted', 'local_austral'));
    redirect($url);
}

// Load data for editing.
if ($id && $action === 'edit') {
    $record = $DB->get_record('austral_secciones', ['id' => $id]);
    $form->set_data($record);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('catalog_master_title', 'local_austral'));
echo $OUTPUT->box(get_string('catalog_info', 'local_austral'), 'mb-4');

// Show form.
$form->display();

// List existing indicators.
echo $OUTPUT->heading(get_string('defined_indicators', 'local_austral'), 3);
$categories = $DB->get_records('austral_secciones');

if ($categories) {
    $table = new html_table();
    $table->head = [get_string('name', 'local_austral'), get_string('description', 'local_austral'), get_string('actions', 'local_austral')];
    $table->attributes['class'] = 'generaltable mt-3';

    foreach ($categories as $cat) {
        $editurl = new moodle_url($url, ['id' => $cat->id, 'action' => 'edit']);
        $deleteurl = new moodle_url($url, ['id' => $cat->id, 'action' => 'delete', 'sesskey' => sesskey()]);

        $actions = html_writer::link($editurl, $OUTPUT->pix_icon('t/edit', get_string('edit'))) . ' ' .
                   html_writer::link($deleteurl, $OUTPUT->pix_icon('t/delete', get_string('delete')), [
                       'onclick' => 'return confirm("' . get_string('delete_confirm', 'local_austral') . '");'
                   ]);

        $table->data[] = [$cat->nombre, $cat->descripcion, $actions];
    }
    echo html_writer::table($table);
}
 else {
    echo $OUTPUT->notification(get_string('no_indicators_defined', 'local_austral'), 'info');
}

echo $OUTPUT->footer();
