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

namespace qbank_importasversion;

use qformat_xml;
use question_bank;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Export and import a category's questions with their original version identity.
 *
 * @package qbank_importasversion
 * @copyright 2026 Moodle contributors
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bulk {
    /**
     * Export editable latest versions in a category and its subcategories.
     *
     * @param \stdClass $category Question category.
     * @return string Moodle XML with identity metadata.
     */
    public static function export(\stdClass $category): string {
        global $COURSE, $DB;

        $format = new qformat_xml();
        $format->setCourse($COURSE);
        $output = '';
        foreach (get_questions_category($category, true, true, true, true) as $question) {
            if ($question->qtype === 'random' ||
                    $question->status === \core_question\local\bank\question_version_status::QUESTION_STATUS_HIDDEN ||
                    !question_has_capability_on($question, 'view') || !question_has_capability_on($question, 'edit')) {
                continue;
            }
            $original = question_bank::load_question($question->id);
            if (empty($original->stamp)) {
                throw new \moodle_exception('bulkidentityerror', 'qbank_importasversion', '', $question->name);
            }
            $question->contextid = $DB->get_field('question_categories', 'contextid', ['id' => $question->category]);
            $question->idnumber = $original->idnumber;
            $xml = $format->writequestion($question);
            if ($xml === null || $xml === '') {
                throw new \moodle_exception('bulkexporterror', 'qbank_importasversion', '', $question->name);
            }
            $identity = "\n    <qbank_importasversion_source id=\"{$question->id}\">" .
                htmlspecialchars($original->stamp, ENT_QUOTES | ENT_XML1, 'UTF-8') .
                '</qbank_importasversion_source>';
            $xml = preg_replace_callback('/(<question\s+type="[^"]+">)/',
                static function ($match) use ($identity) {
                    return $match[1] . $identity;
                }, $xml, 1, $count);
            if ($count !== 1) {
                throw new \moodle_exception('bulkexporterror', 'qbank_importasversion', '', $question->name);
            }
            $output .= $xml . "\n";
        }
        if ($output === '') {
            throw new \moodle_exception('bulkemptyexport', 'qbank_importasversion');
        }
        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n" . $output . "</quiz>\n";
    }

    /**
     * Validate the complete file before creating any versions, then import each question independently.
     *
     * @param qformat_xml $format XML parser.
     * @param string $filename Uploaded file.
     * @param \stdClass $category Root of the allowed category subtree.
     * @param bool $mergetags Merge existing tags.
     * @param bool $force Save warnings as drafts.
     * @return array Results with name and result for each question.
     */
    public static function import(qformat_xml $format, string $filename, \stdClass $category,
            bool $mergetags, bool $force): array {
        global $DB;

        if (!is_readable($filename) || ($content = file_get_contents($filename)) === false || $content === '') {
            throw new \moodle_exception('cannotread', 'question');
        }
        try {
            $xml = xmlize(\core_text::trim_utf8_bom($content), 0, 'UTF-8', true);
        } catch (\xml_format_exception $e) {
            throw new \moodle_exception('bulkbadxml', 'qbank_importasversion', '', $e->getMessage());
        }
        $nodes = $xml['quiz']['#']['question'] ?? [];
        if (!$nodes) {
            throw new \moodle_exception('noquestionsinfile', 'question');
        }

        $categoryids = question_categorylist($category->id);
        $items = [];
        $seen = [];
        foreach ($nodes as $node) {
            $sources = $node['#']['qbank_importasversion_source'] ?? [];
            $id = $sources[0]['@']['id'] ?? '';
            $stamp = $sources[0]['#'] ?? '';
            if (count($sources) !== 1 || !is_string($id) || !ctype_digit($id) || (int) $id <= 0 ||
                    !is_string($stamp) || $stamp === '') {
                throw new \moodle_exception('bulkmissingidentity', 'qbank_importasversion');
            }
            $record = $DB->get_record_sql(
                'SELECT q.id, q.stamp, q.qtype, qv.questionbankentryid, qv.version,
                        qbe.questioncategoryid
                   FROM {question} q
                   JOIN {question_versions} qv ON qv.questionid = q.id
                   JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                  WHERE q.id = :id',
                ['id' => (int) $id]
            );
            if (!$record || !hash_equals((string) $record->stamp, $stamp) ||
                    !in_array($record->questioncategoryid, $categoryids) ||
                    isset($seen[$record->questionbankentryid])) {
                throw new \moodle_exception('bulkidentityerror', 'qbank_importasversion', '', $id);
            }
            $latest = $DB->get_field_sql(
                'SELECT MAX(version) FROM {question_versions} WHERE questionbankentryid = :entry',
                ['entry' => $record->questionbankentryid]
            );
            if ((int) $latest !== (int) $record->version) {
                throw new \moodle_exception('bulkstale', 'qbank_importasversion', '', $id);
            }
            $question = question_bank::load_question($record->id);
            question_require_capability_on($question, 'edit');
            $parsed = $format->import_questions([$node]);
            if (count($parsed) !== 1 || $format->importerrors || ($parsed[0]->qtype ?? '') !== $record->qtype) {
                throw new \moodle_exception('bulkparseerror', 'qbank_importasversion', '', $id);
            }
            if (!empty($parsed[0]->fraction) && is_array($parsed[0]->fraction)) {
                foreach ($parsed[0]->fraction as $index => $fraction) {
                    $grade = match_grade_options(question_bank::fraction_options_full(), $fraction, 'error');
                    if ($grade === false) {
                        throw new \moodle_exception('bulkparseerror', 'qbank_importasversion', '', $id);
                    }
                    $parsed[0]->fraction[$index] = $grade;
                }
            }
            $seen[$record->questionbankentryid] = true;
            $items[] = [
                'question' => $question,
                'parsed' => $parsed[0],
                'category' => $DB->get_field(
                    'question_categories',
                    'name',
                    ['id' => $record->questioncategoryid],
                    MUST_EXIST
                ),
            ];
        }

        $results = [];
        foreach ($items as $item) {
            $question = $item['question'];
            $results[] = [
                'name' => $question->name,
                'category' => $item['category'],
                'result' => importer::import_parsed_question(
                    $format,
                    $question,
                    $item['parsed'],
                    $mergetags,
                    $force,
                    true
                ),
            ];
        }
        return $results;
    }
}
