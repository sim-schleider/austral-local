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

$string['pluginname'] = 'Student Criticality Analysis';
$string['austral:manage'] = 'Manage criticality settings';

$string['indicator_weight'] = 'Indicator weight';
$string['indicator_weight_help'] = 'Defines how critical this indicator is relative to others. A higher value means it has more weight in the final calculation.';
$string['adds_risk'] = 'Adds Risk?';
$string['risk_values'] = 'Risk Value(s)';
$string['dealbreaker'] = 'Dealbreaker?';
$string['db_result'] = 'DB Result';
$string['safe'] = 'SAFE';
$string['critical'] = 'CRITICAL';
$string['multiple_values_help'] = 'For multiple values, separate them with commas. Ex: 1, 2, 3';
$string['reference'] = 'Reference (Original)';

$string['manage_catalog'] = 'Manage Catalog';
$string['manage_dealbreakers'] = 'Dealbreaker Rules';
$string['configure_surveys'] = 'Configure Surveys';
$string['configure_surveys_title'] = 'Configure Survey Criticality';
$string['configure_surveys_heading'] = 'Criticality Configuration by Survey';
$string['configure_surveys_info'] = 'Select a survey to configure its indicators and the criticality of its questions.';
$string['survey'] = 'Survey';
$string['action'] = 'Action';
$string['configure_indicators'] = 'Configure Indicators';
$string['no_feedbacks'] = 'No surveys (Feedback) created in this course.';
$string['configure_mapping'] = 'Configure Mapping: {$a}';
$string['mapping_updated'] = 'Mapping updated and synchronized.';
$string['back_to_list'] = 'Back to survey list';
$string['no_indicators'] = 'No indicators created in the catalog.';
$string['mapping_title'] = 'Indicator Mapping and Cumulative Risk: {$a}';
$string['question'] = 'Question';
$string['indicator'] = 'Indicator';
$string['unassigned'] = '-- Unassigned --';
$string['none'] = '-- None --';
$string['save_mapping'] = 'Save Mapping';
$string['mismatch_warning'] = 'Response mismatch';
$string['original_options'] = 'Original question options';
$string['catalog_title'] = 'Indicator Catalog';
$string['cat_updated'] = 'Indicator updated successfully.';
$string['cat_created'] = 'Indicator created successfully.';
$string['cat_deleted'] = 'Indicator deleted.';
$string['delete_confirm'] = 'Are you sure you want to delete this indicator?';
$string['catalog_master_title'] = 'Master Indicator Catalog';
$string['catalog_info'] = 'Here you can define the general indicators that you will later use in surveys to measure criticality.';
$string['defined_indicators'] = 'Defined Indicators';
$string['name'] = 'Name';
$string['description'] = 'Description';
$string['actions'] = 'Actions';
$string['no_indicators_defined'] = 'No indicators defined yet.';
$string['db_deleted'] = 'Rule deleted.';
$string['db_added'] = 'New rule added.';
$string['db_empty_error'] = 'No rule should be empty.';
$string['db_global_title'] = 'Global Dealbreaker Rules';
$string['db_info'] = 'Rules are evaluated in order. If <b>all</b> conditions of a rule are met, the result is applied.';
$string['add_new_db'] = 'Add New Rule';
$string['add_condition'] = '+ Add Condition';
$string['result'] = 'Result:';
$string['save_db'] = 'Save Rule';
$string['order'] = 'Order';
$string['responses'] = 'Response(s)';
$string['final_result'] = 'Final Result';
$string['delete_db_confirm'] = 'Delete rule?';
$string['no_rules'] = 'No rules defined.';
$string['select_question'] = 'Select question...';
$string['write_value'] = 'Write value...';
$string['add_indicator_hdr'] = 'Add New Indicator';
$string['indicator_name'] = 'Indicator Name';
$string['name_required'] = 'Name is required';
$string['save_indicator'] = 'Save Indicator';
$string['up'] = 'Up';
$string['down'] = 'Down';
