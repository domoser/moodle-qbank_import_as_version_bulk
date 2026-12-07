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
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * Integration test for importing a STACK question as a new version.
 *
 * @package qbank_importasversionbulk
 * @copyright 2026
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qbank_importasversionbulk\importer
 */
final class stack_version_test extends \advanced_testcase {
    public function test_stack_question_import_as_new_version(): void {
        global $CFG, $DB;

        if (!\core_component::get_plugin_directory('qtype', 'stack') || !get_config('qtype_stack', 'version')) {
            $this->markTestSkipped('qtype_stack is not installed.');
        }

        $this->resetAfterTest();
        $this->setAdminUser();
        require_once($CFG->dirroot . '/question/type/stack/tests/fixtures/test_maxima_configuration.php');
        \stack_utils::clear_config_cache();
        $this->assertTrue(
            \qtype_stack_test_config::is_test_config_available(),
            'Configure the STACK Maxima connection for PHPUnit before running this test.'
        );
        \qtype_stack_test_config::setup_test_maxima_connection();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $context = \context::instance_by_id($category->contextid);

        // Create the original using Moodle's regular XML importer, not the code under test.
        $originalformat = new \qformat_xml();
        $originalformat->displayprogress = false;
        $originalformat->setCategory($category);
        $originalformat->setContexts([$context]);
        $originalformat->setFilename(__DIR__ . '/fixtures/stack-original.xml');
        $originalparsed = $originalformat->readquestions(file(__DIR__ . '/fixtures/stack-original.xml'));
        $this->assertCount(1, $originalparsed);
        $this->assertEmpty($originalparsed[0]->validationerrors ?? null, $originalparsed[0]->validationerrors ?? '');
        $this->assertTrue($originalformat->importprocess());
        $this->assertSame(0, $originalformat->importerrors);
        $this->assertCount(1, $originalformat->questionids);
        $original = \question_bank::load_question($originalformat->questionids[0]);
        $entry = $DB->get_record('question_bank_entries', ['id' => $original->questionbankentryid], '*', MUST_EXIST);
        $this->assertEquals('stack-version-test', $entry->idnumber);
        $this->assertEquals($category->id, $entry->questioncategoryid);

        $before = $this->snapshot($original->id);
        $this->assertEquals('a:rand(5)+1; ta:a+1;', $before['qtype_stack_options'][0]->questionvariables);
        $this->assertEquals('ta', $before['qtype_stack_inputs'][0]->tans);
        $this->assertEquals('prt1', $before['qtype_stack_prts'][0]->name);
        $this->assertCount(1, $before['qtype_stack_prt_nodes']);
        $this->assertEquals([11, 22], array_column($before['qtype_stack_deployed_seeds'], 'seed'));
        $originalversion = $DB->get_record('question_versions', ['questionid' => $original->id], '*', MUST_EXIST);

        $format = new \qformat_xml();
        $format->displayprogress = false;
        $format->setContexts([$context]);
        $lines = file(__DIR__ . '/fixtures/stack-edited.xml');
        $this->assertNotEmpty($lines);
        $parsed = $format->readquestions($lines);
        $this->assertCount(1, $parsed);
        $this->assertEmpty($parsed[0]->validationerrors ?? null, $parsed[0]->validationerrors ?? '');
        $this->assertSame(0, $format->importerrors);
        $result = importer::import_parsed_question($format, $original, $parsed[0]);
        $this->assertNotFalse($result);
        $this->assertEmpty($result->error ?? null);
        $this->assertEmpty($result->notice ?? null);
        $this->assertCount(1, $format->questionids);

        $versions = $DB->get_records('question_versions', ['questionbankentryid' => $entry->id], 'version ASC');
        $this->assertCount(2, $versions);
        $newversion = $DB->get_record('question_versions', [
            'questionbankentryid' => $entry->id,
            'version' => 2,
        ], '*', MUST_EXIST);
        $this->assertEquals('ready', $newversion->status);
        $this->assertEquals($format->questionids[0], $newversion->questionid);
        $this->assertNotEquals($original->id, $newversion->questionid);
        $new = \question_bank::load_question($newversion->questionid);
        $this->assertEquals($category->id, $new->category);
        $this->assertEquals($entry, $DB->get_record('question_bank_entries', ['id' => $entry->id], '*', MUST_EXIST));
        $this->assertStringContainsString('Double {@b@}', $new->questiontext);
        $this->assertStringContainsString('Edited solution: 2 * {@b@}', $new->generalfeedback);

        $after = $this->snapshot($new->id);
        $this->assertEquals('b:rand(7)+2; answer:2*b;', $after['qtype_stack_options'][0]->questionvariables);
        $this->assertEquals('[[feedback:check]]', $after['qtype_stack_options'][0]->specificfeedback);
        $this->assertCount(1, $after['qtype_stack_inputs']);
        $this->assertEquals('ans1', $after['qtype_stack_inputs'][0]->name);
        $this->assertEquals('algebraic', $after['qtype_stack_inputs'][0]->type);
        $this->assertEquals('answer', $after['qtype_stack_inputs'][0]->tans);
        $this->assertEquals(18, $after['qtype_stack_inputs'][0]->boxsize);
        $this->assertCount(1, $after['qtype_stack_prts']);
        $this->assertEquals('check', $after['qtype_stack_prts'][0]->name);
        $this->assertEquals('expected:answer;', $after['qtype_stack_prts'][0]->feedbackvariables);
        $this->assertCount(2, $after['qtype_stack_prt_nodes']);
        $this->assertEquals('0', $after['qtype_stack_prt_nodes'][0]->nodename);
        $this->assertEquals('1', $after['qtype_stack_prt_nodes'][0]->falsenextnode);
        $this->assertEquals('expected', $after['qtype_stack_prt_nodes'][0]->tans);
        $this->assertEquals('Edited correct feedback.', $after['qtype_stack_prt_nodes'][0]->truefeedback);
        $this->assertEquals('1', $after['qtype_stack_prt_nodes'][1]->nodename);
        $this->assertEquals('b', $after['qtype_stack_prt_nodes'][1]->tans);
        $this->assertEquals('Remember to double.', $after['qtype_stack_prt_nodes'][1]->truefeedback);
        $this->assertEquals('Edited incorrect feedback.', $after['qtype_stack_prt_nodes'][1]->falsefeedback);
        $this->assertEquals([33, 44], array_column($after['qtype_stack_deployed_seeds'], 'seed'));

        $this->assertEquals($before, $this->snapshot($original->id));
        $this->assertEquals(
            $originalversion,
            $DB->get_record('question_versions', ['questionid' => $original->id], '*', MUST_EXIST)
        );
    }

    /**
     * Capture the complete question and STACK records to detect changes to the old version.
     *
     * @param int $questionid Question ID.
     * @return array Records grouped by table.
     */
    private function snapshot(int $questionid): array {
        global $DB;
        $records = ['question' => [$DB->get_record('question', ['id' => $questionid], '*', MUST_EXIST)]];
        foreach (
            ['qtype_stack_options', 'qtype_stack_inputs', 'qtype_stack_prts', 'qtype_stack_prt_nodes',
                'qtype_stack_deployed_seeds'] as $table
        ) {
            $records[$table] = array_values($DB->get_records($table, ['questionid' => $questionid], 'id ASC'));
        }
        return $records;
    }
}
