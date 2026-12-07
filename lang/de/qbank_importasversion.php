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

$string['bulkidnumberactionnew'] = 'Neue Frage angelegt';
$string['bulkidnumberactionnewpreview'] = 'Wird als neue Frage angelegt';
$string['bulkidnumberactionskip'] = 'Übersprungen (keine passende ID-Nummer)';
$string['bulkidnumberactionskippreview'] = 'Wird übersprungen (keine passende ID-Nummer)';
$string['bulkidnumberactionversion'] = 'Neue Version angelegt';
$string['bulkidnumberactionversionpreview'] = 'Bekommt eine neue Version';
$string['bulkidnumberambiguous'] = 'Die ID-Nummer \'{$a}\' kommt in dieser Fragensammlung bei mehr als einer Frage vor. Bitte zuerst eindeutig machen.';
$string['bulkidnumbercolumn'] = 'ID-Nummer';
$string['bulkidnumbercreatenew'] = 'Fragen ohne Treffer als neue Fragen anlegen';
$string['bulkidnumbercreatenew_help'] = 'Fragen aus der Datei, deren ID-Nummer es in dieser Fragensammlung noch nicht gibt oder die keine ID-Nummer haben, werden wie bei einem normalen Import neu angelegt, in den Kategorien aus der Datei. Ohne Häkchen werden sie übersprungen.';
$string['bulkidnumberduplicate'] = 'Die ID-Nummer \'{$a}\' kommt in der Datei mehrfach vor. Es wurde nichts importiert.';
$string['bulkidnumberheader'] = 'Beliebige Moodle-XML-Datei importieren, Zuordnung über die ID-Nummer';
$string['bulkidnumberinfo'] = 'Jede Frage aus der Datei, deren ID-Nummer es in dieser Fragensammlung (alle Kategorien dieses Kurses bzw. Kontexts) schon gibt, bekommt eine neue Version und bleibt in ihrer bisherigen Kategorie. Mit „Vorschau“ siehst du vorher, was passiert. Die ganze Datei wird geprüft, bevor etwas gespeichert wird.';
$string['bulkidnumberparseerror'] = 'Die Frage \'{$a}\' in der Datei ist ungültig oder wird nicht unterstützt. Es wurde nichts importiert.';
$string['bulkidnumberpreview'] = 'Vorschau';
$string['bulkidnumberqtype'] = 'Die Frage mit der ID-Nummer \'{$a->idnumber}\' hat in der Datei den Fragetyp {$a->file}, in der Fragensammlung aber {$a->bank}. Es wurde nichts importiert.';
$string['bulkidnumbersummary'] = 'Neue Versionen: {$a->version}. Neue Fragen: {$a->new}. Übersprungen: {$a->skip}. Fehlgeschlagen: {$a->failed}.';
$string['bulkidnumbersummarypreview'] = 'Vorschau, es wurde nichts gespeichert. Neue Versionen: {$a->version}. Neue Fragen: {$a->new}. Übersprungen: {$a->skip}.';
$string['bulkopen'] = 'Mehrere Fragen als neue Versionen importieren';
$string['bulkresultcategory'] = 'Kategorie';
$string['bulkresultdetails'] = 'Details';
$string['bulkresultdraft'] = 'Neue Version als Entwurf angelegt';
$string['bulkresultfailed'] = 'Fehlgeschlagen';
$string['bulkresultquestion'] = 'Frage';
$string['bulkresultstatus'] = 'Ergebnis';
$string['bulkresultsuccess'] = 'Neue Version angelegt';
$string['bulktitle'] = 'Mehrere Fragen als neue Versionen importieren';
