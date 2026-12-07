<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package   qbank_importasversionbulk
 * @category  string
 * @copyright 2023 MootDACH DevCamp
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['bulkbadxml'] = 'The XML file could not be parsed: {$a}';
$string['bulkemptyexport'] = 'There are no editable questions to export in this category or its subcategories.';
$string['bulkexport'] = 'Download questions for versioned editing';
$string['bulkexporterror'] = 'The question \'{$a}\' could not be exported.';
$string['bulkidentityerror'] = 'The source question \'{$a}\' could not be uniquely matched in this category, or occurs more than once.';
$string['bulkidnumberactionnew'] = 'New question created';
$string['bulkidnumberactionnewpreview'] = 'Will be created as new question';
$string['bulkidnumberactionskip'] = 'Skipped (no matching ID number)';
$string['bulkidnumberactionskippreview'] = 'Will be skipped (no matching ID number)';
$string['bulkidnumberactionunchanged'] = 'Unchanged, no new version';
$string['bulkidnumberactionunchangedpreview'] = 'Unchanged, no new version';
$string['bulkidnumberactionversion'] = 'New version created';
$string['bulkidnumberactionversionpreview'] = 'Will get a new version';
$string['bulkidnumberambiguous'] = 'The ID number \'{$a}\' is used by more than one question in this question bank. Make it unique before importing.';
$string['bulkidnumbercolumn'] = 'ID number';
$string['bulkidnumbercreatenew'] = 'Create questions without a match as new questions';
$string['bulkidnumbercreatenew_help'] = 'Questions in the file whose ID number does not exist in this question bank, or that have no ID number, are created as new questions, using the categories given in the file as in a normal import. If unchecked, they are skipped.';
$string['bulkidnumberduplicate'] = 'The ID number \'{$a}\' occurs more than once in the file. Nothing was imported.';
$string['bulkidnumberheader'] = 'Import any Moodle XML file, matching questions by ID number';
$string['bulkidnumberinfo'] = 'Each question in the file whose ID number already exists in this question bank (all categories of this course or context) gets a new version and stays in its current category, unless it is identical to the latest version. Use Preview first to see what will happen. The whole file is checked before anything is saved.';
$string['bulkidnumberparseerror'] = 'The question \'{$a}\' in the file is invalid or not supported. Nothing was imported.';
$string['bulkidnumberpreview'] = 'Preview';
$string['bulkidnumberqtype'] = 'The question with ID number \'{$a->idnumber}\' has type {$a->file} in the file but {$a->bank} in the question bank. Nothing was imported.';
$string['bulkidnumbersummary'] = 'New versions: {$a->version}. Unchanged: {$a->unchanged}. New questions: {$a->new}. Skipped: {$a->skip}. Failed: {$a->failed}.';
$string['bulkidnumbersummarypreview'] = 'Preview, nothing has been saved. New versions: {$a->version}. Unchanged: {$a->unchanged}. New questions: {$a->new}. Skipped: {$a->skip}.';
$string['bulkinstructions'] = 'Category: {$a}. Download the XML, edit the questions without changing their source identifiers, and upload it here. Editable questions in this category and its subcategories are included. Each question stays in its original category. Unchanged questions get no new version. The file is validated before import; individual save errors are reported separately.';
$string['bulkmissingidentity'] = 'A question is missing its source identifier. Use an XML file exported by this plugin and retain the source identifiers.';
$string['bulkopen'] = 'Export or import multiple question versions in this category';
$string['bulkparseerror'] = 'The question with source ID {$a} is invalid, unsupported, or has a different question type.';
$string['bulkresultcategory'] = 'Category';
$string['bulkresultdetails'] = 'Details';
$string['bulkresultdraft'] = 'New version created as Draft';
$string['bulkresultfailed'] = 'Failed';
$string['bulkresultquestion'] = 'Question';
$string['bulkresultstatus'] = 'Result';
$string['bulkresultsuccess'] = 'New version created';
$string['bulkresultsummary'] = 'New versions created successfully: {$a->successes}. Unchanged, no new version: {$a->unchanged}. Total: {$a->total}.';
$string['bulkstale'] = 'The question with source ID {$a} has a newer version. Export it again before importing.';
$string['bulktitle'] = 'Bulk export and import question versions';
$string['event:question_version_imported'] = 'Question version imported';
$string['forceimport'] = 'Import with warnings as Draft';
$string['forceimport_help'] = 'By default, question-type save warnings stop this upload. Enable this option to retain a version with warnings as Draft for review or repair, leaving existing versions unchanged. Imports without warnings are still saved as Ready. Save errors cannot be overridden.';
$string['importandmergetags'] = 'Import and merge tags';
$string['importasversionbulk'] = 'Import a new version';
$string['importasversionbulk_help'] = 'Imports a question from a file but creates a new version of an existing question';
$string['importedwithwarningsasdraft'] = 'The new version was imported as Draft for review or repair.';
$string['importerror'] = 'Error while importing the file';
$string['importnewversionofx'] = 'Import a new version of question {$a}';
$string['pluginname'] = 'Import questions as new versions (bulk, ID number)';
$string['privacy:metadata'] = 'The Import question as new version question bank plugin does not store any personal data.';
$string['questionimportedasversion'] = 'New version of question \'{$a}\' imported successfully.';
$string['questionimportedwithwarnings'] = 'New version of question \'{$a->name}\' imported successfully. However, an issue was raised: {$a->notice}';
$string['questionimportfailed'] = 'Question import failed for \'{$a->name}\'. {$a->error}';
$string['toomanyquestionsinfile'] = 'Your file did not contain exactly one question!';
$string['unknownerror'] = 'There was an error saving the question.';
