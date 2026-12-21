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

namespace qbank_importasversionbulk;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/question/editlib.php');
require_once($CFG->libdir . '/xmlize.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Change detection for every standard question type (and STACK, if installed).
 *
 * For each question type, an exported question must count as unchanged, every single changed value in the file
 * must count as changed, and an imported new version must count as unchanged when the same file is uploaded again.
 *
 * @package qbank_importasversionbulk
 * @copyright 2026 Moodle contributors
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qbank_importasversionbulk\bulk::is_unchanged
 */
final class qtypes_change_detection_test extends \advanced_testcase {
    /** @var \stdClass */
    private $course;
    /** @var \context_course */
    private $context;
    /** @var \stdClass */
    private $category;

    /**
     * Question types with a test question that the generator can create.
     *
     * @return array Question type and test question name.
     */
    public static function question_types(): array {
        $types = [
            'truefalse' => 'true', 'shortanswer' => 'frogtoad', 'numerical' => 'pi', 'multichoice' => 'two_of_four',
            'match' => 'foursubq', 'essay' => 'editor', 'description' => 'info', 'multianswer' => 'twosubq',
            'calculated' => 'sum', 'calculatedsimple' => 'sumwithvariants', 'calculatedmulti' => 'singleresponse',
            'ddwtos' => 'fox', 'gapselect' => 'missingchoiceno', 'ddimageortext' => 'xsection', 'ddmarker' => 'mkmap',
            'ordering' => null, 'stack' => 'test3',
        ];
        $result = [];
        foreach ($types as $qtype => $which) {
            $result[$qtype] = [$qtype, $which];
        }
        return $result;
    }

    /**
     * Export a saved question version as a Moodle XML file.
     *
     * @param int $questionid Question version.
     * @return string XML.
     */
    private function export(int $questionid): string {
        $format = new \qformat_xml();
        $data = clone \question_bank::load_question_data($questionid);
        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n" . $format->writequestion($data) . "</quiz>\n";
    }

    /**
     * Import a file by ID number.
     *
     * @param string $xml File content.
     * @param bool $preview Preview only.
     * @return array Rows.
     */
    private function import(string $xml, bool $preview): array {
        $file = make_request_directory() . '/file.xml';
        file_put_contents($file, $xml);
        $format = new \qformat_xml();
        $format->displayprogress = false;
        $format->setCourse($this->course);
        $format->setContexts([$this->context]);
        $format->importpreprocess();
        ob_start();
        try {
            return bulk::import_by_idnumber(
                $format,
                $file,
                $this->category,
                [$this->context],
                $this->course,
                true,
                false,
                true,
                $preview
            );
        } finally {
            ob_end_clean();
        }
    }

    /**
     * Parse a file with one question into the canonical form used for comparison.
     *
     * Values that Moodle's XML import ignores or replaces by a default give the same result, so changing them in a
     * file cannot change the question.
     *
     * @param string $xml File content.
     * @return array Canonical form.
     */
    private function parse(string $xml): array {
        $format = new \qformat_xml();
        $format->setCourse($this->course);
        $format->setContexts([$this->context]);
        ob_start();
        $questions = $format->import_questions(xmlize($xml, 0, 'UTF-8', true)['quiz']['#']['question']);
        ob_end_clean();
        $normalise = new \ReflectionMethod(bulk::class, 'normalise');
        $normalise->setAccessible(true);
        return $normalise->invoke(null, $questions[0]);
    }

    /**
     * Change detection works for this question type.
     *
     * @dataProvider question_types
     * @param string $qtype Question type.
     * @param string|null $which Test question.
     */
    public function test_change_detection(string $qtype, ?string $which): void {
        global $CFG, $DB;

        if (!\core_component::get_plugin_directory('qtype', $qtype) || !get_config('qtype_' . $qtype, 'version')) {
            $this->markTestSkipped("qtype_{$qtype} is not installed.");
        }
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        if ($qtype === 'stack') {
            require_once($CFG->dirroot . '/question/type/stack/tests/fixtures/test_maxima_configuration.php');
            if (!\qtype_stack_test_config::is_test_config_available()) {
                $this->markTestSkipped('No Maxima connection is configured for STACK tests.');
            }
            \qtype_stack_test_config::setup_test_maxima_connection();
        }
        $this->course = $this->getDataGenerator()->create_course();
        $this->context = \context_course::instance($this->course->id);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $this->category = $generator->create_question_category(['contextid' => $this->context->id]);
        try {
            $question = $generator->create_question($qtype, $which, ['category' => $this->category->id, 'idnumber' => 'Q1']);
            $xml = $this->export($question->id);
            $this->parse($xml);
            if (strpos($xml, '<idnumber>Q1</idnumber>') === false) {
                throw new \coding_exception('The ID number is not kept for this question type.');
            }
        } catch (\Throwable $e) {
            // Older Moodle versions lack some test questions, or cannot read their own XML export of them.
            $this->markTestSkipped("No test question of type {$qtype} that Moodle's XML format can export and import: " .
                $e->getMessage());
        }

        $this->assertSame('unchanged', $this->import($xml, true)[0]['action']);

        // Change every value in the file, one at a time.
        $dom = new \DOMDocument();
        $dom->loadXML($xml);
        $count = (new \DOMXPath($dom))->query('//question//*[not(*)]')->length;
        $missed = [];
        for ($i = 0; $i < $count; $i++) {
            $changed = new \DOMDocument();
            $changed->loadXML($xml);
            $node = (new \DOMXPath($changed))->query('//question//*[not(*)]')->item($i);
            if ($node->nodeName === 'idnumber') {
                continue;
            }
            $value = trim($node->textContent);
            if ($value === '0' || $value === '1') {
                $new = $value === '0' ? '1' : '0';
            } else if (is_numeric($value)) {
                $new = (string) ($value + 1);
            } else if ($value === 'true' || $value === 'false') {
                $new = $value === 'true' ? 'false' : 'true';
            } else {
                $new = $node->textContent . ' X';
            }
            $node->textContent = $new;
            try {
                $rows = $this->import($changed->saveXML(), true);
            } catch (\Throwable $e) {
                // An invalid value stops the whole file (or, for some question types, raises a PHP warning while
                // parsing), so it cannot create a version.
                continue;
            }
            if ($rows[0]['action'] !== 'version' && $this->parse($changed->saveXML()) !== $this->parse($xml)) {
                $missed[] = $node->getNodePath() . ": '{$value}' to '{$new}' ";
            }
        }
        $this->assertSame([], $missed, 'Changes that were not detected');

        // Import a changed question, then the same file again.
        $changed = preg_replace('/(<questiontext format="[a-z_]+">\s*<text>(<!\[CDATA\[)?)/', '$1Changed ', $xml, 1);
        $rows = $this->import($changed, false);
        $this->assertSame('version', $rows[0]['action']);
        $this->assertEmpty($rows[0]['result']->error ?? null);
        $this->assertSame('unchanged', $this->import($changed, true)[0]['action']);
        $latest = $DB->get_field_sql(
            'SELECT qv.questionid
               FROM {question_versions} qv
               JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
              WHERE qbe.idnumber = :idnumber AND qv.version = 2',
            ['idnumber' => 'Q1'],
            MUST_EXIST
        );
        $this->assertStringContainsString('Changed', \question_bank::load_question($latest)->questiontext);
    }
}
