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
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Round-trip and identity validation for category imports.
 *
 * @package qbank_importasversionbulk
 * @copyright 2026 Moodle contributors
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qbank_importasversionbulk\bulk
 */
final class bulk_test extends \advanced_testcase {
    /** @var \stdClass */
    private $course;
    /** @var \stdClass */
    private $category;
    /** @var array */
    private $questions;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $this->category = $generator->create_question_category([
            'contextid' => \context_course::instance($this->course->id)->id,
        ]);
        $this->questions = [
            $generator->create_question('truefalse', null, ['category' => $this->category->id, 'name' => 'First']),
            $generator->create_question('truefalse', null, ['category' => $this->category->id, 'name' => 'Second']),
        ];
    }

    /**
     * Import an XML string using Moodle's XML parser.
     *
     * @param string $xml XML content.
     * @param bool $skipunchanged Skip questions without changes.
     * @return array Import results.
     */
    private function import_xml(string $xml, bool $skipunchanged = false): array {
        $file = make_request_directory() . '/bulk.xml';
        file_put_contents($file, $xml);
        $format = new \qformat_xml();
        $format->displayprogress = false;
        $format->setCourse($this->course);
        $format->setContexts([\context_course::instance($this->course->id)]);
        return bulk::import($format, $file, $this->category, false, false, $skipunchanged);
    }

    public function test_export_edit_and_import_multiple_questions(): void {
        global $DB;

        $xml = bulk::export($this->category);
        $this->assertSame(2, substr_count($xml, '<qbank_importasversionbulk_source '));
        $xml = str_replace('<text>First</text>', '<text>Renamed</text>', $xml);
        $results = $this->import_xml($xml);
        $this->assertCount(2, $results);
        foreach ($results as $result) {
            $this->assertEmpty($result['result']->error ?? null);
        }
        foreach ($this->questions as $question) {
            $original = \question_bank::load_question($question->id);
            $versions = $DB->get_records(
                'question_versions',
                ['questionbankentryid' => $original->questionbankentryid],
                'version'
            );
            $this->assertCount(2, $versions);
            $newversion = end($versions);
            $this->assertEquals(2, $newversion->version);
            $this->assertNotEquals($question->id, $newversion->questionid);
        }
        $this->assertEquals(2, $DB->count_records(
            'question_bank_entries',
            ['questioncategoryid' => $this->category->id]
        ));
        $this->assertTrue($DB->record_exists('question', ['name' => 'Renamed']));
    }

    public function test_export_and_import_questions_from_subcategories(): void {
        global $DB;

        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $subcategory = $generator->create_question_category([
            'name' => 'Nested questions',
            'parent' => $this->category->id,
        ]);
        $childquestion = $generator->create_question('truefalse', null, [
            'category' => $subcategory->id,
            'name' => 'Nested question',
        ]);

        $xml = bulk::export($this->category);
        $this->assertSame(3, substr_count($xml, '<qbank_importasversionbulk_source '));
        $results = $this->import_xml($xml);
        $childresult = array_values(array_filter($results, static function ($item) {
            return $item['name'] === 'Nested question';
        }));
        $this->assertCount(1, $childresult);
        $this->assertSame('Nested questions', $childresult[0]['category']);
        $this->assertEmpty($childresult[0]['result']->error ?? null);

        $original = \question_bank::load_question($childquestion->id);
        $versions = $DB->get_records('question_versions', [
            'questionbankentryid' => $original->questionbankentryid,
        ], 'version');
        $this->assertCount(2, $versions);
        $newversion = end($versions);
        $this->assertNotEquals($childquestion->id, $newversion->questionid);
    }

    public function test_import_rejects_question_outside_category_tree(): void {
        global $DB;

        $xml = bulk::export($this->category);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $outsidecategory = $generator->create_question_category([
            'contextid' => \context_course::instance($this->course->id)->id,
        ]);
        $outsidequestion = $generator->create_question('truefalse', null, [
            'category' => $outsidecategory->id,
            'name' => 'Outside question',
        ]);
        $outsidequestion = \question_bank::load_question($outsidequestion->id);
        $xml = preg_replace_callback(
            '/<qbank_importasversionbulk_source id="[^"]+">[^<]*<\/qbank_importasversionbulk_source>/',
            static function () use ($outsidequestion) {
                return '<qbank_importasversionbulk_source id="' . $outsidequestion->id . '">' .
                    htmlspecialchars($outsidequestion->stamp, ENT_QUOTES | ENT_XML1, 'UTF-8') .
                    '</qbank_importasversionbulk_source>';
            },
            $xml,
            1
        );
        try {
            $this->import_xml($xml);
            $this->fail('A question outside the selected category tree was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('bulkidentityerror', $e->errorcode);
        }
        $this->assertEquals(3, $DB->count_records('question_versions'));
    }

    /**
     * Any invalid identity in the file stops the whole import.
     *
     * @dataProvider invalid_files
     * @param string $change File corruption to apply.
     * @param string $error Expected error code.
     */
    public function test_invalid_identity_rejects_entire_file(string $change, string $error): void {
        global $DB;

        $xml = bulk::export($this->category);
        if ($change === 'missing') {
            $index = 0;
            $xml = preg_replace_callback(
                '/<qbank_importasversionbulk_source[^>]*>[^<]*<\/qbank_importasversionbulk_source>/',
                static function ($match) use (&$index) {
                    return ++$index === 2 ? '' : $match[0];
                },
                $xml
            );
        } else if ($change === 'mismatch') {
            $xml = preg_replace('/(<qbank_importasversionbulk_source id=")\d+(")/', '${1}999999${2}', $xml, 1);
        } else if ($change === 'duplicate') {
            $first = null;
            $xml = preg_replace_callback(
                '/<qbank_importasversionbulk_source[^>]*>[^<]*<\/qbank_importasversionbulk_source>/',
                static function ($match) use (&$first) {
                    if ($first === null) {
                        $first = $match[0];
                    }
                    return $first;
                },
                $xml
            );
        } else if ($change === 'type') {
            $xml = preg_replace('/<question type="truefalse">/', '<question type="description">', $xml, 1);
        }
        try {
            $this->import_xml($xml);
            $this->fail('Invalid file was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame($error, $e->errorcode);
        }
        $this->assertEquals(2, $DB->count_records('question_versions'));
    }

    /**
     * Ways to corrupt the identities in an exported file.
     *
     * @return array Change and expected error code.
     */
    public static function invalid_files(): array {
        return [
            ['missing', 'bulkmissingidentity'],
            ['mismatch', 'bulkidentityerror'],
            ['duplicate', 'bulkidentityerror'],
            ['type', 'bulkparseerror'],
        ];
    }

    public function test_stale_export_is_rejected(): void {
        global $DB;

        $xml = bulk::export($this->category);
        $this->import_xml($xml);
        try {
            $this->import_xml($xml);
            $this->fail('Stale file was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('bulkstale', $e->errorcode);
        }
        $this->assertEquals(4, $DB->count_records('question_versions'));
    }

    public function test_save_failure_is_reported_without_stopping_other_questions(): void {
        global $DB;

        $xml = bulk::export($this->category);
        $property = new \ReflectionProperty(\question_bank::class, 'questiontypes');
        $property->setAccessible(true);
        $original = $property->getValue();
        $types = $original;
        $types['truefalse'] = $this->getMockBuilder(\qtype_truefalse::class)
            ->onlyMethods(['name', 'save_question_options'])->getMock();
        $types['truefalse']->method('name')->willReturn('truefalse');
        $types['truefalse']->expects($this->exactly(2))->method('save_question_options')
            ->willReturnOnConsecutiveCalls(false, true);
        $property->setValue(null, $types);
        try {
            $results = $this->import_xml($xml);
        } finally {
            $property->setValue(null, $original);
        }
        $this->assertCount(2, $results);
        $this->assertNotEmpty($results[0]['result']->error);
        $this->assertTrue($results[1]['result']);
        $this->assertEquals(3, $DB->count_records('question_versions'));
    }

    public function test_import_requires_edit_permission_for_every_question(): void {
        global $DB;

        $xml = bulk::export($this->category);
        $this->setUser($this->getDataGenerator()->create_user());
        try {
            $this->import_xml($xml);
            $this->fail('Import without edit permission was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $this->assertEquals(2, $DB->count_records('question_versions'));
    }

    public function test_unchanged_questions_get_no_new_version(): void {
        global $DB;

        $xml = bulk::export($this->category);
        $xml = str_replace('<text>First</text>', '<text>Renamed</text>', $xml);
        $results = $this->import_xml($xml, true);
        $this->assertSame([false, true], array_column($results, 'unchanged'));
        $this->assertEquals(3, $DB->count_records('question_versions'));
        $this->assertTrue($DB->record_exists('question', ['name' => 'Renamed']));
    }
}
