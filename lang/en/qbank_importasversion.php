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
 * @package   qbank_importasversion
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
$string['bulkinstructions'] = 'Category: {$a}. Download the XML, edit the questions without changing their source identifiers, and upload it here. Editable questions in this category and its subcategories are included. Each question stays in its original category. The file is validated before import; individual save errors are reported separately.';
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
$string['bulkresultsummary'] = 'New versions created successfully: {$a->successes} of {$a->total}.';
$string['bulkstale'] = 'The question with source ID {$a} has a newer version. Export it again before importing.';
$string['bulktitle'] = 'Bulk export and import question versions';
$string['event:question_version_imported'] = 'Question version imported';
$string['forceimport'] = 'Import with warnings as Draft';
$string['forceimport_help'] = 'By default, question-type save warnings stop this upload. Enable this option to retain a version with warnings as Draft for review or repair, leaving existing versions unchanged. Imports without warnings are still saved as Ready. Save errors cannot be overridden.';
$string['importandmergetags'] = 'Import and merge tags';
$string['importasversion'] = 'Import a new version';
$string['importasversion_help'] = 'Imports a question from a file but creates a new version of an existing question';
$string['importedwithwarningsasdraft'] = 'The new version was imported as Draft for review or repair.';
$string['importerror'] = 'Error while importing the file';
$string['importnewversionofx'] = 'Import a new version of question {$a}';
$string['pluginname'] = 'Import question as new version';
$string['privacy:metadata'] = 'The Import question as new version question bank plugin does not store any personal data.';
$string['questionimportedasversion'] = 'New version of question \'{$a}\' imported successfully.';
$string['questionimportedwithwarnings'] = 'New version of question \'{$a->name}\' imported successfully. However, an issue was raised: {$a->notice}';
$string['questionimportfailed'] = 'Question import failed for \'{$a->name}\'. {$a->error}';
$string['toomanyquestionsinfile'] = 'Your file did not contain exactly one question!';
$string['unknownerror'] = 'There was an error saving the question.';
