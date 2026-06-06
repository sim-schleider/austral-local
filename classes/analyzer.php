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

namespace local_austral;

defined('MOODLE_INTERNAL') || die();

/**
 * Class responsible for processing and calculating student criticality.
 */
class analyzer {

    /**
     * Processes a specific feedback submission and updates criticality status.
     * 
     * @param int $completedid ID from the feedback_completed table.
     */
    public static function process_completed_submission($completedid) {
        global $DB;
        
        $completed = $DB->get_record('feedback_completed', ['id' => $completedid], '*', MUST_EXIST);
        $feedbackid = $completed->feedback;
        $userid = $completed->userid;

        // 1. Get general question mapping (cumulative risk) for this feedback.
        $sql_map = "SELECT p.* 
                    FROM {austral_preguntas} p
                    JOIN {feedback_item} fi ON fi.id = p.itemid
                    WHERE fi.feedback = :fid";
        $questions_config = $DB->get_records_sql($sql_map, ['fid' => $feedbackid]);
        
        // 2. Get actual student responses for THIS submission.
        $local_responses = $DB->get_records('feedback_value', ['completed' => $completedid]);
        $mapped_values = [];
        foreach ($local_responses as $r) { $mapped_values[$r->item] = $r->value; }

        // --- REFERENCE RESOLUTION ---
        $courseid = $DB->get_field('feedback', 'course', ['id' => $feedbackid]);
        if ($questions_config) {
            foreach ($questions_config as $p) {
                if ($p->depende_de_itemid > 0) {
                    // If current submission skipped an update question, inherit the last known value from the chain.
                    if (!isset($mapped_values[$p->itemid]) || $mapped_values[$p->itemid] === '') {
                        $ref_val = self::get_most_recent_value($p->depende_de_itemid, $userid, $courseid);
                        if ($ref_val !== false) {
                            $mapped_values[$p->itemid] = $ref_val;
                        }
                    }
                }
            }
        }

        // --- GLOBAL DEALBREAKER EVALUATION ---
        $global_db_triggered = false;
        $global_db_state = 0;

        $rules = $DB->get_records('austral_dealbreakers', null, 'sortorder ASC');
        foreach ($rules as $rule) {
            $conditions = $DB->get_records('austral_dealbreaker_items', ['dealbreaker_id' => $rule->id]);
            $all_conditions_met = true;

            foreach ($conditions as $cond) {
                // Find the value for this specific question. 
                // get_most_recent_value handles the update chain (mapping links).
                $current_val = null;
                if (isset($mapped_values[$cond->itemid])) {
                    $current_val = $mapped_values[$cond->itemid];
                } else {
                    $current_val = self::get_most_recent_value($cond->itemid, $userid, $courseid);
                }

                if ($current_val === null) {
                    $all_conditions_met = false;
                    break;
                }

                $trigger_vals = array_map('trim', explode(',', $cond->valor_critico));
                if (!in_array((string)$current_val, $trigger_vals)) {
                    $all_conditions_met = false;
                    break;
                }
            }

            if ($all_conditions_met) {
                $global_db_triggered = true;
                $global_db_state = $rule->estado_resultado;
                break; // First matching rule takes precedence.
            }
        }

        // --- INDICATOR EVALUATION (CUMULATIVE RISK) ---
        if ($questions_config) {
            $indicators_affected = [];
            foreach ($questions_config as $p) {
                if ($p->seccion_id > 0) {
                    $indicators_affected[$p->seccion_id]['preguntas'][] = $p;
                }
            }

            foreach ($indicators_affected as $indicator_id => $data) {
                $questions = $data['preguntas'];
                $triggered_critical = 0;
                $indicator_total = count($questions);

                foreach ($questions as $p) {
                    $v = $mapped_values[$p->itemid] ?? null;
                    if ($v !== null) {
                        $trigger_vals = array_map('trim', explode(',', $p->valor_critico));
                        if (in_array((string)$v, $trigger_vals)) {
                            $triggered_critical++;
                        }
                    }
                }
                
                // Final result logic for indicator.
                $is_critical = ($triggered_critical > ($indicator_total / 2)) ? 1 : 0;
            }
        }
    }

    /**
     * Search for the most recent response from a user to a specific item or any of its linked updates.
     *
     * @param int $itemid The base item ID or update item ID.
     * @param int $userid Moodle user ID.
     * @param int $courseid Moodle course ID.
     * @return string|false The most recent value found.
     */
    private static function get_most_recent_value($itemid, $userid, $courseid) {
        global $DB;

        // 1. Determine the base item. 
        // If this item is an update, 'depende_de_itemid' points to the original base.
        $baseid = $DB->get_field('austral_preguntas', 'depende_de_itemid', ['itemid' => $itemid]) ?: $itemid;

        // 2. Identify the full chain: the base and all items that list it as a dependency.
        $related_ids = $DB->get_fieldset_select('austral_preguntas', 'itemid', 'depende_de_itemid = :baseid', ['baseid' => $baseid]);
        $related_ids[] = $baseid;

        // 3. Query the latest value among all related item IDs in this course.
        list($insql, $inparams) = $DB->get_in_or_equal($related_ids, SQL_PARAMS_NAMED, 'ritem');
        $params = array_merge($inparams, [
            'userid' => $userid,
            'courseid' => $courseid
        ]);

        $sql = "SELECT v.value 
                FROM {feedback_value} v
                JOIN {feedback_completed} c ON c.id = v.completed
                JOIN {feedback} f ON f.id = c.feedback
                WHERE v.item $insql
                AND c.userid = :userid 
                AND f.course = :courseid
                ORDER BY c.timemodified DESC";

        return $DB->get_field_sql($sql, $params, IGNORE_MULTIPLE);
    }
}
