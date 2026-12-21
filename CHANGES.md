# Change log for the Import question as new version question bank plugin

## qbank_importasversionbulk 1.0.1

* Change detection fixed for essay word limits and drag and drop onto image questions, which always counted as
  changed. New test covering all standard question types and STACK: every single changed value is detected.
* Works with Moodle 5.1 and later (xmlize is loaded explicitly).
* Requires Moodle 4.1 or later: in Moodle 4.0, Cloze questions are not found by their ID number.
* Complete German translation and a German guide (ANLEITUNG.md) for installation and use.

## qbank_importasversionbulk 1.0.0 (fork of qbank_importasversion 1.6.0)

* New component name qbank_importasversionbulk, so the fork can be installed next to the original plugin.
* Export a category's editable questions with source identities for offline editing.
* Import the edited XML as new versions, checking identities, permissions and stale versions.
* Questions identical to their latest version get no new version, in both import ways.
* Import any Moodle XML file, matching questions by ID number: matches get a new version, other questions are
  created as new questions (or skipped), with a preview and a German translation.

## Changes in version 1.6

* Added proper context handling during question import.
* Reject question-type save notices by default in the upload form, with an explicit override.
* The form override explicitly imports versions with warnings as Draft; imports without warnings remain Ready.
* Preserve permissive imports and Ready status for existing API callers by default.
* Roll back failed saves, including false return values, before committing or emitting an import event.
* Various code quality improvements dealing with edge cases.
* Added question stamps for proper seeding of variants.
* Added verified compatibility with Moodle 5.3.

## Changes in version 1.5.1

* Fixed typo in `version.php`.

## Changes in version 1.5

* Add verified compatibility with Moodle 5.2.
* Made plugin available via Composer.

## Changes in version 1.4

* Changed to default page style instead of popup style.
* Added pass through of error messages and notices during import.
* Add verified compatibility with Moodle 5.1.

## Changes in version 1.3

* Add verified compatibility with Moodle 5.0.

## Changes in version 1.2

* Add verified compatibility with Moodle 4.4 and 4.5.

## Changes in version 1.1

* Provide compatibility with Moodle 4.3.
* Fix a bug with importing Cloze questions.

## Changes in version 1.0

* We are declaring this stable. (Has been used at the Open University for several months.)
* The Question text is no longer output during the import process.
* Provide compatibility with Moodle 4.3.

## First Beta release 0.9

* Initial implementation of the functionality. It works!
* The first thing to improve is to add nicer validation.
