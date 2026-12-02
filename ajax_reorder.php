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
 * AJAX endpoint to save the new order of boxes.
 *
 * @package    mod_clickableboxes
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$cmid = required_param('cmid', PARAM_INT);
$itemidsjson = required_param('itemids', PARAM_RAW);

require_sesskey();

$cm = get_coursemodule_from_id('clickableboxes', $cmid, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('clickableboxes', ['id' => $cm->instance], '*', MUST_EXIST);
$context = context_module::instance($cm->id);

require_login($course, true, $cm);
require_capability('moodle/course:manageactivities', $context);

$itemids = json_decode($itemidsjson, true);

if (is_array($itemids)) {
    $sortorder = 1;

    foreach ($itemids as $itemid) {
        $cleanid = clean_param($itemid, PARAM_INT);

        if ($cleanid) {
            $DB->set_field('clickableboxes_items', 'sortorder', $sortorder, [
                'id' => $cleanid,
                'clickableboxid' => $instance->id,
            ]);
            $sortorder++;
        }
    }

    \course_modinfo::purge_course_module_cache($course->id, $cm->id);
}

echo json_encode(['success' => true]);
