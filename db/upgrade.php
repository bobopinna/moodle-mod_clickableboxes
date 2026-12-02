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
 * This file keeps track of upgrades to the Clickable Boxes plugin
 *
 * @package mod_clickableboxes
 * @copyright 2026 onwards Roberto Pinna
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Clickable Boxes plugin upgrade task
 *
 * @param int $oldversion the version we are upgrading from
 * @return bool always true
 */
function xmldb_clickableboxes_upgrade($oldversion = 0) {

    global $DB;

    // Loads ddl manager and xmldb classes.
    $dbman = $DB->get_manager();

    if ($oldversion < 2026090300) {
        // Define field eventid to be added to clickableboxes_items.
        $table = new xmldb_table('clickableboxes_items');

        $boxname = new xmldb_field('boxname', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'sortorder');
        // Conditionally launch add field boxname.
        if (!$dbman->field_exists($table, $boxname)) {
            $dbman->add_field($table, $boxname);
        }

        $showboxname = new xmldb_field('showboxname', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'boxname');
        // Conditionally launch add field shoboxname.
        if (!$dbman->field_exists($table, $showboxname)) {
            $dbman->add_field($table, $showboxname);
        }

        $boximagealt = new xmldb_field('boximagealt', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'showboxname');
        // Conditionally launch add field boximagealt.
        if (!$dbman->field_exists($table, $boximagealt)) {
            $dbman->add_field($table, $boximagealt);
        }

        upgrade_mod_savepoint(true, 2026090300, 'clickableboxes');
    }

    if ($oldversion < 2026102800) {
        // Define table clickableboxes_clicks to be created.
        $table = new xmldb_table('clickableboxes_clicks');

        // Adding fields to table clickableboxes_clicks.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('clickableboxid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table clickableboxes_clicks.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('clickableboxid', XMLDB_KEY_FOREIGN, ['clickableboxid'], 'clickableboxes', ['id']);
        $table->add_key('itemid', XMLDB_KEY_FOREIGN, ['itemid'], 'clickableboxes_items', ['id']);

        // Conditionally launch create table for clickableboxes_clicks.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026102800, 'clickableboxes');
    }
}
