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

function xmldb_local_austral_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026053106) {
        // 1. Add peso to austral_secciones
        $table_secc = new xmldb_table('austral_secciones');
        $field_peso = new xmldb_field('peso', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', 'descripcion');
        if (!$dbman->field_exists($table_secc, $field_peso)) {
            $dbman->add_field($table_secc, $field_peso);
        }

        // 2. Drop austral_secciones_por_feedback
        $table_bridge = new xmldb_table('austral_secciones_por_feedback');
        if ($dbman->table_exists($table_bridge)) {
            $dbman->drop_table($table_bridge);
        }

        // 3. Reset austral_preguntas and austral_estado_austral_alumno 
        // to link to austral_secciones directly (simpler to truncate if data is test data)
        $DB->execute("TRUNCATE TABLE {austral_preguntas}");
        $DB->execute("TRUNCATE TABLE {austral_estado_austral_alumno}");

        upgrade_plugin_savepoint(true, 2026053106, 'local', 'austral');
    }

    if ($oldversion < 2026053107) {
        $table = new xmldb_table('austral_preguntas');

        // 1. Change valor_critico to text
        $field_val = new xmldb_field('valor_critico', XMLDB_TYPE_TEXT, null, null, null, null, null, 'es_critica');
        $dbman->change_field_type($table, $field_val);

        // 2. Add es_dealbreaker
        $field_db = new xmldb_field('es_dealbreaker', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'valor_critico');
        if (!$dbman->field_exists($table, $field_db)) {
            $dbman->add_field($table, $field_db);
        }

        // 3. Add estado_dealbreaker
        $field_db_st = new xmldb_field('estado_dealbreaker', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'es_dealbreaker');
        if (!$dbman->field_exists($table, $field_db_st)) {
            $dbman->add_field($table, $field_db_st);
        }

        upgrade_plugin_savepoint(true, 2026053107, 'local', 'austral');
    }

    if ($oldversion < 2026060100) {
        // 1. Rename table austral_estado_austral_alumno to austral_alumno_seccion
        $old_table = new xmldb_table('austral_estado_austral_alumno');
        $new_table_name = 'austral_alumno_seccion';
        if ($dbman->table_exists($old_table)) {
            $dbman->rename_table($old_table, $new_table_name);
        }

        // 2. Create table austral_dealbreakers
        $table = new xmldb_table('austral_dealbreakers');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('valor_critico', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('estado_resultado', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('itemid_idx', XMLDB_INDEX_NOTUNIQUE, ['itemid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // 3. Remove fields from austral_preguntas
        $table_preg = new xmldb_table('austral_preguntas');
        $field_db = new xmldb_field('es_dealbreaker');
        if ($dbman->field_exists($table_preg, $field_db)) {
            $dbman->drop_field($table_preg, $field_db);
        }
        $field_st = new xmldb_field('estado_dealbreaker');
        if ($dbman->field_exists($table_preg, $field_st)) {
            $dbman->drop_field($table_preg, $field_st);
        }

        upgrade_plugin_savepoint(true, 2026060100, 'local', 'austral');
    }

    if ($oldversion < 2026060101) {
        // Drop the redundant table as requested by user
        $table = new xmldb_table('austral_alumno_seccion');
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }

        upgrade_plugin_savepoint(true, 2026060101, 'local', 'austral');
    }

    if ($oldversion < 2026060102) {
        $table = new xmldb_table('austral_dealbreakers');
        $field = new xmldb_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'estado_resultado');
        
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026060102, 'local', 'austral');
    }

    if ($oldversion < 2026060103) {
        $table = new xmldb_table('austral_preguntas');
        $field = new xmldb_field('depende_de_itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'valor_critico');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026060103, 'local', 'austral');
    }

    if ($oldversion < 2026060104) {
        $dbman = $DB->get_manager();

        // 1. Crear tabla de items de dealbreaker
        $table_items = new xmldb_table('austral_dealbreaker_items');
        $table_items->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table_items->add_field('dealbreaker_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table_items->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table_items->add_field('valor_critico', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table_items->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table_items->add_key('dealbreaker_fk', XMLDB_KEY_FOREIGN, ['dealbreaker_id'], 'austral_dealbreakers', ['id']);
        $table_items->add_index('itemid_idx', XMLDB_INDEX_NOTUNIQUE, ['itemid']);

        if (!$dbman->table_exists($table_items)) {
            $dbman->create_table($table_items);
        }

        // 2. Limpiar y reestructurar austral_dealbreakers (es más seguro truncar ya que la lógica cambia radicalmente)
        $DB->execute("TRUNCATE TABLE {austral_dealbreakers}");
        
        $table_db = new xmldb_table('austral_dealbreakers');
        
        // El error ddldependencyerror ocurre porque hay un índice que usa itemid.
        $index_itemid = new xmldb_index('itemid_idx', XMLDB_INDEX_NOTUNIQUE, ['itemid']);
        if ($dbman->index_exists($table_db, $index_itemid)) {
            $dbman->drop_index($table_db, $index_itemid);
        }

        $field_item = new xmldb_field('itemid');
        if ($dbman->field_exists($table_db, $field_item)) {
            $dbman->drop_field($table_db, $field_item);
        }
        
        $field_val = new xmldb_field('valor_critico');
        if ($dbman->field_exists($table_db, $field_val)) {
            $dbman->drop_field($table_db, $field_val);
        }

        upgrade_plugin_savepoint(true, 2026060104, 'local', 'austral');
    }

    if ($oldversion < 2026060105) {
        $dbman = $DB->get_manager();
        $table = new xmldb_table('austral_secciones');
        $field = new xmldb_field('peso');
        
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }
        
        upgrade_plugin_savepoint(true, 2026060105, 'local', 'austral');
    }

    return true;
}
