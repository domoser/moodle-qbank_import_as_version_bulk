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

namespace qbank_importasversionbulk\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to import any Moodle XML file, matching questions by ID number.
 *
 * @package    qbank_importasversionbulk
 * @copyright  2026 Moodle contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bulk_idnumber_form extends import_form {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'idnumberheader', get_string('bulkidnumberheader', 'qbank_importasversionbulk'));
        $mform->addElement('static', 'idnumberinfo', '', get_string('bulkidnumberinfo', 'qbank_importasversionbulk'));

        $mform->addElement('filepicker', 'idnumberfile', get_string('import'), null, ['accepted_types' => '.xml']);
        $mform->addRule('idnumberfile', null, 'required', null, 'client');

        $mform->addElement('advcheckbox', 'createnew', get_string('bulkidnumbercreatenew', 'qbank_importasversionbulk'));
        $mform->addHelpButton('createnew', 'bulkidnumbercreatenew', 'qbank_importasversionbulk');
        $mform->setDefault('createnew', 1);
        $mform->setType('createnew', PARAM_BOOL);

        $mform->addElement('advcheckbox', 'force', get_string('forceimport', 'qbank_importasversionbulk'));
        $mform->addHelpButton('force', 'forceimport', 'qbank_importasversionbulk');
        $mform->setDefault('force', 0);
        $mform->setType('force', PARAM_BOOL);

        foreach (['id', 'courseid', 'cmid'] as $name) {
            $mform->addElement('hidden', $name);
            $mform->setType($name, PARAM_INT);
        }
        $mform->addElement('hidden', 'returnurl');
        $mform->setType('returnurl', PARAM_LOCALURL);

        $buttonarray = [];
        $buttonarray[] = $mform->createElement(
            'submit',
            'previewbutton',
            get_string('bulkidnumberpreview', 'qbank_importasversionbulk')
        );
        $buttonarray[] = $mform->createElement('submit', 'importbutton', get_string('import'));
        if (\core_tag_tag::is_enabled('core_question', 'question')) {
            $buttonarray[] = $mform->createElement(
                'submit',
                'mergetagsbutton',
                get_string('importandmergetags', 'qbank_importasversionbulk')
            );
        }
        $buttonarray[] = $mform->createElement('cancel');
        $mform->addGroup($buttonarray, 'idnumberbuttonar', '', [' '], false);
        $mform->closeHeaderBefore('idnumberbuttonar');
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = [];
        $draftfiles = $this->get_draft_files('idnumberfile');
        if (!is_array($draftfiles) || count($draftfiles) < 1) {
            $errors['idnumberfile'] = get_string('required');
            return $errors;
        }
        $file = reset($draftfiles);
        $qformat = new \qformat_xml();
        if (!$qformat->can_import_file($file)) {
            $errors['idnumberfile'] = get_string('importwrongfiletype', 'question', (object) [
                'actualtype' => $file->get_mimetype(), 'expectedtype' => $qformat->mime_type()]);
        } else if ($fileerrors = $qformat->validate_file($file)) {
            $errors['idnumberfile'] = $fileerrors;
        }
        return $errors;
    }
}
