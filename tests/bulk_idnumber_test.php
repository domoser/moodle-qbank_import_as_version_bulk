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
 * Import of any Moodle XML file, matching questions by ID number.
 *
 * @package qbank_importasversionbulk
 * @copyright 2026 Moodle contributors
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qbank_importasversionbulk\bulk::import_by_idnumber
 */
final class bulk_idnumber_test extends \advanced_testcase {
    /** @var \stdClass */
    private $course;
    /** @var \context_course */
    private $context;
    /** @var \stdClass */
    private $category;
    /** @var \stdClass */
    private $subcategory;
    /** @var \core_question_generator */
    private $generator;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->context = \context_course::instance($this->course->id);
        $this->generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $this->category = $this->generator->create_question_category([
            'contextid' => $this->context->id, 'name' => 'AM']);
        $this->subcategory = $this->generator->create_question_category([
            'contextid' => $this->context->id, 'parent' => $this->category->id, 'name' => '52 DGL']);
        $this->generator->create_question('shortanswer', null, [
            'category' => $this->subcategory->id, 'name' => 'Old A', 'idnumber' => 'B_T2_4.6.3-F06']);
        $this->generator->create_question('truefalse', null, [
            'category' => $this->category->id, 'name' => 'Old B', 'idnumber' => 'A_1.1-F01']);
    }

    /**
     * One shortanswer question as Moodle XML.
     *
     * @param string $name Name.
     * @param string $idnumber ID number, empty for none.
     * @param string $text Question text.
     * @return string XML.
     */
    private static function shortanswer(string $name, string $idnumber, string $text = 'Changed text'): string {
        $id = $idnumber === '' ? '' : "<idnumber>{$idnumber}</idnumber>";
        return <<<XML
  <question type="shortanswer">
    <name><text>{$name}</text></name>
    <questiontext format="html"><text><![CDATA[<p>{$text}</p>]]></text></questiontext>
    <generalfeedback format="html"><text></text></generalfeedback>
    <defaultgrade>1</defaultgrade>
    <penalty>0.3333333</penalty>
    <hidden>0</hidden>
    {$id}
    <usecase>0</usecase>
    <answer fraction="100" format="moodle_auto_format"><text>42</text><feedback format="html"><text></text></feedback></answer>
  </question>

XML;
    }

    /**
     * Run the import.
     *
     * @param string $questions Question elements.
     * @param bool $createnew Create unmatched questions.
     * @param bool $preview Preview only.
     * @return array Rows.
     */
    private function import(string $questions, bool $createnew = true, bool $preview = false): array {
        $file = make_request_directory() . '/idnumber.xml';
        file_put_contents($file, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n{$questions}</quiz>\n");
        $format = new \qformat_xml();
        $format->displayprogress = false;
        $format->setCourse($this->course);
        $format->setContexts([$this->context]);
        $this->assertTrue($format->importpreprocess());
        return bulk::import_by_idnumber(
            $format,
            $file,
            $this->category,
            [$this->context],
            $this->course,
            $createnew,
            false,
            false,
            $preview
        );
    }

    /**
     * Versions of the entry with this ID number, oldest first.
     *
     * @param string $idnumber ID number.
     * @return array Question records with version and category.
     */
    private function versions(string $idnumber): array {
        global $DB;
        return array_values($DB->get_records_sql(
            'SELECT q.id, q.name, q.questiontext, qv.version, qbe.questioncategoryid
               FROM {question_bank_entries} qbe
               JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
               JOIN {question} q ON q.id = qv.questionid
              WHERE qbe.idnumber = :idnumber
           ORDER BY qv.version',
            ['idnumber' => $idnumber]
        ));
    }

    public function test_matching_idnumber_creates_new_version_in_existing_category(): void {
        $rows = $this->import(self::shortanswer('New A', 'B_T2_4.6.3-F06'));
        $this->assertCount(1, $rows);
        $this->assertSame('version', $rows[0]['action']);
        $this->assertSame('52 DGL', $rows[0]['category']);
        $this->assertEmpty($rows[0]['result']->error ?? null);

        $versions = $this->versions('B_T2_4.6.3-F06');
        $this->assertCount(2, $versions);
        $this->assertSame('New A', $versions[1]->name);
        $this->assertStringContainsString('Changed text', $versions[1]->questiontext);
        $this->assertEquals($this->subcategory->id, $versions[1]->questioncategoryid);
    }

    public function test_unmatched_questions_are_created_using_file_categories(): void {
        global $DB;
        $category = <<<XML
  <question type="category">
    <category><text>\$course\$/top/AM/53 WR</text></category>
  </question>

XML;
        $rows = $this->import(self::shortanswer('New A', 'B_T2_4.6.3-F06') . $category .
            self::shortanswer('Brand new', 'B_T2_5.1-F01') . self::shortanswer('No idnumber', ''));
        $this->assertSame(['version', 'new', 'new'], array_column($rows, 'action'));
        $this->assertSame('53 WR', $rows[1]['category']);
        $this->assertSame('53 WR', $rows[2]['category']);
        $this->assertEmpty($rows[1]['result']->error ?? null);
        $this->assertCount(2, $this->versions('B_T2_4.6.3-F06'));
        $new = $this->versions('B_T2_5.1-F01');
        $this->assertCount(1, $new);
        $wr = $DB->get_record('question_categories', ['name' => '53 WR'], '*', MUST_EXIST);
        $this->assertEquals($this->category->id, $wr->parent);
        $this->assertEquals($wr->id, $new[0]->questioncategoryid);
    }

    public function test_unmatched_question_without_category_goes_to_selected_category(): void {
        $this->import(self::shortanswer('Brand new', 'B_T2_5.1-F01'));
        $new = $this->versions('B_T2_5.1-F01');
        $this->assertCount(1, $new);
        $this->assertEquals($this->category->id, $new[0]->questioncategoryid);
    }

    public function test_unmatched_questions_can_be_skipped(): void {
        $rows = $this->import(
            self::shortanswer('New A', 'B_T2_4.6.3-F06') . self::shortanswer('Brand new', 'X-1'),
            false
        );
        $this->assertSame(['version', 'skip'], array_column($rows, 'action'));
        $this->assertCount(0, $this->versions('X-1'));
        $this->assertCount(2, $this->versions('B_T2_4.6.3-F06'));
    }

    public function test_preview_saves_nothing(): void {
        global $DB;
        $before = $DB->count_records('question');
        $rows = $this->import(
            self::shortanswer('New A', 'B_T2_4.6.3-F06') . self::shortanswer('Brand new', 'X-1'),
            true,
            true
        );
        $this->assertSame(['version', 'new'], array_column($rows, 'action'));
        $this->assertArrayNotHasKey('result', $rows[0]);
        $this->assertSame($before, $DB->count_records('question'));
    }

    public function test_duplicate_idnumber_in_file_rejects_everything(): void {
        global $DB;
        $before = $DB->count_records('question');
        try {
            $this->import(self::shortanswer('New A', 'B_T2_4.6.3-F06') . self::shortanswer('Again', 'B_T2_4.6.3-F06'));
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('bulkidnumberduplicate', $e->errorcode);
        }
        $this->assertSame($before, $DB->count_records('question'));
    }

    public function test_changed_question_type_rejects_everything(): void {
        global $DB;
        $before = $DB->count_records('question');
        try {
            $this->import(self::shortanswer('New A', 'B_T2_4.6.3-F06') . self::shortanswer('Was truefalse', 'A_1.1-F01'));
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('bulkidnumberqtype', $e->errorcode);
        }
        $this->assertSame($before, $DB->count_records('question'));
    }

    public function test_idnumber_in_other_course_is_not_matched(): void {
        $othercourse = $this->getDataGenerator()->create_course();
        $othercategory = $this->generator->create_question_category([
            'contextid' => \context_course::instance($othercourse->id)->id]);
        $this->generator->create_question('shortanswer', null, [
            'category' => $othercategory->id, 'idnumber' => 'ELSEWHERE']);
        $rows = $this->import(self::shortanswer('Brand new', 'ELSEWHERE'));
        $this->assertSame('new', $rows[0]['action']);
        $this->assertCount(2, $this->versions('ELSEWHERE'));
        $this->assertSame([1, 1], array_map('intval', array_column($this->versions('ELSEWHERE'), 'version')));
    }

    public function test_ambiguous_idnumber_is_rejected(): void {
        $this->generator->create_question('shortanswer', null, [
            'category' => $this->category->id, 'idnumber' => 'B_T2_4.6.3-F06']);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('bulkidnumberambiguous', 'qbank_importasversionbulk', 'B_T2_4.6.3-F06'));
        $this->import(self::shortanswer('New A', 'B_T2_4.6.3-F06'));
    }

    public function test_new_version_is_based_on_latest_version(): void {
        $this->import(self::shortanswer('Second', 'B_T2_4.6.3-F06'));
        $this->import(self::shortanswer('Third', 'B_T2_4.6.3-F06'));
        $versions = $this->versions('B_T2_4.6.3-F06');
        $this->assertSame([1, 2, 3], array_map('intval', array_column($versions, 'version')));
        $this->assertSame('Third', $versions[2]->name);
    }

    public function test_identical_question_gets_no_new_version(): void {
        $xml = self::shortanswer('Brand new', 'B_T2_5.1-F01', 'Same text');
        $this->import($xml);
        $rows = $this->import($xml . self::shortanswer('New A', 'B_T2_4.6.3-F06'));
        $this->assertSame(['unchanged', 'version'], array_column($rows, 'action'));
        $this->assertCount(1, $this->versions('B_T2_5.1-F01'));

        $rows = $this->import(self::shortanswer('Brand new', 'B_T2_5.1-F01', 'Other text'));
        $this->assertSame(['version'], array_column($rows, 'action'));
        $this->assertCount(2, $this->versions('B_T2_5.1-F01'));
    }

    public function test_changed_answer_or_grade_is_detected(): void {
        $xml = self::shortanswer('Brand new', 'B_T2_5.1-F01', 'Same text');
        $this->import($xml);
        $rows = $this->import(str_replace('<text>42</text>', '<text>43</text>', $xml), true, true);
        $this->assertSame('version', $rows[0]['action']);
        $rows = $this->import(
            str_replace('<defaultgrade>1</defaultgrade>', '<defaultgrade>2</defaultgrade>', $xml),
            true,
            true
        );
        $this->assertSame('version', $rows[0]['action']);
        $rows = $this->import(str_replace(
            '<defaultgrade>1</defaultgrade>',
            '<defaultgrade>1.0000000</defaultgrade>',
            $xml
        ), true, true);
        $this->assertSame('unchanged', $rows[0]['action']);
    }
}
