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
 * Export and import question versions in the selected question's category.
 *
 * @package qbank_importasversionbulk
 * @copyright 2026 Moodle contributors
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qbank_importasversionbulk\bulk;
use qbank_importasversionbulk\form\bulk_idnumber_form;
use qbank_importasversionbulk\form\import_form;

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/question/editlib.php');
require_once($CFG->dirroot . '/question/format.php');

core_question\local\bank\helper::require_plugin_enabled('qbank_importasversionbulk');

$id = required_param('id', PARAM_INT);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);
$cmid = optional_param('cmid', 0, PARAM_INT);
$params = ['id' => $id];
if ($cmid) {
    $cm = get_coursemodule_from_id(false, $cmid, 0, false, MUST_EXIST);
    require_login($cm->course, false, $cm);
    $pagecontext = context_module::instance($cmid);
    $params['cmid'] = $cmid;
} else {
    $courseid = required_param('courseid', PARAM_INT);
    require_login($courseid);
    $pagecontext = context_course::instance($courseid);
    $params['courseid'] = $courseid;
}
if ($returnurl) {
    $params['returnurl'] = $returnurl;
} else {
    $returnurl = (new moodle_url('/question/edit.php', $cmid ? ['cmid' => $cmid] : ['courseid' => $courseid]))
        ->out_as_local_url(false);
}

$question = question_bank::load_question($id);
question_require_capability_on($question, 'edit');
$allowedcontexts = $pagecontext->get_parent_context_ids(true);
if (!in_array($question->contextid, $allowedcontexts)) {
    throw new moodle_exception('nopermissions', 'error', '', 'edit question');
}
$category = $DB->get_record('question_categories', ['id' => $question->category], '*', MUST_EXIST);
$pageurl = new moodle_url('/question/bank/importasversionbulk/bulk.php', $params);
$PAGE->set_url($pageurl);
$PAGE->set_context($pagecontext);
$PAGE->set_title(get_string('bulktitle', 'qbank_importasversionbulk'));
$PAGE->set_heading($COURSE->fullname);
$PAGE->activityheader->disable();

if (optional_param('export', 0, PARAM_BOOL)) {
    require_sesskey();
    $xml = bulk::export($category);
    send_file($xml, 'question-versions.xml', 0, 0, true, true, 'application/xml');
}

$form = new import_form($pageurl);
$form->set_data($params);
if ($form->is_cancelled()) {
    redirect(new moodle_url($returnurl));
}

$results = null;
if ($data = $form->get_data()) {
    $filename = $form->get_new_filename('newfile');
    $file = make_request_directory() . '/' . $filename;
    if (!$form->save_file('newfile', $file, true)) {
        throw new moodle_exception('uploadproblem');
    }
    $format = new qformat_xml();
    $format->displayprogress = false;
    $format->setCourse($COURSE);
    $format->setContexts([context::instance_by_id($category->contextid)]);
    if (!$format->importpreprocess()) {
        throw new moodle_exception('cannotimport', 'question');
    }
    $results = bulk::import($format, $file, $category, isset($data->mergetagsbutton), !empty($data->force));
    if (!$format->importpostprocess()) {
        throw new moodle_exception('cannotimport', 'question');
    }
}

$idform = new bulk_idnumber_form($pageurl);
$idform->set_data($params);
if ($idform->is_cancelled()) {
    redirect(new moodle_url($returnurl));
}
$idrows = null;
$idpreview = false;
if ($iddata = $idform->get_data()) {
    $idpreview = isset($iddata->previewbutton);
    $filename = $idform->get_new_filename('idnumberfile');
    $file = make_request_directory() . '/' . $filename;
    if (!$idform->save_file('idnumberfile', $file, true)) {
        throw new moodle_exception('uploadproblem');
    }
    $format = new qformat_xml();
    $format->displayprogress = false;
    $format->setCourse($COURSE);
    $format->setContexts([context::instance_by_id($category->contextid)]);
    if (!$format->importpreprocess()) {
        throw new moodle_exception('cannotimport', 'question');
    }
    $importcontexts = (new core_question\local\bank\question_edit_contexts($pagecontext))
        ->having_one_edit_tab_cap('import');
    $idrows = bulk::import_by_idnumber(
        $format,
        $file,
        $category,
        $importcontexts,
        $COURSE,
        !empty($iddata->createnew),
        isset($iddata->mergetagsbutton),
        !empty($iddata->force),
        $idpreview
    );
    if (!$idpreview && !$format->importpostprocess()) {
        throw new moodle_exception('cannotimport', 'question');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('bulktitle', 'qbank_importasversionbulk'));
echo $OUTPUT->notification(
    get_string('bulkinstructions', 'qbank_importasversionbulk', format_string($category->name)),
    'info'
);
$exporturl = new moodle_url($pageurl, ['export' => 1, 'sesskey' => sesskey()]);
echo $OUTPUT->single_button($exporturl, get_string('bulkexport', 'qbank_importasversionbulk'), 'get');

if ($results !== null) {
    $successes = 0;
    $unchanged = 0;
    $table = new html_table();
    $table->head = [
        get_string('bulkresultcategory', 'qbank_importasversionbulk'),
        get_string('bulkresultquestion', 'qbank_importasversionbulk'),
        get_string('bulkresultstatus', 'qbank_importasversionbulk'),
        get_string('bulkresultdetails', 'qbank_importasversionbulk'),
    ];
    $table->attributes['class'] = 'generaltable';
    foreach ($results as $item) {
        $result = $item['result'];
        if (!empty($result->error)) {
            $status = get_string('bulkresultfailed', 'qbank_importasversionbulk');
            $details = s($result->error);
        } else if (!empty($item['unchanged'])) {
            $unchanged++;
            $status = get_string('bulkidnumberactionunchanged', 'qbank_importasversionbulk');
            $details = '';
        } else {
            $successes++;
            $status = get_string(
                !empty($result->notice) ? 'bulkresultdraft' : 'bulkresultsuccess',
                'qbank_importasversionbulk'
            );
            $details = !empty($result->notice) ? format_text($result->notice, FORMAT_HTML) : '';
        }
        $table->data[] = [
            format_string($item['category']),
            format_string($item['name']),
            $status,
            $details,
        ];
    }
    echo $OUTPUT->notification(
        get_string('bulkresultsummary', 'qbank_importasversionbulk', (object) [
            'successes' => $successes,
            'unchanged' => $unchanged,
            'total' => count($results),
        ]),
        $successes + $unchanged === count($results)
            ? \core\output\notification::NOTIFY_SUCCESS
            : \core\output\notification::NOTIFY_WARNING
    );
    echo html_writer::table($table);
}

$form->display();

if ($idrows !== null) {
    $counts = ['version' => 0, 'unchanged' => 0, 'new' => 0, 'skip' => 0, 'failed' => 0];
    $table = new html_table();
    $table->head = [
        get_string('bulkresultquestion', 'qbank_importasversionbulk'),
        get_string('bulkidnumbercolumn', 'qbank_importasversionbulk'),
        get_string('bulkresultcategory', 'qbank_importasversionbulk'),
        get_string('bulkresultstatus', 'qbank_importasversionbulk'),
        get_string('bulkresultdetails', 'qbank_importasversionbulk'),
    ];
    $table->attributes['class'] = 'generaltable';
    foreach ($idrows as $row) {
        $details = '';
        $status = get_string(
            'bulkidnumberaction' . $row['action'] . ($idpreview ? 'preview' : ''),
            'qbank_importasversionbulk'
        );
        $result = $row['result'] ?? null;
        if (!empty($result->error)) {
            $counts['failed']++;
            $status = get_string('bulkresultfailed', 'qbank_importasversionbulk');
            $details = s($result->error);
        } else {
            $counts[$row['action']]++;
            if (!empty($result->notice)) {
                $status = get_string('bulkresultdraft', 'qbank_importasversionbulk');
                $details = format_text($result->notice, FORMAT_HTML);
            }
        }
        $table->data[] = [format_string($row['name']), s($row['idnumber']), format_string($row['category']),
            $status, $details];
    }
    echo $OUTPUT->notification(
        get_string(
            $idpreview ? 'bulkidnumbersummarypreview' : 'bulkidnumbersummary',
            'qbank_importasversionbulk',
            (object) $counts
        ),
        $idpreview ? \core\output\notification::NOTIFY_INFO :
            ($counts['failed'] ? \core\output\notification::NOTIFY_WARNING : \core\output\notification::NOTIFY_SUCCESS)
    );
    echo html_writer::table($table);
}

$idform->display();
echo $OUTPUT->footer();
