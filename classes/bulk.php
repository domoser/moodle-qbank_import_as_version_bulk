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

    /**
     * Match the questions of any Moodle XML file by ID number and import them.
     *
     * Every question in the file is parsed and matched before anything is saved. A question whose ID number
     * belongs to exactly one question bank entry in the question bank of $category gets a new version of that
     * entry, which stays in its category. Other questions are created as new questions with Moodle's standard
     * import, which uses the categories in the file below $category, or skipped if $createnew is false.
     *
     * @param qformat_xml $format XML parser for the matched questions.
     * @param string $filename Uploaded file.
     * @param \stdClass $category Category where the page was opened; its question bank is searched.
     * @param array $contexts Contexts the user may import into.
     * @param \stdClass $course Current course.
     * @param bool $createnew Create questions that have no match.
     * @param bool $mergetags Merge existing tags.
     * @param bool $force Save warnings as drafts.
     * @param bool $preview Only return the plan, save nothing.
     * @return array One row per question with name, idnumber, category, action and (after import) result.
     */
    public static function import_by_idnumber(qformat_xml $format, string $filename, \stdClass $category,
            array $contexts, \stdClass $course, bool $createnew, bool $mergetags, bool $force, bool $preview): array {
        global $DB;

        if (!is_readable($filename) || ($content = file_get_contents($filename)) === false || $content === '') {
            throw new \moodle_exception('cannotread', 'question');
        }
        $content = \core_text::trim_utf8_bom($content);
        try {
            $xml = xmlize($content, 0, 'UTF-8', true);
        } catch (\xml_format_exception $e) {
            throw new \moodle_exception('bulkbadxml', 'qbank_importasversion', '', $e->getMessage());
        }
        $nodes = $xml['quiz']['#']['question'] ?? [];

        // The same question elements as DOM nodes, so that unmatched questions can be written to a new file.
        $dom = new \DOMDocument();
        if (!$dom->loadXML($content, LIBXML_NONET) || !$dom->documentElement) {
            throw new \moodle_exception('bulkbadxml', 'qbank_importasversion', '', '');
        }
        $domnodes = [];
        foreach ($dom->documentElement->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->tagName === 'question') {
                $domnodes[] = $child;
            }
        }
        if (count($domnodes) !== count($nodes)) {
            throw new \moodle_exception('bulkbadxml', 'qbank_importasversion', '', '');
        }

        $categoryids = $DB->get_fieldset_select('question_categories', 'id', 'contextid = :contextid',
            ['contextid' => $category->contextid]);
        [$insql, $inparams] = $DB->get_in_or_equal($categoryids, SQL_PARAMS_NAMED);

        $rows = [];
        $seen = [];
        $hasnew = false;
        $keep = [];
        foreach ($nodes as $index => $node) {
            $type = $node['@']['type'] ?? '';
            if ($type === 'category') {
                $keep[$index] = true;
                continue;
            }
            $parsed = $format->import_questions([$node]);
            if (!$parsed || count($parsed) !== 1 || $format->importerrors) {
                $name = trim((string) ($node['#']['name'][0]['#']['text'][0]['#'] ?? ''));
                throw new \moodle_exception('bulkidnumberparseerror', 'qbank_importasversion', '', $name);
            }
            $parsed = $parsed[0];
            $idnumber = trim((string) ($parsed->idnumber ?? ''));
            $row = ['name' => $parsed->name, 'idnumber' => $idnumber, 'category' => '', 'action' => 'new'];

            $entry = null;
            if ($idnumber !== '') {
                if (isset($seen[$idnumber])) {
                    throw new \moodle_exception('bulkidnumberduplicate', 'qbank_importasversion', '', $idnumber);
                }
                $seen[$idnumber] = true;
                $entries = $DB->get_records_select('question_bank_entries',
                    "idnumber = :idnumber AND questioncategoryid $insql",
                    ['idnumber' => $idnumber] + $inparams);
                if (count($entries) > 1) {
                    throw new \moodle_exception('bulkidnumberambiguous', 'qbank_importasversion', '', $idnumber);
                }
                $entry = reset($entries) ?: null;
            }

            if ($entry) {
                $latestid = $DB->get_field_sql(
                    'SELECT questionid FROM {question_versions}
                      WHERE questionbankentryid = :entry
                   ORDER BY version DESC', ['entry' => $entry->id], IGNORE_MULTIPLE);
                $question = question_bank::load_question($latestid);
                question_require_capability_on($question, 'edit');
                if ($parsed->qtype !== $question->qtype->name()) {
                    throw new \moodle_exception('bulkidnumberqtype', 'qbank_importasversion', '', (object) [
                        'idnumber' => $idnumber, 'file' => $parsed->qtype, 'bank' => $question->qtype->name()]);
                }
                if (!empty($parsed->fraction) && is_array($parsed->fraction)) {
                    foreach ($parsed->fraction as $i => $fraction) {
                        $grade = match_grade_options(question_bank::fraction_options_full(), $fraction, 'error');
                        if ($grade === false) {
                            throw new \moodle_exception('bulkidnumberparseerror', 'qbank_importasversion', '',
                                $parsed->name);
                        }
                        $parsed->fraction[$i] = $grade;
                    }
                }
                $row['action'] = 'version';
                $row['category'] = $DB->get_field('question_categories', 'name',
                    ['id' => $entry->questioncategoryid], MUST_EXIST);
                $row['question'] = $question;
                $row['parsed'] = $parsed;
            } else if ($createnew) {
                $hasnew = true;
                $keep[$index] = true;
            } else {
                $row['action'] = 'skip';
            }
            $rows[] = $row;
        }
        if (!$rows) {
            throw new \moodle_exception('noquestionsinfile', 'question');
        }
        if ($hasnew) {
            $context = \context::instance_by_id($category->contextid);
            require_capability('moodle/question:add', $context);
        }
        if ($preview) {
            return array_map(static function (array $row): array {
                unset($row['question'], $row['parsed']);
                return $row;
            }, $rows);
        }

        // New versions of matched questions.
        foreach ($rows as $i => $row) {
            if ($row['action'] === 'version') {
                $rows[$i]['result'] = importer::import_parsed_question($format, $row['question'], $row['parsed'],
                    $mergetags, $force, true);
            }
        }

        // New questions with Moodle's standard import, so that categories from the file work as usual.
        if ($hasnew) {
            foreach (array_reverse(array_keys($domnodes)) as $index) {
                if (empty($keep[$index])) {
                    $dom->documentElement->removeChild($domnodes[$index]);
                }
            }
            $newfile = make_request_directory() . '/new-questions.xml';
            file_put_contents($newfile, $dom->saveXML());

            $standard = new qformat_xml();
            $standard->setCategory($category);
            $standard->setContexts($contexts);
            $standard->setCourse($course);
            $standard->setFilename($newfile);
            $standard->setRealfilename('new-questions.xml');
            $standard->setMatchgrades('error');
            $standard->setCatfromfile(true);
            $standard->setContextfromfile(true);
            $standard->setStoponerror(true);
            ob_start();
            $ok = $standard->importpreprocess() && $standard->importprocess() && $standard->importpostprocess();
            $output = ob_get_clean();
            $questionids = $standard->questionids ?? [];
            foreach ($rows as $i => $row) {
                if ($row['action'] !== 'new') {
                    continue;
                }
                $result = new \stdClass();
                $questionid = $ok ? array_shift($questionids) : null;
                if ($questionid) {
                    $rows[$i]['category'] = $DB->get_field_sql(
                        'SELECT qc.name
                           FROM {question_versions} qv
                           JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                           JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                          WHERE qv.questionid = :id', ['id' => $questionid]);
                } else {
                    $result->error = trim(html_to_text($output, 0, false)) ?:
                        get_string('unknownerror', 'qbank_importasversion');
                }
                $rows[$i]['result'] = $result;
            }
        }

        foreach ($rows as $i => $row) {
            unset($rows[$i]['question'], $rows[$i]['parsed']);
        }
        return $rows;
    }
}
