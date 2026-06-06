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

$string['pluginname'] = 'Análisis de Criticidad Estudiantil';
$string['austral:manage'] = 'Gestionar configuración de criticidad';

$string['indicator_weight'] = 'Peso del indicador';
$string['indicator_weight_help'] = 'Define qué tan crítico es este indicador respecto a los demás. Un valor más alto significa que tiene más peso en el cálculo final.';
$string['adds_risk'] = '¿Suma Riesgo?';
$string['risk_values'] = 'Valores de Riesgo';
$string['dealbreaker'] = '¿Dealbreaker?';
$string['db_result'] = 'Resultado DB';
$string['safe'] = 'SEGURO';
$string['critical'] = 'CRÍTICO';
$string['multiple_values_help'] = 'Para múltiples valores, sepáralos con comas. Ej: 1, 2, 3';
$string['reference'] = 'Referencia (Original)';

$string['manage_catalog'] = 'Gestionar Catálogo';
$string['manage_dealbreakers'] = 'Reglas Determinantes';
$string['configure_surveys'] = 'Configurar Encuestas';
$string['configure_surveys_title'] = 'Configurar Criticidad de Encuestas';
$string['configure_surveys_heading'] = 'Configuración de Criticidad por Encuesta';
$string['configure_surveys_info'] = 'Seleccioná una encuesta para configurar sus indicadores y la criticidad de sus preguntas.';
$string['survey'] = 'Encuesta';
$string['action'] = 'Acción';
$string['configure_indicators'] = 'Configurar Indicadores';
$string['no_feedbacks'] = 'No hay encuestas (Feedback) creadas en este curso.';
$string['configure_mapping'] = 'Configurar Mapeo: {$a}';
$string['mapping_updated'] = 'Mapeo actualizado y sincronizado.';
$string['back_to_list'] = 'Volver a la lista de encuestas';
$string['no_indicators'] = 'No hay indicadores creados en el catálogo.';
$string['mapping_title'] = 'Mapeo de Indicadores y Riesgo Acumulativo: {$a}';
$string['question'] = 'Pregunta';
$string['indicator'] = 'Indicador';
$string['unassigned'] = '-- Sin asignar --';
$string['none'] = '-- Ninguna --';
$string['save_mapping'] = 'Guardar Mapeo';
$string['mismatch_warning'] = 'Desajuste de respuestas';
$string['original_options'] = 'Opciones de la pregunta original';
$string['catalog_title'] = 'Catálogo de Indicadores';
$string['cat_updated'] = 'Indicador actualizado correctamente.';
$string['cat_created'] = 'Indicador creado correctamente.';
$string['cat_deleted'] = 'Indicador eliminado.';
$string['delete_confirm'] = '¿Estás seguro de que querés eliminar este indicador?';
$string['catalog_master_title'] = 'Catálogo Maestro de Indicadores';
$string['catalog_info'] = 'Acá podés definir los indicadores generales que luego usarás en las encuestas para medir la criticidad.';
$string['defined_indicators'] = 'Indicadores Definidos';
$string['name'] = 'Nombre';
$string['description'] = 'Descripción';
$string['actions'] = 'Acciones';
$string['no_indicators_defined'] = 'No hay indicadores definidos todavía.';
$string['db_deleted'] = 'Regla eliminada.';
$string['db_added'] = 'Nueva regla agregada.';
$string['db_empty_error'] = 'Ninguna regla debe estar vacía.';
$string['db_global_title'] = 'Reglas Determinantes Globales';
$string['db_info'] = 'Las reglas se evalúan en orden. Si <b>todas</b> las condiciones de una regla se cumplen, se aplica el resultado.';
$string['add_new_db'] = 'Añadir Nueva Regla';
$string['add_condition'] = '+ Añadir Condición';
$string['result'] = 'Resultado:';
$string['save_db'] = 'Guardar Regla';
$string['order'] = 'Orden';
$string['responses'] = 'Respuesta(s)';
$string['final_result'] = 'Resultado Final';
$string['delete_db_confirm'] = '¿Eliminar regla?';
$string['no_rules'] = 'No hay reglas definidas.';
$string['select_question'] = 'Seleccionar pregunta...';
$string['write_value'] = 'Escribí el valor...';
$string['add_indicator_hdr'] = 'Añadir Nuevo Indicador';
$string['indicator_name'] = 'Nombre del Indicador';
$string['name_required'] = 'El nombre es obligatorio';
$string['save_indicator'] = 'Guardar Indicador';
$string['up'] = 'Subir';
$string['down'] = 'Bajar';
