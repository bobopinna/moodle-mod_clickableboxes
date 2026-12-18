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
 * Definition of lib functions
 *
 * @package    mod_clickableboxes
 * @copyright  2026 Roberto Pinna
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Supported features
 *
 * @param string $feature FEATURE_xx constant for requested feature
 * @return mixed True if module supports feature, false if not, null if doesn't know
 */
function clickableboxes_supports($feature) {
    switch ($feature) {
        case FEATURE_IDNUMBER:
            return true;
        case FEATURE_GROUPS:
            return false;
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return false;
        case FEATURE_GRADE_HAS_GRADE:
            return false;
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_MOD_ARCHETYPE:
            return MOD_ARCHETYPE_RESOURCE;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_NO_VIEW_LINK:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * Adds clickable boxes instance.
 *
 * @param stdClass $data The data taken in settings
 * @return int The instance id of the new instance
 */
function clickableboxes_add_instance($data) {
    global $DB;
    $data->timecreated = time();
    $data->timemodified = time();
    $data->id = $DB->insert_record('clickableboxes', $data);

    return $data->id;
}

/**
 * Update clickable boxes instance.
 *
 * @param stdClass $data The data taken in settings
 * @return boolean False if update fails
 */
function clickableboxes_update_instance($data) {
    global $DB;
    $data->timemodified = time();
    $data->id = $data->instance;
    $DB->update_record('clickableboxes', $data);

    return true;
}

/**
 * Delete instance by activity id
 *
 * @param int $id
 * @return bool success
 */
function clickableboxes_delete_instance($id) {
    global $DB;

    if (!$clickableboxes = $DB->get_record('clickableboxes', ['id' => $id])) {
        return false;
    }

    if ($cm = get_coursemodule_from_instance('clickableboxes', $id)) {
        $context = context_module::instance($cm->id);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_clickableboxes');
    }

    $items = $DB->get_records('clickableboxes_items', ['clickableboxid' => $id]);

    foreach ($items as $item) {
        $DB->delete_records('clickableboxes_clicks', ['itemid' => $item->id]);
    }

    $DB->delete_records('clickableboxes_items', ['clickableboxid' => $id]);
    $DB->delete_records('clickableboxes', ['id' => $id]);

    return true;
}

/**
 * Generate the inline HTML for the course page.
 *
 * @param stdClass $coursemodule The coursemodule object (record).
 * @return cached_cm_info An object on information that the courses
 *                        will know about (most noticeably, an icon).
 */
function clickableboxes_get_coursemodule_info($coursemodule) {
    global $DB;

    $instance = $DB->get_record('clickableboxes', ['id' => $coursemodule->instance], '*', MUST_EXIST);
    $boxes = $DB->get_records('clickableboxes_items', ['clickableboxid' => $instance->id], 'sortorder ASC');

    $html = '';

    if (!empty($instance->intro)) {
        $introtext = format_text($instance->intro, $instance->introformat, ['filter' => false]);
        $html .= html_writer::div($introtext, 'mod_clickableboxes_intro');
    }

    $context = context_module::instance($coursemodule->id);
    $fs = get_file_storage();

    $gridclass = 'clickableboxes-grid mod-clickableboxes-grid-' . $coursemodule->id;
    $html .= html_writer::start_div($gridclass);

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
        $trackargs = ['id' => $coursemodule->id, 'itemid' => $box->id];
        $linkurl = new moodle_url('/mod/clickableboxes/track.php', $trackargs);
        $target = (!isset($box->boxlinktarget) || $box->boxlinktarget == 1) ? '_blank' : '_self';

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

        $linkhtml = html_writer::link($linkurl, $imagehtml . $headinghtml . $contenthtml, [
            'class' => 'clickablebox-item',
            'target' => $target,
            'rel' => 'noopener noreferrer',
        ]);

        $html .= html_writer::div($linkhtml, 'clickablebox-card-wrapper');
    }

    $html .= html_writer::end_div();

    $info = new cached_cm_info();
    $info->name = $instance->name;
    $info->content = $html;

    return $info;
}

/**
 * Add activity actions in course menu.
 *
 * @param cm_info $cm Course-module object.
 * @return void
 */
function clickableboxes_cm_info_dynamic(cm_info $cm) {
    global $PAGE, $SCRIPT;

    if (!in_array($SCRIPT, ['/course/view.php', '/course/section.php', '/index.php'], true)) { 
        return; 
    }

    if (has_capability('moodle/course:manageactivities', $cm->context) && $PAGE->user_is_editing()) {
        $editboxesurl = new moodle_url('/mod/clickableboxes/editboxes.php', ['id' => $cm->id]);
        $reporturl = new moodle_url('/mod/clickableboxes/report.php', ['id' => $cm->id]);

        $actions = [
            [
                'url' => $editboxesurl->out(false),
                'label' => get_string('editboxes', 'clickableboxes'),
                'icon' => 'fa-th-large',
                'classname' => 'editing_editboxes clickableboxes-edit-boxes-action',
            ],
            [
                'url' => $reporturl->out(false),
                'label' => get_string('report'),
                'icon' => 'fa-bar-chart',
                'classname' => 'editing_report clickableboxes-report-action',
            ],
        ];

        $PAGE->requires->js_call_amd('mod_clickableboxes/courseactions', 'init', [
            $cm->id,
            $actions,
        ]);
    }
}

/**
 * Serves the files attached to the module (the box images).
 * Called automatically by the Moodle core (root/pluginfile.php).
 *
 * @param stdClass $course Course object.
 * @param stdClass $cm Course-module object.
 * @param context $context Moodle context.
 * @param string $filearea Name of the requested file area.
 * @param array $args Extra arguments (itemid, path, filename).
 * @param bool $forcedownload Whether to force download or not.
 * @param array $options Extra options.
 * @return bool Returns false if the file is not found or access is denied.
 */
function clickableboxes_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    require_course_login($course, true, $cm);

    if ($filearea !== 'boximage' && $filearea !== 'content' && $filearea !== 'intro') {
        return false;
    }

    $itemid = (int)array_shift($args);

    if ($itemid == 0 && $filearea !== 'intro') {
        return false;
    }

    $filename = array_pop($args);
    $filepath = (empty($args)) ? '/' : '/' . implode('/', $args) . '/';

    if (empty($filename)) {
        return false;
    }

    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'mod_clickableboxes', $filearea, $itemid, $filepath, $filename);

    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Adds report page link in settings menu bar.
 *
 * @param settings_navigation $settingsnav Settings nav bar object.
 * @param navigation_node $clickableboxesnode Navigation node for clickable boxes.
 * @return void
 */
function clickableboxes_extend_settings_navigation(settings_navigation $settingsnav, navigation_node $clickableboxesnode) {
    global $PAGE;

    if (has_capability('moodle/course:manageactivities', $PAGE->cm->context)) {
        $editurl = new moodle_url('/mod/clickableboxes/editboxes.php', ['id' => $PAGE->cm->id]);
        $streditboxes = get_string('editboxes', 'clickableboxes');
        $clickableboxesnode->add($streditboxes, $editurl, navigation_node::TYPE_SETTING, null, 'editboxes');

        $reporturl = new moodle_url('/mod/clickableboxes/report.php', ['id' => $PAGE->cm->id]);
        $clickableboxesnode->add(get_string('report'), $reporturl, navigation_node::TYPE_SETTING, null, 'report');
    }
}
