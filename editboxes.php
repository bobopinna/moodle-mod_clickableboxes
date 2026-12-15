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
 * Controller to Manage, Add, Edit or Delete boxes.
 *
 * @package    mod_clickableboxes
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/classes/form/edit_box_form.php');

$id = required_param('id', PARAM_INT);
$action = optional_param('action', 'list', PARAM_ALPHA);
$itemid = optional_param('itemid', 0, PARAM_INT);
$targetsortorder = optional_param('sortorder', 0, PARAM_INT);

$cm = get_coursemodule_from_id('clickableboxes', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('clickableboxes', ['id' => $cm->instance], '*', MUST_EXIST);
$context = context_module::instance($cm->id);

require_login($course, true, $cm);
require_capability('moodle/course:manageactivities', $context);

$urlparams = ['id' => $id, 'action' => $action, 'itemid' => $itemid];
if ($targetsortorder > 0) {
    $urlparams['sortorder'] = $targetsortorder;
}

$url = new moodle_url('/mod/clickableboxes/editboxes.php', $urlparams);
$listurl = new moodle_url('/mod/clickableboxes/editboxes.php', ['id' => $id, 'action' => 'list']);

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_heading($course->fullname);

// 1. ELIMINAZIONE.
if ($action === 'delete' && $itemid) {
    $PAGE->set_title(get_string('deletebox', 'clickableboxes'));

    if (optional_param('confirm', 0, PARAM_INT) && confirm_sesskey()) {
        $DB->delete_records('clickableboxes_clicks', ['itemid' => $itemid]);
        $DB->delete_records('clickableboxes_items', ['id' => $itemid]);

        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_clickableboxes', 'boximage', $itemid);
        $fs->delete_area_files($context->id, 'mod_clickableboxes', 'content', $itemid);

        \course_modinfo::purge_course_module_cache($course->id, $cm->id);
        redirect($listurl);
    }

    echo $OUTPUT->header();
    $confirmurl = new moodle_url($url, ['confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->confirm(get_string('deleteboxconfirm', 'clickableboxes'), $confirmurl, $listurl);
    echo $OUTPUT->footer();
    exit;
}

// 2. FORM DI AGGIUNTA E MODIFICA.
if ($action === 'add' || $action === 'edit') {
    $pagetitle = $action === 'add' ? get_string('addbox', 'clickableboxes') : get_string('editbox', 'clickableboxes');
    $PAGE->set_title($pagetitle);

    $mform = new \mod_clickableboxes\form\edit_box_form($url->out(false), ['context' => $context]);

    $editoroptions = ['subdirs' => 1, 'maxfiles' => EDITOR_UNLIMITED_FILES, 'context' => $context];
    $filemanageroptions = ['subdirs' => 0, 'maxfiles' => 1, 'accepted_types' => 'web_image'];

    $currentitem = new stdClass();
    $currenttext = '';
    $currentformat = FORMAT_HTML;

    if ($action === 'edit' && $itemid) {
        $dbitem = $DB->get_record('clickableboxes_items', ['id' => $itemid], '*', MUST_EXIST);
        $currentitem->boxname = $dbitem->boxname;
        $currentitem->showboxname = $dbitem->showboxname;
        $currentitem->boxlink = $dbitem->boxlink;
        $currentitem->boxlinktarget = $dbitem->boxlinktarget;
        $currentitem->boximagealt = $dbitem->boximagealt;
        $currenttext = $dbitem->content;
        $currentformat = $dbitem->contentformat;
    }

    $draftidfile = file_get_submitted_draft_itemid('boximage');
    file_prepare_draft_area(
        $draftidfile,
        $context->id,
        'mod_clickableboxes',
        'boximage',
        ($itemid ? $itemid : null),
        $filemanageroptions
    );
    $currentitem->boximage = $draftidfile;

    $draftideditor = file_get_submitted_draft_itemid('content');
    $currenttext = file_prepare_draft_area(
        $draftideditor,
        $context->id,
        'mod_clickableboxes',
        'content',
        ($itemid ? $itemid : null),
        $editoroptions,
        $currenttext
    );
    $currentitem->content = ['text' => $currenttext, 'format' => $currentformat, 'itemid' => $draftideditor];

    $mform->set_data($currentitem);

    if ($mform->is_cancelled()) {
        redirect($listurl);
    } else if ($data = $mform->get_data()) {
        $item = new stdClass();
        $item->clickableboxid = $instance->id;
        $item->boxname = $data->boxname;
        $item->showboxname = $data->showboxname ?? 0;
        $item->boxlink = $data->boxlink;
        $item->boxlinktarget = $data->boxlinktarget;
        $item->boximagealt = $data->boximagealt;
        $item->content = $data->content['text'];
        $item->contentformat = $data->content['format'];

        if ($action === 'edit' && $itemid) {
            $item->id = $itemid;
            $DB->update_record('clickableboxes_items', $item);
        } else {
            if ($targetsortorder > 0) {
                $shiftsql = "UPDATE {clickableboxes_items}
                                SET sortorder = sortorder + 1
                              WHERE clickableboxid = ? AND sortorder >= ?";
                $DB->execute($shiftsql, [$instance->id, $targetsortorder]);
                $item->sortorder = $targetsortorder;
            } else {
                $sql = "SELECT MAX(sortorder) FROM {clickableboxes_items} WHERE clickableboxid = ?";
                $maxsort = $DB->get_field_sql($sql, [$instance->id]);
                $item->sortorder = $maxsort ? $maxsort + 1 : 1;
            }

            $itemid = $DB->insert_record('clickableboxes_items', $item);
            $item->id = $itemid;
        }

        file_save_draft_area_files($data->boximage, $context->id, 'mod_clickableboxes', 'boximage', $itemid, $filemanageroptions);
        $item->content = file_save_draft_area_files(
            $data->content['itemid'],
            $context->id,
            'mod_clickableboxes',
            'content',
            $itemid,
            $editoroptions,
            $item->content
        );
        $DB->update_record('clickableboxes_items', $item);

        \course_modinfo::purge_course_module_cache($course->id, $cm->id);
        redirect($listurl);
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading($pagetitle);
    $mform->display();
    echo $OUTPUT->footer();
    exit;
}

// 3. VISTA PRINCIPALE DI GESTIONE E ORDINAMENTO.
$PAGE->set_title('Gestisci i Box');
echo $OUTPUT->header();
echo $OUTPUT->heading('Gestione Box: ' . format_string($instance->name));

$boxes = $DB->get_records('clickableboxes_items', ['clickableboxid' => $instance->id], 'sortorder ASC');
$fs = get_file_storage();

$gridclass = 'clickableboxes-grid clickableboxes-manage-grid mod-clickableboxes-grid-' . $cm->id;
$html = html_writer::start_div($gridclass);

$addtitle = get_string('addbox', 'clickableboxes');
$iconplus = html_writer::tag('i', '', ['class' => 'fa fa-plus fa-solid fa-plus']);

if (empty($boxes)) {
    $addfirsturl = new moodle_url('/mod/clickableboxes/editboxes.php', [
        'action' => 'add',
        'id' => $cm->id,
        'sortorder' => 1,
    ]);
    $btnfirst = html_writer::link($addfirsturl, $iconplus, [
        'class' => 'clickableboxes-insert-btn',
        'title' => $addtitle,
        'aria-label' => $addtitle,
    ]);
    $html .= html_writer::div($btnfirst, 'clickableboxes-insert-divider clickableboxes-insert-empty');
} else {
    foreach ($boxes as $box) {
        $rewrittentext = file_rewrite_pluginfile_urls(
            $box->content,
            'pluginfile.php',
            $context->id,
            'mod_clickableboxes',
            'content',
            $box->id
        );
        $content = format_text($rewrittentext, $box->contentformat, ['filter' => false]);

        $headinghtml = '';
        if (!empty($box->boxname) && !empty($box->showboxname)) {
            $headinghtml = html_writer::tag('h4', s($box->boxname), ['class' => 'clickablebox-item-heading']);
        }

        $files = $fs->get_area_files($context->id, 'mod_clickableboxes', 'boximage', $box->id, 'sortorder', false);
        $imagehtml = '';
        if (!empty($files)) {
            $file = reset($files);
            $imageurl = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            );
            $alttext = !empty($box->boximagealt) ? s($box->boximagealt) : '';
            $imgtag = html_writer::empty_tag('img', [
                'src' => $imageurl,
                'alt' => $alttext,
                'class' => 'clickablebox-image',
            ]);
            $imagehtml = html_writer::div($imgtag, 'clickablebox-img-wrapper');
        }

        $contenthtml = '';
        if (!empty(trim($content))) {
            $contenthtml = html_writer::div($content, 'clickablebox-content');
        }

        $cardhtml = html_writer::div($imagehtml . $headinghtml . $contenthtml, 'clickablebox-item');

        // Bottoni di modifica del box.
        $editurl = new moodle_url('/mod/clickableboxes/editboxes.php', [
            'action' => 'edit',
            'id' => $cm->id,
            'itemid' => $box->id,
        ]);
        $delurl = new moodle_url('/mod/clickableboxes/editboxes.php', [
            'action' => 'delete',
            'id' => $cm->id,
            'itemid' => $box->id,
        ]);

        $iconarrows = html_writer::tag('i', '', ['class' => 'fa fa-arrows fa-solid fa-arrows-up-down-left-right']);
        $draghandle = html_writer::span($iconarrows, 'btn btn-sm btn-light clickableboxes-drag-handle', [
            'title' => 'Drag to reorder',
        ]);

        $iconedit = html_writer::tag('i', '', ['class' => 'fa fa-pencil fa-solid fa-pen']);
        $btnedit = html_writer::link($editurl, $iconedit, ['class' => 'btn btn-sm btn-secondary']);

        $icondel = html_writer::tag('i', '', ['class' => 'fa fa-trash fa-solid fa-trash-can']);
        $btndel = html_writer::link($delurl, $icondel, ['class' => 'btn btn-sm btn-danger']);

        $controlshtml = html_writer::div($draghandle . $btnedit . $btndel, 'clickableboxes-edit-controls');

        // Divisore verticale tratteggiato con pulsante + per inserire dopo questo box.
        $addafterurl = new moodle_url('/mod/clickableboxes/editboxes.php', [
            'action' => 'add',
            'id' => $cm->id,
            'sortorder' => $box->sortorder + 1,
        ]);
        $btninsert = html_writer::link($addafterurl, $iconplus, [
            'class' => 'clickableboxes-insert-btn',
            'title' => $addtitle,
            'aria-label' => $addtitle,
        ]);
        $dividerhtml = html_writer::div($btninsert, 'clickableboxes-insert-divider');

        $html .= html_writer::div(
            $cardhtml . $controlshtml . $dividerhtml,
            'clickablebox-card-wrapper',
            ['data-itemid' => $box->id],
        );
    }
}

$html .= html_writer::end_div();

echo $html;

$PAGE->requires->js_call_amd('mod_clickableboxes/dragdrop', 'init', []);

echo $OUTPUT->footer();
