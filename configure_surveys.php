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

$courseid = required_param('courseid', PARAM_INT);
require_login($courseid);

$context = context_course::instance($courseid);
require_capability('local/austral:manage', $context);

$PAGE->set_url('/local/austral/configure_surveys.php', ['courseid' => $courseid]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('configure_surveys_title', 'local_austral'));
$PAGE->set_heading($COURSE->fullname);
$PAGE->set_pagelayout('course');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('configure_surveys_heading', 'local_austral'));

// Get all feedbacks from this course.
$feedbacks = $DB->get_records('feedback', ['course' => $courseid]);

if ($feedbacks) {
    echo $OUTPUT->box(get_string('configure_surveys_info', 'local_austral'), 'mb-4');
    
    $table = new html_table();
    $table->head = [get_string('survey', 'local_austral'), get_string('action', 'local_austral')];
    $table->attributes['class'] = 'generaltable mt-3';

    foreach ($feedbacks as $f) {
        $configurl = new moodle_url('/local/austral/configure_feedback.php', [
            'courseid' => $courseid,
            'feedbackid' => $f->id
        ]);
        
        $action = html_writer::link($configurl, get_string('configure_indicators', 'local_austral'), ['class' => 'btn btn-primary btn-sm']);
        $table->data[] = [$f->name, $action];
    }
    echo html_writer::table($table);
} else {
    echo $OUTPUT->notification(get_string('no_feedbacks', 'local_austral'), 'info');
}

echo $OUTPUT->footer();
