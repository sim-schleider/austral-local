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
require_once(__DIR__ . '/lib.php');

$courseid = required_param('courseid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

require_login($courseid);
$context = context_course::instance($courseid);
require_capability('local/austral:manage', $context);

$url = new moodle_url('/local/austral/manage_dealbreakers.php', ['courseid' => $courseid]);

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('manage_dealbreakers', 'local_austral'));
$PAGE->set_heading($COURSE->fullname);
$PAGE->set_pagelayout('course');

// --- PROCESSING LOGIC ---

// 1. Delete Complete Rule
if ($action === 'deletedb' && confirm_sesskey()) {
    $dbid = required_param('dbid', PARAM_INT);
    $DB->delete_records('austral_dealbreaker_items', ['dealbreaker_id' => $dbid]);
    $DB->delete_records('austral_dealbreakers', ['id' => $dbid]);
    \core\notification::success(get_string('db_deleted', 'local_austral'));
    redirect($url);
}

// 2. Move Rule (Priority)
if (($action === 'moveupdb' || $action === 'movedowndb') && confirm_sesskey()) {
    $dbid = required_param('dbid', PARAM_INT);
    
    // Get all rules, ordered, and ensure they are sequential.
    $all = $DB->get_records('austral_dealbreakers', null, 'sortorder ASC, id ASC');
    $seq = 1;
    foreach ($all as $k => $v) {
        $all[$k]->sortorder = $seq++;
    }
    
    $ids = array_keys($all);
    $current_index = array_search($dbid, $ids);
    
    if ($action === 'moveupdb' && $current_index > 0) {
        $prev_id = $ids[$current_index - 1];
        
        $temp = $all[$dbid]->sortorder;
        $all[$dbid]->sortorder = $all[$prev_id]->sortorder;
        $all[$prev_id]->sortorder = $temp;
    } else if ($action === 'movedowndb' && $current_index < count($ids) - 1) {
        $next_id = $ids[$current_index + 1];
        
        $temp = $all[$dbid]->sortorder;
        $all[$dbid]->sortorder = $all[$next_id]->sortorder;
        $all[$next_id]->sortorder = $temp;
    }
    
    // Save all changes.
    foreach ($all as $rec) {
        $DB->update_record('austral_dealbreakers', $rec);
    }
    
    redirect($url);
}

// 3. Save New Rule
if (optional_param('savedb', 0, PARAM_INT) && confirm_sesskey()) {
    $estado = required_param('db_estado', PARAM_INT);
    $items_raw = isset($_POST['items']) ? $_POST['items'] : [];

    if (!empty($items_raw)) {
        $sql = "SELECT MAX(sortorder) FROM {austral_dealbreakers}";
        $max = $DB->get_field_sql($sql) ?: 0;

        $db_obj = new stdClass();
        $db_obj->estado_resultado = $estado;
        $db_obj->sortorder = $max + 1;
        $dbid = $DB->insert_record('austral_dealbreakers', $db_obj);

        foreach ($items_raw as $itemid => $vals) {
            if (empty($itemid)) continue;
            $item_obj = new stdClass();
            $item_obj->dealbreaker_id = $dbid;
            $item_obj->itemid = $itemid;
            if (is_array($vals)) {
                $item_obj->valor_critico = implode(',', array_map('clean_param', $vals, array_fill(0, count($vals), PARAM_RAW)));
            } else {
                $item_obj->valor_critico = clean_param($vals, PARAM_RAW);
            }
            $DB->insert_record('austral_dealbreaker_items', $item_obj);
        }
        \core\notification::success(get_string('db_added', 'local_austral'));
    } else {
        \core\notification::error(get_string('db_empty_error', 'local_austral'));
    }
    redirect($url);
}

echo $OUTPUT->header();

echo html_writer::tag('style', "
    .badge-and { background: #6c757d; color: #fff; padding: 2px 6px; border-radius: 3px; font-size: 0.7em; margin: 5px 0; display: block; width: max-content; }
    .condition-compact { padding: 5px 0; }
    .condition-compact:last-child { border-bottom: none; }
    .new-rule-table { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 15px; margin-bottom: 30px; }
    .options-container {
        max-height: 150px; overflow-y: auto; padding: 10px;
        border: 1px solid #ced4da; border-radius: 4px;
        background-color: #ffffff; width: 100%;
        box-shadow: inset 0 1px 2px rgba(0,0,0,0.075); display: block;
    }
");

echo $OUTPUT->heading(get_string('db_global_title', 'local_austral'));
echo $OUTPUT->box(get_string('db_info', 'local_austral'), 'mb-4 info');

// --- 1. FORM FOR NEW RULE ---
echo html_writer::start_tag('div', ['class' => 'new-rule-table']);
echo html_writer::tag('h6', get_string('add_new_db', 'local_austral'), ['class' => 'mb-3 text-muted']);
echo html_writer::start_tag('form', ['action' => $url->out(), 'method' => 'post']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'savedb', 'value' => 1]);

echo html_writer::start_tag('div', ['id' => 'conditions-container']);
echo html_writer::end_tag('div');

echo html_writer::tag('button', get_string('add_condition', 'local_austral'), ['type' => 'button', 'class' => 'btn btn-outline-secondary btn-sm mb-3', 'id' => 'add-condition-btn']);

echo html_writer::start_tag('div', ['class' => 'd-flex align-items-center gap-2 pt-2 border-top']);
echo '<span>' . get_string('result', 'local_austral') . '</span>';
echo html_writer::select([1 => get_string('critical', 'local_austral'), 0 => get_string('safe', 'local_austral')], 'db_estado', 1, false, ['class' => 'form-control form-control-sm', 'style' => 'width: auto']);
echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('save_db', 'local_austral'), 'class' => 'btn btn-primary btn-sm ml-auto']);
echo html_writer::end_tag('div');

echo html_writer::end_tag('form');
echo html_writer::end_tag('div');

// --- 2. TABLE LISTING ---
$table = new html_table();
$table->head = [get_string('order', 'local_austral'), get_string('survey', 'local_austral'), get_string('question', 'local_austral'), get_string('responses', 'local_austral'), get_string('final_result', 'local_austral'), get_string('actions', 'local_austral')];
$table->attributes['class'] = 'generaltable align-middle w-100';

$dealbreakers = $DB->get_records('austral_dealbreakers', null, 'sortorder ASC');

if ($dealbreakers) {
    foreach ($dealbreakers as $db) {
        $items = $DB->get_records_sql("
            SELECT dbi.*, fi.name as itemname, f.name as feedbackname 
            FROM {austral_dealbreaker_items} dbi
            JOIN {feedback_item} fi ON fi.id = dbi.itemid
            JOIN {feedback} f ON f.id = fi.feedback
            WHERE dbi.dealbreaker_id = :dbid", ['dbid' => $db->id]);

        $res_label = ($db->estado_resultado == 1) ? 
            html_writer::span(get_string('critical', 'local_austral'), 'badge badge-danger') : 
            html_writer::span(get_string('safe', 'local_austral'), 'badge badge-success');

        $actions = html_writer::start_tag('div', ['class' => 'action-icons', 'style' => 'display: flex; gap: 8px; justify-content: center; align-items: center;']);
        
        // Order buttons.
        $all_ids = array_keys($dealbreakers);
        $curr_idx = array_search($db->id, $all_ids);

        if ($curr_idx > 0) {
            $upurl = new moodle_url($url, ['action' => 'moveupdb', 'dbid' => $db->id, 'sesskey' => sesskey()]);
            $actions .= html_writer::link($upurl, $OUTPUT->pix_icon('t/up', get_string('up')));
        } else {
            $actions .= $OUTPUT->pix_icon('t/up', '', 'moodle', ['class' => 'text-muted']);
        }

        if ($curr_idx < count($all_ids) - 1) {
            $downurl = new moodle_url($url, ['action' => 'movedowndb', 'dbid' => $db->id, 'sesskey' => sesskey()]);
            $actions .= html_writer::link($downurl, $OUTPUT->pix_icon('t/down', get_string('down')));
        } else {
            $actions .= $OUTPUT->pix_icon('t/down', '', 'moodle', ['class' => 'text-muted']);
        }

        $delurl = new moodle_url($url, ['action' => 'deletedb', 'dbid' => $db->id, 'sesskey' => sesskey()]);
        $actions .= html_writer::link($delurl, $OUTPUT->pix_icon('t/delete', get_string('delete')), ['onclick' => "return confirm('" . get_string('delete_db_confirm', 'local_austral') . "');"]);
        $actions .= html_writer::end_tag('div');

        $count = count($items);
        $first = true;
        
        foreach ($items as $it) {
            $row = new html_table_row();
            
            if ($first) {
                $cell_order = new html_table_cell($db->sortorder);
                $cell_order->rowspan = $count;
                $cell_order->style = 'vertical-align: middle; text-align: center;';
                $row->cells[] = $cell_order;
            }
            
            $row->cells[] = new html_table_cell("<div class='text-muted'>{$it->feedbackname}</div>");
            $row->cells[] = new html_table_cell($it->itemname);
            $row->cells[] = new html_table_cell("<code>" . s($it->valor_critico) . "</code>");
            
            if ($first) {
                $cell_res = new html_table_cell($res_label);
                $cell_res->rowspan = $count;
                $cell_res->style = 'vertical-align: middle; text-align: center;';
                $row->cells[] = $cell_res;
                
                $cell_actions = new html_table_cell($actions);
                $cell_actions->rowspan = $count;
                $cell_actions->style = 'vertical-align: middle;';
                $row->cells[] = $cell_actions;
                
                $first = false;
            }
            
            $table->data[] = $row;
        }
    }
    echo html_writer::table($table);
} else {
    echo $OUTPUT->notification(get_string('no_rules', 'local_austral'), 'info');
}

// --- JS ---
// Include all questions (base and updates) in the picker.
$all_course_items = local_austral_get_all_feedback_items($courseid, 0, true);
$js_items = [];
foreach ($all_course_items as $ci) {
    $js_items[$ci->id] = ['name' => "({$ci->feedbackname}) {$ci->name}"];
}
$sql_opts = "SELECT id, typ, presentation FROM {feedback_item} WHERE feedback IN (SELECT id FROM {feedback} WHERE course = :cid)";
$raw_opts = $DB->get_records_sql($sql_opts, ['cid' => $courseid]);
foreach($raw_opts as $ro) { if (isset($js_items[$ro->id])) $js_items[$ro->id]['options'] = local_austral_get_item_options($ro); }

$items_json = json_encode($js_items);
$str_select = get_string('select_question', 'local_austral');
$str_write = get_string('write_value', 'local_austral');

echo html_writer::tag('script', "
    const courseItems = $items_json;
    const container = document.getElementById('conditions-container');
    const addBtn = document.getElementById('add-condition-btn');

    function createConditionRow() {
        const row = document.createElement('div');
        row.className = 'd-flex align-items-center gap-2 mb-2 pb-2 border-bottom';
        
        let selectHtml = `<select class='form-control form-control-sm' style='width: 350px; flex: none;'>
            <option value=''>$str_select</option>`;
        for (let [id, data] of Object.entries(courseItems)) { selectHtml += `<option value='\${id}'>\${data.name}</option>`; }
        selectHtml += `</select>`;

        row.innerHTML = `
            \${selectHtml}
            <div class='val-area' style='flex: 3'></div>
            <button type='button' class='btn btn-link text-danger p-0' onclick='this.parentElement.remove()'>
                <i class='fa fa-times'></i>
            </button>
        `;

        const select = row.querySelector('select');
        select.onchange = (e) => {
            const itemId = e.target.value;
            const valDiv = row.querySelector('.val-area');
            if (!itemId) { valDiv.innerHTML = ''; return; }
            
            const itemData = courseItems[itemId];
            if (Object.keys(itemData.options).length > 0) {
                let h = '<div class=\"options-container\">';
                for (let [v, l] of Object.entries(itemData.options)) {
                    h += `<label class='d-block small mb-1'><input type='checkbox' name='items[\${itemId}][]' value='\${v}'> \${l}</label>`;
                }
                valDiv.innerHTML = h + '</div>';
            } else {
                valDiv.innerHTML = `<input type='text' name='items[\${itemId}]' class='form-control form-control-sm' placeholder='$str_write'>`;
            }
        };
        container.appendChild(row);
    }
    addBtn.onclick = createConditionRow;
    createConditionRow();
");

echo $OUTPUT->footer();
