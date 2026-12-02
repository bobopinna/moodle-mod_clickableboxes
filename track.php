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
 * Tracks clicks on boxes and redirects to the final URL.
 *
 * @package    mod_clickableboxes
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

    require(__DIR__ . '/../../config.php');

    $id = required_param('id', PARAM_INT);
    $itemid = required_param('itemid', PARAM_INT);

    $cm = get_coursemodule_from_id('clickableboxes', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
    $instance = $DB->get_record('clickableboxes', ['id' => $cm->instance], '*', MUST_EXIST);
    $item = $DB->get_record('clickableboxes_items', ['id' => $itemid, 'clickableboxid' => $instance->id], '*', MUST_EXIST);

    require_login($course, true, $cm);
    $context = context_module::instance($cm->id);

    $click = new stdClass();
    $click->clickableboxid = $instance->id;
    $click->itemid = $item->id;
    $click->userid = $USER->id;
    $click->timecreated = time();
    $DB->insert_record('clickableboxes_clicks', $click);

    $event = \mod_clickableboxes\event\box_clicked::create([
        'objectid' => $item->id,
        'context' => $context,
        'other' => [
            'boxname' => $item->boxname,
            'boxlink' => $item->boxlink,
        ],
    ]);
    $event->add_record_snapshot('clickableboxes_items', $item);
    $event->trigger();

    $url = !empty($item->boxlink) ? $item->boxlink : course_get_url($course);
    redirect($url);
