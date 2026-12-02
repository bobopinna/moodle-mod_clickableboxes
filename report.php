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
$boxid = optional_param('boxid', 0, PARAM_INT);
$datefrom = optional_param('datefrom', '', PARAM_TEXT);
$dateto = optional_param('dateto', '', PARAM_TEXT);

$cm = get_coursemodule_from_id('clickableboxes', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('clickableboxes', ['id' => $cm->instance], '*', MUST_EXIST);
$context = context_module::instance($cm->id);
$coursecontext = context_course::instance($course->id);

require_login($course, true, $cm);
require_capability('moodle/course:manageactivities', $context);

if (!empty($datefrom) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $datefrom)) {
    $datefrom = '';
}
if (!empty($dateto) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateto)) {
    $dateto = '';
}

$urlparams = ['id' => $id];
if ($boxid > 0) {
    $urlparams['boxid'] = $boxid;
}
if (!empty($datefrom)) {
    $urlparams['datefrom'] = $datefrom;
}
if (!empty($dateto)) {
    $urlparams['dateto'] = $dateto;
}

$url = new moodle_url('/mod/clickableboxes/report.php', $urlparams);
$reseturl = new moodle_url('/mod/clickableboxes/report.php', ['id' => $id]);

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('report'));
$PAGE->set_heading($course->fullname);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report') . ': ' . format_string($instance->name));

$boxes = $DB->get_records('clickableboxes_items', ['clickableboxid' => $instance->id], 'sortorder ASC');

$boxoptions = [0 => get_string('allboxes', 'clickableboxes')];
foreach ($boxes as $box) {
    $boxoptions[$box->id] = !empty($box->boxname) ? format_string($box->boxname) : '#' . $box->id;
}

$formhtml = html_writer::start_tag('form', [
    'method' => 'get',
    'action' => $reseturl->out(false),
    'class' => 'clickableboxes-report-filters',
]);

$formhtml .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $id]);

$boxlabel = html_writer::label(get_string('filterbox', 'clickableboxes'), 'clickableboxes-filter-box');
$boxselect = html_writer::select($boxoptions, 'boxid', $boxid, false, [
    'id' => 'clickableboxes-filter-box',
    'class' => 'custom-select form-select',
]);
$formhtml .= html_writer::div($boxlabel . $boxselect, 'clickableboxes-filter-group');

$fromlabel = html_writer::label(get_string('datefrom', 'clickableboxes'), 'clickableboxes-filter-from');
$frominput = html_writer::empty_tag('input', [
    'type' => 'date',
    'id' => 'clickableboxes-filter-from',
    'name' => 'datefrom',
    'value' => $datefrom,
    'class' => 'form-control',
]);
$formhtml .= html_writer::div($fromlabel . $frominput, 'clickableboxes-filter-group');

$tolabel = html_writer::label(get_string('dateto', 'clickableboxes'), 'clickableboxes-filter-to');
$toinput = html_writer::empty_tag('input', [
    'type' => 'date',
    'id' => 'clickableboxes-filter-to',
    'name' => 'dateto',
    'value' => $dateto,
    'class' => 'form-control',
]);
$formhtml .= html_writer::div($tolabel . $toinput, 'clickableboxes-filter-group');

$submitbtn = html_writer::tag('button', get_string('applyfilters', 'clickableboxes'), [
    'type' => 'submit',
    'class' => 'btn btn-primary',
]);
$resetbtn = html_writer::link($reseturl, get_string('resetfilters', 'clickableboxes'), ['class' => 'btn btn-secondary']);
$formhtml .= html_writer::div($submitbtn . $resetbtn, 'clickableboxes-filter-actions');

$formhtml .= html_writer::end_tag('form');

echo $formhtml;

$tz = \core_date::get_user_timezone_object();

$where = ['i.clickableboxid = :instanceid'];
$params = ['instanceid' => $instance->id];

if ($boxid > 0) {
    $where[] = 'c.itemid = :boxid';
    $params['boxid'] = $boxid;
}

if (!empty($datefrom)) {
    $fromdt = new DateTime($datefrom . ' 00:00:00', $tz);
    $where[] = 'c.timecreated >= :timefrom';
    $params['timefrom'] = $fromdt->getTimestamp();
}

if (!empty($dateto)) {
    $todt = new DateTime($dateto . ' 23:59:59', $tz);
    $where[] = 'c.timecreated <= :timeto';
    $params['timeto'] = $todt->getTimestamp();
}

$wheresql = implode(' AND ', $where);
$sql = "SELECT c.id, c.itemid, c.userid, c.timecreated
          FROM {clickableboxes_clicks} c
          JOIN {clickableboxes_items} i ON i.id = c.itemid
         WHERE {$wheresql}
      ORDER BY c.timecreated ASC";
$clicks = $DB->get_records_sql($sql, $params);

if (empty($clicks)) {
    echo $OUTPUT->notification(get_string('noclicks', 'clickableboxes'), \core\output\notification::NOTIFY_INFO);
} else {
    $rolenames = role_get_names($coursecontext, ROLENAME_ALIAS, true);
    $userrolescache = [];
    $activeroles = [];
    $dailyrolecounts = [];
    $boxrolecounts = [];
    $boxtotals = [];

    foreach ($clicks as $click) {
        if (!isset($userrolescache[$click->userid])) {
            $userroles = get_user_roles($coursecontext, $click->userid, true);
            if (!empty($userroles)) {
                $firstrole = reset($userroles);
                $userrolescache[$click->userid] = (int)$firstrole->roleid;
            } else {
                $userrolescache[$click->userid] = 0;
            }
        }

        $roleid = $userrolescache[$click->userid];
        $activeroles[$roleid] = true;

        $clickdt = new DateTime('@' . $click->timecreated);
        $clickdt->setTimezone($tz);
        $daykey = $clickdt->format('Y-m-d');

        if (!isset($dailyrolecounts[$roleid][$daykey])) {
            $dailyrolecounts[$roleid][$daykey] = 0;
        }
        $dailyrolecounts[$roleid][$daykey]++;

        if (!isset($boxrolecounts[$click->itemid][$roleid])) {
            $boxrolecounts[$click->itemid][$roleid] = 0;
        }
        $boxrolecounts[$click->itemid][$roleid]++;

        if (!isset($boxtotals[$click->itemid])) {
            $boxtotals[$click->itemid] = 0;
        }
        $boxtotals[$click->itemid]++;
    }

    ksort($activeroles);
    $rolelabels = [];
    foreach (array_keys($activeroles) as $roleid) {
        if ($roleid > 0 && isset($rolenames[$roleid])) {
            $rolelabels[$roleid] = $rolenames[$roleid];
        } else {
            $rolelabels[$roleid] = get_string('otherrole', 'clickableboxes');
        }
    }

    $firstclick = reset($clicks);
    $lastclick = end($clicks);

    $firstdt = new DateTime('@' . $firstclick->timecreated);
    $firstdt->setTimezone($tz);
    $lastdt = new DateTime('@' . $lastclick->timecreated);
    $lastdt->setTimezone($tz);

    $startstr = !empty($datefrom) ? $datefrom : $firstdt->format('Y-m-d');
    $endstr = !empty($dateto) ? $dateto : $lastdt->format('Y-m-d');

    $startdate = new DateTime($startstr . ' 00:00:00', $tz);
    $enddate = new DateTime($endstr . ' 00:00:00', $tz);

    if ($startdate > $enddate) {
        $tempdate = $startdate;
        $startdate = $enddate;
        $enddate = $tempdate;
    }

    $enddate->modify('+1 day');

    $period = new DatePeriod($startdate, new DateInterval('P1D'), $enddate);
    $labels = [];
    $datekeys = [];

    foreach ($period as $dateobj) {
        $datekeys[] = $dateobj->format('Y-m-d');
        $labels[] = $dateobj->format('d/m/Y');
    }

    $chart = new \core\chart_line();
    $chart->set_title(get_string('clicksovertime', 'clickableboxes'));
    $chart->set_smooth(true);

    foreach ($rolelabels as $roleid => $rolelabel) {
        $rolevalues = [];
        foreach ($datekeys as $key) {
            $rolevalues[] = $dailyrolecounts[$roleid][$key] ?? 0;
        }
        $series = new \core\chart_series($rolelabel, $rolevalues);
        $chart->add_series($series);
    }

    $chart->set_labels($labels);

    $yaxis = $chart->get_yaxis(0, true);
    $yaxis->set_label(get_string('clicks', 'clickableboxes'));
    $yaxis->set_min(0);
    $yaxis->set_stepsize(1);

    echo html_writer::div($OUTPUT->render($chart), 'clickableboxes-report-chart');

    // Print role clicks table.
    $table = new html_table();
    $tablehead = [get_string('boxname', 'clickableboxes')];

    foreach ($rolelabels as $rolelabel) {
        $tablehead[] = s($rolelabel);
    }
    $tablehead[] = get_string('totalclicks', 'clickableboxes');
    $table->head = $tablehead;

    foreach ($boxes as $box) {
        if ($boxid > 0 && $box->id != $boxid) {
            continue;
        }

        $row = [!empty($box->boxname) ? s($box->boxname) : '#' . $box->id];
        foreach (array_keys($rolelabels) as $roleid) {
            $row[] = $boxrolecounts[$box->id][$roleid] ?? 0;
        }
        $row[] = $boxtotals[$box->id] ?? 0;

        $table->data[] = $row;
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
