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
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('courseid', PARAM_INT);
$feedbackid = required_param('feedbackid', PARAM_INT);

require_login($courseid);
$context = context_course::instance($courseid);
require_capability('local/austral:manage', $context);

$feedback = $DB->get_record('feedback', ['id' => $feedbackid], '*', MUST_EXIST);
$url = new moodle_url('/local/austral/configure_feedback.php', ['courseid' => $courseid, 'feedbackid' => $feedbackid]);

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('configure_mapping', 'local_austral', $feedback->name));
$PAGE->set_heading($COURSE->fullname);
$PAGE->set_pagelayout('course');

// --- PROCESSING LOGIC ---

// 1. Save General Mapping
if (optional_param('savequestions', 0, PARAM_INT) && confirm_sesskey()) {
    $mapping = optional_param_array('q', [], PARAM_INT);
    $critical = optional_param_array('crit', [], PARAM_INT);
    $depends = optional_param_array('dep', [], PARAM_INT);
    $values_raw = isset($_POST['val']) && is_array($_POST['val']) ? $_POST['val'] : [];

    $to_process = [];
    foreach ($depends as $itemid => $dep_itemid) {
        $data = new stdClass();
        $data->itemid = $itemid;
        $data->depende_de_itemid = $dep_itemid;
        
        if ($dep_itemid == 0) {
            $data->seccion_id = $mapping[$itemid] ?? 0;
            $data->es_critica = isset($critical[$itemid]) ? 1 : 0;
            
            $val = $values_raw[$itemid] ?? '';
            if (is_array($val)) {
                $clean_vals = [];
                foreach ($val as $v) { $clean_vals[] = clean_param($v, PARAM_RAW); }
                $data->valor_critico = implode(',', $clean_vals);
            } else {
                $data->valor_critico = clean_param($val, PARAM_RAW);
            }
        } else {
            $data->seccion_id = 0;
            $data->es_critica = 0;
            $data->valor_critico = '';
        }
        $to_process[$itemid] = $data;
    }

    // Pass 1: Save originals
    foreach ($to_process as $itemid => $data) {
        if ($data->depende_de_itemid == 0) {
            $record = $DB->get_record('austral_preguntas', ['itemid' => $itemid]);
            if ($record) {
                $data->id = $record->id;
                $DB->update_record('austral_preguntas', $data);
            } else {
                $DB->insert_record('austral_preguntas', $data);
            }
        }
    }

    // Pass 2: Save references
    foreach ($to_process as $itemid => $data) {
        if ($data->depende_de_itemid > 0) {
            $orig = $DB->get_record('austral_preguntas', ['itemid' => $data->depende_de_itemid]);
            if ($orig) {
                $data->seccion_id = $orig->seccion_id;
                $data->es_critica = $orig->es_critica;
                $data->valor_critico = $orig->valor_critico;
            } else {
                $data->seccion_id = 0;
                $data->es_critica = 0;
                $data->valor_critico = '';
            }
            
            $record = $DB->get_record('austral_preguntas', ['itemid' => $itemid]);
            if ($record) {
                $data->id = $record->id;
                $DB->update_record('austral_preguntas', $data);
            } else {
                $DB->insert_record('austral_preguntas', $data);
            }
        }
    }

    \core\notification::success(get_string('mapping_updated', 'local_austral'));
    redirect($url);
}

// --- VISUAL OUTPUT ---

echo $OUTPUT->header();

// Return button
$returnurl = new moodle_url('/local/austral/configure_surveys.php', ['courseid' => $courseid]);
$returnlabel = html_writer::tag('i', '', ['class' => 'fa fa-arrow-left']) . ' ' . get_string('back_to_list', 'local_austral');
echo html_writer::link($returnurl, $returnlabel, ['class' => 'btn btn-secondary mb-3']);

echo html_writer::tag('style', "
    .generaltable { width: 100% !important; margin-bottom: 1rem }
    .mapping-header { margin-bottom: 20px; }
    .options-container {
        max-height: 150px; overflow-y: auto; padding: 10px;
        border: 1px solid #ced4da; border-radius: 4px;
        background-color: #ffffff; width: 100%;
        box-shadow: inset 0 1px 2px rgba(0,0,0,0.075); display: block;
    }
    .options-container label { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 5px; cursor: pointer; font-weight: normal; }
    .options-container label:hover { background-color: #f0f7ff; }
    
    select:disabled, input:disabled {
        background-color: #e9ecef !important;
        opacity: 0.7;
        cursor: not-allowed;
        border-color: #dee2e6 !important;
    }
    .options-container.disabled {
        background-color: #f8f9fa;
        opacity: 0.6;
    }
    .options-container.disabled input {
        cursor: not-allowed;
    }
    .risk-source-info { font-style: italic; color: #17a2b8; }
");

$items = $DB->get_records('feedback_item', ['feedback' => $feedbackid], 'position ASC');
$all_sections = $DB->get_records('austral_secciones');

if (!$all_sections) {
    echo $OUTPUT->notification(get_string('no_indicators', 'local_austral'), 'warning');
    echo $OUTPUT->footer();
    exit;
}

echo html_writer::tag('div', html_writer::tag('h4', get_string('mapping_title', 'local_austral', $feedback->name)), ['class' => 'mapping-header']);

if ($items) {
    echo html_writer::start_tag('form', ['action' => $url->out(), 'method' => 'post']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'courseid', 'value' => $courseid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'feedbackid', 'value' => $feedbackid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'savequestions', 'value' => 1]);

    $table = new html_table();
    $table->head = [get_string('question', 'local_austral'), get_string('reference', 'local_austral'), get_string('indicator', 'local_austral'), get_string('adds_risk', 'local_austral'), get_string('risk_values', 'local_austral')];
    $table->attributes['class'] = 'generaltable align-middle';

    $sec_options = [0 => get_string('unassigned', 'local_austral')];
    foreach ($all_sections as $s) { $sec_options[$s->id] = $s->nombre; }

    $sql_all_items = "SELECT fi.id as itemid, fi.typ, fi.presentation, p.seccion_id, p.es_critica, p.valor_critico
                      FROM {feedback_item} fi
                      LEFT JOIN {austral_preguntas} p ON p.itemid = fi.id
                      JOIN {feedback} f ON f.id = fi.feedback
                      WHERE f.course = :courseid
                      AND fi.typ NOT IN ('label', 'pagebreak', 'captcha', 'info')";
    $all_data = $DB->get_records_sql($sql_all_items, ['courseid' => $courseid]);
    foreach ($all_data as $id => $d) {
        $dummy = new stdClass(); $dummy->typ = $d->typ; $dummy->presentation = $d->presentation;
        $opts = local_austral_get_item_options($dummy);
        $all_data[$id]->options = $opts;
        $all_data[$id]->optionCount = count($opts);
        if (is_null($d->seccion_id)) { $all_data[$id]->seccion_id = 0; $all_data[$id]->es_critica = 0; $all_data[$id]->valor_critico = ''; }
    }
    echo html_writer::tag('script', "const qConfigs = " . json_encode($all_data) . ";");

    $all_course_items = local_austral_get_all_feedback_items($courseid, $feedbackid);
    $dep_options = [0 => get_string('none', 'local_austral')];
    foreach ($all_course_items as $ci) { $dep_options[$ci->id] = "(" . s($ci->feedbackname) . ") " . s($ci->name); }

    foreach ($items as $item) {
        if ($item->typ === 'label' || $item->typ === 'pagebreak') continue;
        $current = $DB->get_record('austral_preguntas', ['itemid' => $item->id]);
        $has_dep = ($current && $current->depende_de_itemid > 0);
        $disp = $has_dep ? ($DB->get_record('austral_preguntas', ['itemid' => $current->depende_de_itemid]) ?: $current) : $current;
        $attrs = $has_dep ? ['class' => 'form-control', 'disabled' => 'disabled'] : ['class' => 'form-control'];
        
        $item_opts = local_austral_get_item_options($item);
        $item_opt_count = count($item_opts);

        $dep_select = html_writer::select($dep_options, "dep[{$item->id}]", $current ? $current->depende_de_itemid : 0, false, [
            'class' => 'form-control form-control-sm', 'style' => 'max-width:200px',
            'data-selfcount' => $item_opt_count,
            'onchange' => "
                let isDep = (this.value != 0); 
                let row = this.closest('tr'); 
                let selfId = this.name.match(/\\d+/)[0];
                let tid = isDep ? this.value : selfId;
                let warning = row.querySelector('.mismatch-warning');
                let riskInfo = row.querySelector('.risk-source-info');
                
                if (qConfigs[tid]) {
                    let c = qConfigs[tid];
                    let s = row.querySelector('select[name^=\"q\"]'); if(s) s.value = c.seccion_id;
                    let r = row.querySelector('input[name^=\"crit\"]'); if(r) r.checked = (c.es_critica == 1);
                    let w = row.querySelector('.risk-values-wrapper');
                    
                    // Check mismatch
                    if (isDep && c.optionCount != this.dataset.selfcount) {
                        warning.style.display = 'block';
                        if(riskInfo) riskInfo.style.display = 'block';
                    } else {
                        warning.style.display = 'none';
                        if(riskInfo) riskInfo.style.display = 'none';
                    }

                    if (Object.keys(c.options).length > 0) {
                        let h = `<div class=\"options-container \${isDep ? 'disabled' : ''}\">`;
                        let v = (c.valor_critico || '').split(',').map(x => x.trim());
                        for (let [val, lab] of Object.entries(c.options)) {
                            let chk = v.includes(val) ? 'checked' : '';
                            let dis = isDep ? 'disabled=\"disabled\"' : '';
                            h += `<label class='mb-0 small'><input type='checkbox' name='val[\${selfId}][]' value='\${val}' \${chk} \${dis}> \${lab}</label>`;
                        }
                        w.querySelector('.inputs-area').innerHTML = h + '</div>';
                    } else {
                        let dis = isDep ? 'disabled=\"disabled\"' : '';
                        w.querySelector('.inputs-area').innerHTML = `<input type=\"text\" name=\"val[\${selfId}]\" value=\"\${c.valor_critico}\" class=\"form-control\" \${dis}>`;
                    }
                } else if (!isDep) {
                    location.reload();
                }
                
                row.querySelectorAll('select:not([name^=\"dep\"]), input:not([name^=\"dep\"]), .options-container').forEach(el => {
                    if (isDep) { el.setAttribute('disabled', 'disabled'); el.classList.add('disabled'); }
                    else { el.removeAttribute('disabled'); el.classList.remove('disabled'); }
                    el.querySelectorAll('input').forEach(i => { if (isDep) i.setAttribute('disabled', 'disabled'); else i.removeAttribute('disabled'); });
                });
            "
        ]);

        $sec_select = html_writer::select($sec_options, "q[{$item->id}]", $disp ? $disp->seccion_id : 0, false, $attrs);
        $is_crit = ($disp && $disp->es_critica) ? 'checked' : '';
        $checkbox = html_writer::empty_tag('input', array_merge(['type' => 'checkbox', 'name' => "crit[{$item->id}]", 'value' => '1'], ($has_dep ? ['disabled' => 'disabled'] : []), ($is_crit ? ['checked' => 'checked'] : [])));
        
        $opts = $item_opts;
        $mismatch = false;
        if ($has_dep) {
            $orig_item = $DB->get_record('feedback_item', ['id' => $current->depende_de_itemid]);
            if ($orig_item) {
                $opts = local_austral_get_item_options($orig_item);
                if (count($opts) != $item_opt_count) $mismatch = true;
            }
        }
        
        $input_html = '';
        $cur_vals = ($disp && $disp->valor_critico) ? explode(',', $disp->valor_critico) : [];
        $cur_vals = array_map('trim', $cur_vals);
        if (!empty($opts)) {
            $input_html .= '<div class="options-container' . ($has_dep ? ' disabled' : '') . '">';
            foreach ($opts as $v => $l) {
                $chk = in_array((string)$v, $cur_vals) ? 'checked' : '';
                $input_html .= "<label class='mb-0 small'>" . html_writer::empty_tag('input', array_merge(['type' => 'checkbox', 'name' => "val[{$item->id}][]", 'value' => s($v)], ($has_dep ? ['disabled' => 'disabled'] : []), ($chk ? ['checked' => 'checked'] : []))) . " ".s($l)."</label>";
            }
            $input_html .= '</div>';
        } else {
            $input_html = html_writer::empty_tag('input', array_merge(['type' => 'text', 'name' => "val[{$item->id}]", 'value' => ($disp ? $disp->valor_critico : '')], $attrs));
        }

        $warning_style = $mismatch ? 'display:block' : 'display:none';
        $warning_html = html_writer::tag('div', html_writer::tag('i', '', ['class' => 'fa fa-exclamation-triangle']) . ' ' . get_string('mismatch_warning', 'local_austral'), ['class' => 'mismatch-warning small text-danger font-weight-bold mt-1', 'style' => $warning_style]);
        
        $risk_info_html = html_writer::tag('div', get_string('original_options', 'local_austral'), ['class' => 'risk-source-info small text-danger mb-1', 'style' => $warning_style]);

        $table->data[] = [
            $item->name . "<br><small class='text-muted'>({$item->typ})</small>", 
            $dep_select . $warning_html, 
            $sec_select, 
            $checkbox, 
            html_writer::tag('div', $risk_info_html . html_writer::tag('div', $input_html, ['class' => 'inputs-area']), ['class' => 'risk-values-wrapper'])
        ];
    }

    echo html_writer::table($table);
    echo html_writer::tag('div', html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('save_mapping', 'local_austral'), 'class' => 'btn btn-success btn-lg']), ['class' => 'mb-3']);
    echo html_writer::end_tag('form');
}

echo $OUTPUT->footer();
