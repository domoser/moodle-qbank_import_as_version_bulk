# Import question as new version #

This plugin allows you to import a question from a Moodle XML file as a new version of an existing question.

Once this plugin is installed, in the question bank, in the action menu for each question, there is a new option
'Import new version'. If you choose that, you see a form where you can upload a Moodle XML file containing a
single question. If possible (e.g. if the question type matches) then that question is imported as the latest
version of this question. (This is different from the standard way of importing questions, which always
creates new questions.)

## Bulk editing

In the question bank, choose **Import a new version** for a question in the category, then select
**Export or import multiple question versions in this category**. Download the XML, edit it locally,
and upload it on the same page. The export contains editable, visible latest versions from the
selected category and all its subcategories. Questions can be removed from the file to exclude them.
Each imported question stays in its original category.

Keep the `qbank_importasversion_source` element and its contents unchanged for each question. It
identifies the original version even if the question name is changed. The file must be imported
into the same Moodle installation and category tree. Standard Moodle XML exports do not contain this
identifier and cannot be used for bulk import. Missing, duplicate, mismatched or stale identifiers,
changed question types, and invalid questions stop the upload before any versions are saved. Export
again if another version was created after the download.

Each question requires edit permission. Valid questions are saved individually as new versions of
their existing question bank entries. The import summary lists the category and name of every
question, whether its new version was created, saved as a Draft, or failed, and reports the total
number of successful updates. A save failure is reported for that question and does not undo other
successfully imported questions. The existing options for merging tags and retaining warnings as
drafts apply to each imported question.


## Bulk import by ID number

On the same page, **Import any Moodle XML file, matching questions by ID number** accepts any Moodle XML file,
for example one written by a question generator or exported from another Moodle site. For each question in the
file, the plugin looks for a question with the same ID number in the question bank of the category where the
page was opened (all categories of that course or context):

- Exactly one match: the question gets a new version and stays in its current category. The question type
  must be the same.
- No match, or no ID number: the question is created as a new question, as in a normal import, using the
  categories given in the file below the current category. Uncheck **Create questions without a match as new
  questions** to skip these instead.
- An ID number that occurs twice in the file, or more than once in the question bank, an invalid question or a
  changed question type stops the upload before anything is saved.

**Preview** shows for every question what will happen, without saving anything.

In both ways, a question that is identical to its latest version gets no new version. The latest version is
exported and parsed again and compared field by field with the question from the file (attached files by name
and content), so uploading the same file twice changes nothing.

## Installing from the Moodle Marketplace

Install from the Moodle Marketplace: https://marketplace.moodle.com/plugins/qbank_importasversion


### Install using git

Or you can install using git. For Moodle versions up to 5.0, type these commands in the root folder of your Moodle install:

    git clone https://github.com/maths/moodle-qbank_importasversion.git question/bank/importasversion
    echo /question/bank/importasversion/ >> .git/info/exclude

Moodle 5.1 introduced a new folder structure. From the root folder, type these commands:

    git clone https://github.com/maths/moodle-qbank_importasversion.git public/question/bank/importasversion
    echo /public/question/bank/importasversion/ >> .git/info/exclude

Then run the moodle update process

Site administration > Notifications


## Credits ##

This plugin was created at the 2023 MootDACH DevCamp by Tim Hunt, Michael Kallweit, Andreas Steiger.


## License ##

2023 MootDACH DevCamp contributors

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
