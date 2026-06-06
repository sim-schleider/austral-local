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

defined('MOODLE_INTERNAL') || die();

/**
 * Extends the course navigation with Criticality menu items.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_austral_extend_navigation_course($navigation, $course, $context) {
    global $PAGE;

    if (has_capability('local/austral:manage', $context)) {
        // Root node.
        $mainurl = new moodle_url('/local/austral/configure_surveys.php', array('courseid' => $course->id));
        $mainnode = navigation_node::create(
            get_string('pluginname', 'local_austral'),
            $mainurl,
            navigation_node::TYPE_SETTING,
            'local_austral_root',
            'local_austral_root',
            new pix_icon('i/report', '')
        );
        $mainnode->showinflatnavigation = true;

        // Sub-node: Configure Surveys.
        $mainnode->add(
            get_string('configure_surveys', 'local_austral'),
            $mainurl,
            navigation_node::TYPE_SETTING,
            null,
            'local_austral_surveys'
        );

        // Sub-node: Dealbreaker Rules.
        $mainnode->add(
            get_string('manage_dealbreakers', 'local_austral'),
            new moodle_url('/local/austral/manage_dealbreakers.php', array('courseid' => $course->id)),
            navigation_node::TYPE_SETTING,
            null,
            'local_austral_dealbreakers'
        );

        // Sub-node: Indicator Catalog.
        $mainnode->add(
            get_string('manage_catalog', 'local_austral'),
            new moodle_url('/local/austral/manage_catalog.php', array('courseid' => $course->id)),
            navigation_node::TYPE_SETTING,
            null,
            'local_austral_catalog'
        );

        $navigation->add_node($mainnode);
    }
}

/**
 * Get options for a feedback item based on its type.
 *
 * @param stdClass $item The feedback_item record.
 * @return array List of options (value => label).
 */
function local_austral_get_item_options($item) {
    $options = [];
    
    if (in_array($item->typ, ['multichoice', 'multichoicerated', 'check', 'dropdown'])) {
        $presentation = $item->presentation;

        // Strip Moodle prefix (e.g., "r>>>>>").
        $pos = strpos($presentation, '>>>>>');
        if ($pos !== false) {
            $presentation = substr($presentation, $pos + 5);
        }

        if ($item->typ === 'multichoicerated') {
            // Rated: options separated by line, value|label within line.
            $lines = preg_split('/\r\n|\r|\n/', $presentation);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, '<<<<') !== false) continue;
                $parts = explode('|', $line);
                if (count($parts) > 1) {
                    $options[trim($parts[0])] = trim($parts[1]);
                } else {
                    $options[$line] = $line;
                }
            }
        } else {
            // Standard: options separated by "|".
            $presentation = str_replace(["\r\n", "\r", "\n"], '|', $presentation);
            $parts = explode('|', $presentation);
            $i = 1;
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '' || strpos($part, '<<<<') !== false) continue;
                
                // Standard Moodle feedback stores multichoice answers as 1-based index.
                $options[$i] = $part;
                $i++;
            }
        }
    }
    
    return $options;
}

/**
 * Get all feedback items from all feedbacks in a course.
 * 
 * @param int $courseid Course ID.
 * @param int $excludefeedbackid Feedback ID to exclude (optional).
 * @param bool $includeupdates Whether to include questions that are mapped as updates.
 * @return array List of items indexed by their ID.
 */
function local_austral_get_all_feedback_items($courseid, $excludefeedbackid = 0, $includeupdates = false) {
    global $DB;
    $params = ['courseid' => $courseid];
    $exclude_sql = "";
    if ($excludefeedbackid) {
        $params['exfid'] = $excludefeedbackid;
        $exclude_sql = " AND fi.feedback != :exfid";
    }

    $update_filter = $includeupdates ? "" : " AND (p.depende_de_itemid IS NULL OR p.depende_de_itemid = 0)";

    $sql = "SELECT fi.id, fi.name, f.name as feedbackname 
            FROM {feedback_item} fi
            JOIN {feedback} f ON f.id = fi.feedback
            LEFT JOIN {austral_preguntas} p ON p.itemid = fi.id
            WHERE f.course = :courseid
            AND fi.typ NOT IN ('label', 'pagebreak', 'captcha', 'info')
            $update_filter
            $exclude_sql
            ORDER BY f.name ASC, fi.name ASC";
    return $DB->get_records_sql($sql, $params);
}
