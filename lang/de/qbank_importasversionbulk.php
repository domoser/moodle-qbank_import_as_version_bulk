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
 * @package   qbank_importasversionbulk
 * @category  string
 * @copyright 2023 MootDACH DevCamp
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['bulkbadxml'] = 'Die XML-Datei konnte nicht gelesen werden: {$a}';
$string['bulkemptyexport'] = 'In dieser Kategorie und ihren Unterkategorien gibt es keine bearbeitbaren Fragen zum Exportieren.';
$string['bulkexport'] = 'Fragen zum Bearbeiten herunterladen (inkl. Unterkategorien)';
$string['bulkexporterror'] = 'Die Frage \'{$a}\' konnte nicht exportiert werden.';
$string['bulkidentityerror'] = 'Die Quellfrage \'{$a}\' konnte in dieser Kategorie nicht eindeutig zugeordnet werden oder kommt mehrfach vor.';
$string['bulkidnumberactionnew'] = 'Neue Frage angelegt';
$string['bulkidnumberactionnewpreview'] = 'Wird als neue Frage angelegt';
$string['bulkidnumberactionskip'] = 'Übersprungen (keine passende ID-Nummer)';
$string['bulkidnumberactionskippreview'] = 'Wird übersprungen (keine passende ID-Nummer)';
$string['bulkidnumberactionunchanged'] = 'Unverändert, keine neue Version';
$string['bulkidnumberactionunchangedpreview'] = 'Unverändert, keine neue Version';
$string['bulkidnumberactionversion'] = 'Neue Version angelegt';
$string['bulkidnumberactionversionpreview'] = 'Bekommt eine neue Version';
$string['bulkidnumberambiguous'] = 'Die ID-Nummer \'{$a}\' kommt in dieser Fragensammlung bei mehr als einer Frage vor. Bitte zuerst eindeutig machen.';
$string['bulkidnumbercolumn'] = 'ID-Nummer';
$string['bulkidnumbercreatenew'] = 'Fragen ohne Treffer als neue Fragen anlegen';
$string['bulkidnumbercreatenew_help'] = 'Fragen aus der Datei, deren ID-Nummer es in dieser Fragensammlung noch nicht gibt oder die keine ID-Nummer haben, werden wie bei einem normalen Import neu angelegt, in den Kategorien aus der Datei. Ohne Häkchen werden sie übersprungen.';
$string['bulkidnumberduplicate'] = 'Die ID-Nummer \'{$a}\' kommt in der Datei mehrfach vor. Es wurde nichts importiert.';
$string['bulkidnumberheader'] = 'Beliebige Moodle-XML-Datei importieren, Zuordnung über die ID-Nummer';
$string['bulkidnumberinfo'] = 'Jede Frage aus der Datei, deren ID-Nummer es in dieser Fragensammlung (alle Kategorien dieses Kurses bzw. Kontexts) schon gibt, bekommt eine neue Version und bleibt in ihrer bisherigen Kategorie. Ist sie mit der letzten Version identisch, wird keine neue Version angelegt. Mit „Vorschau“ siehst du vorher, was passiert. Die ganze Datei wird geprüft, bevor etwas gespeichert wird.';
$string['bulkidnumberparseerror'] = 'Die Frage \'{$a}\' in der Datei ist ungültig oder wird nicht unterstützt. Es wurde nichts importiert.';
$string['bulkidnumberpreview'] = 'Vorschau';
$string['bulkidnumberqtype'] = 'Die Frage mit der ID-Nummer \'{$a->idnumber}\' hat in der Datei den Fragetyp {$a->file}, in der Fragensammlung aber {$a->bank}. Es wurde nichts importiert.';
$string['bulkidnumbersummary'] = 'Neue Versionen: {$a->version}. Unverändert: {$a->unchanged}. Neue Fragen: {$a->new}. Übersprungen: {$a->skip}. Fehlgeschlagen: {$a->failed}.';
$string['bulkidnumbersummarypreview'] = 'Vorschau, es wurde nichts gespeichert. Neue Versionen: {$a->version}. Unverändert: {$a->unchanged}. Neue Fragen: {$a->new}. Übersprungen: {$a->skip}.';
$string['bulkinstructions'] = 'Kategorie: {$a}. Lade die XML-Datei herunter, bearbeite die Fragen, ohne die Quellkennungen zu ändern, und lade sie hier wieder hoch. Enthalten sind die bearbeitbaren Fragen dieser Kategorie und ihrer Unterkategorien. Jede Frage bleibt in ihrer Kategorie. Unveränderte Fragen bekommen keine neue Version. Die Datei wird vor dem Import vollständig geprüft.';
$string['bulkmissingidentity'] = 'Bei einer Frage fehlt die Quellkennung. Verwende eine mit diesem Plugin exportierte XML-Datei und lass die Quellkennungen unverändert.';
$string['bulkopen'] = 'Mehrere Fragen als neue Versionen importieren';
$string['bulkparseerror'] = 'Die Frage mit der Quell-ID {$a} ist ungültig, wird nicht unterstützt oder hat einen anderen Fragetyp.';
$string['bulkresultcategory'] = 'Kategorie';
$string['bulkresultdetails'] = 'Details';
$string['bulkresultdraft'] = 'Neue Version als Entwurf angelegt';
$string['bulkresultfailed'] = 'Fehlgeschlagen';
$string['bulkresultquestion'] = 'Frage';
$string['bulkresultstatus'] = 'Ergebnis';
$string['bulkresultsuccess'] = 'Neue Version angelegt';
$string['bulkresultsummary'] = 'Neue Versionen angelegt: {$a->successes}. Unverändert, keine neue Version: {$a->unchanged}. Gesamt: {$a->total}.';
$string['bulkstale'] = 'Von der Frage mit der Quell-ID {$a} gibt es inzwischen eine neuere Version. Bitte exportiere sie erneut, bevor du importierst.';
$string['bulktitle'] = 'Mehrere Fragen als neue Versionen importieren';
$string['event:question_version_imported'] = 'Fragenversion importiert';
$string['forceimport'] = 'Mit Warnungen als Entwurf importieren';
$string['forceimport_help'] = 'Standardmäßig stoppen Warnungen des Fragetyps beim Speichern diesen Import. Mit dieser Option wird eine Version mit Warnungen als Entwurf behalten, damit du sie prüfen oder reparieren kannst; bestehende Versionen bleiben unverändert. Importe ohne Warnungen werden weiterhin als „Bereit“ gespeichert. Fehler beim Speichern lassen sich nicht übergehen.';
$string['importandmergetags'] = 'Importieren und Tags zusammenführen';
$string['importasversionbulk'] = 'Neue Version importieren';
$string['importasversionbulk_help'] = 'Importiert eine Frage aus einer Datei, legt dabei aber eine neue Version einer bestehenden Frage an';
$string['importedwithwarningsasdraft'] = 'Die neue Version wurde als Entwurf importiert, damit du sie prüfen oder reparieren kannst.';
$string['importerror'] = 'Fehler beim Importieren der Datei';
$string['importnewversionofx'] = 'Neue Version der Frage {$a} importieren';
$string['pluginname'] = 'Fragen als neue Versionen importieren (Bulk, ID-Nummer)';
$string['privacy:metadata'] = 'Das Plugin speichert keine personenbezogenen Daten.';
$string['questionimportedasversion'] = 'Neue Version der Frage \'{$a}\' erfolgreich importiert.';
$string['questionimportedwithwarnings'] = 'Neue Version der Frage \'{$a->name}\' erfolgreich importiert. Dabei gab es allerdings einen Hinweis: {$a->notice}';
$string['questionimportfailed'] = 'Import der Frage \'{$a->name}\' fehlgeschlagen. {$a->error}';
$string['toomanyquestionsinfile'] = 'Die Datei enthält nicht genau eine Frage!';
$string['unknownerror'] = 'Beim Speichern der Frage ist ein Fehler aufgetreten.';
