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
 * Report page for clickableboxes.
 *
 * @package    mod_clickableboxes
 * @copyright  2026 Roberto Pinna
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);

$cm = get_coursemodule_from_id('clickableboxes', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('clickableboxes', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);

require_capability('moodle/course:manageactivities', $context);

$PAGE->set_url('/mod/clickableboxes/report.php', ['id' => $id]);
$PAGE->set_title(format_string($instance->name) . ' - ' . get_string('clickreport', 'clickableboxes'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('clickreport', 'clickableboxes') . ': ' . format_string($instance->name));

$items = $DB->get_records('clickableboxes_items', ['clickableboxid' => $instance->id], 'sortorder ASC');

if (empty($items)) {
    echo $OUTPUT->notification(get_string('noboxes', 'clickableboxes'), 'info');
} else {
    $itemstats = [];

    foreach ($items as $item) {
        $itemstats[$item->id] = [
            'students' => 0, 'studentsunique' => [],
            'teachers' => 0, 'teachersunique' => [],
            'guests'   => 0, 'guestsunique'   => [],
            'total'    => 0, 'totalunique'    => []
        ];
    }

    $clicks = $DB->get_records('clickableboxes_clicks', ['clickableboxid' => $instance->id]);

    $userrolecache = [];

    foreach ($clicks as $click) {
        $uid = $click->userid;

        if (!isset($userrolecache[$uid])) {
            if (empty($uid) || $uid == $CFG->siteguest) {
                $userrolecache[$uid] = 'guests';
            } else if (has_capability('moodle/course:manageactivities', $context, $uid)) {
                $userrolecache[$uid] = 'teachers';
            } else {
                $userrolecache[$uid] = 'students';
            }
        }

        $role = $userrolecache[$uid];
        $iid = $click->itemid;

        if (isset($itemstats[$iid])) {
            $itemstats[$iid][$role]++;
            $itemstats[$iid][$role . 'unique'][$uid] = true;

            $itemstats[$iid]['total']++;
            $itemstats[$iid]['totalunique'][$uid] = true;
        }
    }

    $table = new html_table();
    $table->head = [
        get_string('boxname', 'clickableboxes'),
        get_string('boxlink', 'clickableboxes'),
        get_string('students', 'clickableboxes'),
        get_string('teachers', 'clickableboxes'),
        get_string('guests', 'clickableboxes'),
        get_string('total', 'clickableboxes')
    ];
    $table->attributes['class'] = 'generaltable boxaligncenter';

    foreach ($items as $item) {
        $name = !empty($item->boxname) ? s($item->boxname) : '-';

        $link = '-';
        if (!empty($item->boxlink)) {
            $link = html_writer::link($item->boxlink, s($item->boxlink), ['target' => '_blank']);
        }

        $stats = $itemstats[$item->id];

        $countstudents = count($stats['studentsunique']);
        $studentstext = $stats['students'] . ' (' . $countstudents . ')';

        $countteachers = count($stats['teachersunique']);
        $teacherstext = $stats['teachers'] . ' (' . $countteachers . ')';

        $countguests = count($stats['guestsunique']);
        $gueststext = $stats['guests'] . ' (' . $countguests . ')';

        $counttotal = count($stats['totalunique']);
        $totaltext = '<strong>' . $stats['total'] . ' (' . $counttotal . ')</strong>';

        $table->data[] = [
            $name,
            $link,
            $studentstext,
            $teacherstext,
            $gueststext,
            $totaltext
        ];
    }

    echo html_writer::table($table);

    $legendtext = get_string('reportlegend', 'clickableboxes');
    echo html_writer::tag('p', $legendtext, ['class' => 'text-muted small mt-2']);
}

echo $OUTPUT->footer();
