# Anleitung: Fragen als neue Versionen importieren (Bulk, ID-Nummer)

Mit diesem Plugin (`qbank_importasversionbulk`) lädst du überarbeitete Fragen wieder in Moodle hoch, **ohne
Duplikate zu erzeugen**. Bestehende Fragen bekommen eine neue Version und bleiben in ihrer Kategorie. Tests, die
diese Fragen verwenden, musst du nicht neu bestücken, denn ein Test nimmt standardmäßig immer die neueste
Version. Fragen, die sich nicht verändert haben, bekommen **keine** neue Version.

Das Plugin ist eine erweiterte Fassung von
[qbank_importasversion](https://github.com/maths/moodle-qbank_importasversion) (GPL v3). Weil es einen eigenen
technischen Namen hat, lässt es sich auch neben dem Original installieren.

## Voraussetzungen

- Moodle 4.1 bis 5.3. Getestet sind alle Versionen dazwischen, ausführlich Moodle 4.5.
- Funktioniert mit allen Standard-Fragetypen und mit STACK.
- Du brauchst das Recht, Fragen zu bearbeiten. Für neu angelegte Fragen brauchst du zusätzlich das Recht, Fragen
  hinzuzufügen.

## Installation (für Administrator:innen)

1. *Website-Administration → Plugins → Plugin installieren*
2. Die ZIP-Datei hochladen (`qbank_importasversionbulk_<version>.zip`, sie enthält den Ordner `importasversionbulk`).
3. Die Prüfung bestätigen und das Update unter *Website-Administration → Mitteilungen* abschließen.
4. Fertig. Das Plugin braucht keine Einstellungen.

Ohne ZIP geht es auch per Git, vom Moodle-Hauptordner aus:

    git clone https://github.com/domoser/moodle-qbank_import_as_version_bulk.git question/bank/importasversionbulk

Ab Moodle 5.1 heißt der Zielordner `public/question/bank/importasversionbulk`.

Bitte zuerst in einer Testumgebung ausprobieren.

## Wo finde ich es?

1. Öffne die *Fragensammlung* des Kurses.
2. Klicke bei einer beliebigen Frage im Aktionsmenü (*Bearbeiten*) auf **Neue Version importieren**.
3. Hier kannst du eine einzelne Frage als neue Version **dieser** Frage hochladen, wie im Original-Plugin.
   Für viele Fragen auf einmal klickst du oben auf **Mehrere Fragen als neue Versionen importieren**.

Auf dieser Seite gibt es zwei Wege.

## Weg A: beliebige Moodle-XML-Datei, Zuordnung über die ID-Nummer (empfohlen)

Dieser Weg passt für Dateien aus einem Fragengenerator und für Fragen, die du mit einer KI überarbeitet oder
übersetzt hast. Es reicht, dass jede Frage in der Datei ihre **ID-Nummer** hat (`<idnumber>…</idnumber>`,
z. B. `B_T2_4.6.3-F06`).

1. Wähle im Abschnitt **Beliebige Moodle-XML-Datei importieren, Zuordnung über die ID-Nummer** die Datei aus.
2. Entscheide, ob **Fragen ohne Treffer als neue Fragen anlegen** angehakt bleiben soll (Standard). Ist es
   angehakt, werden Fragen mit unbekannter oder fehlender ID-Nummer wie beim normalen Import neu angelegt, in den
   Kategorien aus der Datei. Ohne Häkchen werden sie übersprungen.
3. Klicke auf **Vorschau**. Die Tabelle zeigt für jede Frage, was passieren wird. Gespeichert wird dabei noch
   nichts.
   - *Bekommt eine neue Version*: Die ID-Nummer gibt es schon, und die Frage hat sich geändert.
   - *Unverändert, keine neue Version*: Die Frage ist mit ihrer letzten Version identisch.
   - *Wird als neue Frage angelegt* bzw. *Wird übersprungen*: Die ID-Nummer gibt es noch nicht.
4. Passt alles, klicke auf **Importieren**. Die Ergebnistabelle zeigt, was angelegt wurde.

Gesucht wird in der ganzen Fragensammlung des Kurses, also in allen Kategorien. Wo du die Seite geöffnet hast,
spielt dafür keine Rolle.

## Weg B: Kategorie exportieren, bearbeiten, wieder hochladen

Dieser Weg funktioniert auch für ältere Fragen **ohne ID-Nummer**.

1. Klicke auf **Fragen zum Bearbeiten herunterladen (inkl. Unterkategorien)**. Du bekommst eine XML-Datei mit
   allen Fragen der Kategorie, in der du die Seite geöffnet hast, und aller ihrer Unterkategorien.
2. Bearbeite die Datei, selbst oder mit einer KI. Fragen, die du nicht ändern willst, kannst du einfach in der
   Datei lassen oder herauslöschen.
   **Wichtig:** Das Element `<qbank_importasversionbulk_source …>` jeder Frage darf nicht verändert werden.
   Darüber findet das Plugin die Originalfrage wieder, auch wenn du den Namen änderst.
3. Lade die Datei im oberen Formular derselben Seite hoch und klicke auf **Importieren**.

Gibt es von einer Frage seit dem Download eine neuere Version, bricht der Import ab. Exportiere dann neu.

## Gut zu wissen

- **Die ganze Datei wird vorher geprüft.** Kommt eine ID-Nummer doppelt vor, ist sie in der Fragensammlung nicht
  eindeutig, ist eine Frage fehlerhaft oder hat sich der Fragetyp geändert, wird **gar nichts** gespeichert. Die
  Meldung nennt die betroffene Frage.
- **Unverändert heißt wirklich unverändert.** Das Plugin vergleicht jede Frage Feld für Feld mit ihrer letzten
  Version, Bilder und Dateien nach Inhalt. Schon ein geändertes Zeichen ergibt eine neue Version. Dieselbe Datei
  zweimal hochzuladen ändert dagegen nichts.
- **Tests:** Ein Test, der eine Frage mit *Immer neueste Version* verwendet (Standard), nimmt die neue Version
  automatisch. Ist im Test eine bestimmte Version fest eingestellt, bleibt er bei dieser. Begonnene Versuche
  behalten ihre Version.
- **Alte Versionen** bleiben erhalten und sind im Versionsverlauf der Frage sichtbar. Versionen, die in keinem
  Versuch vorkommen, kannst du dort löschen.
- **Warnungen beim Speichern** (manche Fragetypen, z. B. STACK, melden Probleme): Standardmäßig bricht der Import
  dann für diese Frage ab. Mit **Mit Warnungen als Entwurf importieren** wird die neue Version als Entwurf
  gespeichert, und du kannst sie in Ruhe prüfen.
- **Tags** werden nur übernommen, wenn Tags auf der Plattform aktiviert sind. **Importieren und Tags
  zusammenführen** behält zusätzlich die Tags der bisherigen Version.
- **STACK:** Beim Import prüft STACK jede Frage mit dem CAS. Große Dateien brauchen deshalb etwas Zeit.
- **Testimporte:** Hast du einzelne Fragen schon einmal zum Testen importiert, tragen sie dieselben ID-Nummern wie
  die Fragen in der Gesamtdatei. Beim großen Import bekommen dann diese Testfragen die neue Version, statt dass die
  Fragen in der richtigen Kategorie neu angelegt werden. Lösche oder verschiebe Testfragen deshalb vorher.

## Hilfe und Quellcode

- Quellcode, Änderungsprotokoll (`CHANGES.md`) und englische Beschreibung (`README.md`):
  https://github.com/domoser/moodle-qbank_import_as_version_bulk
- Lizenz: GNU GPL v3 oder später (`LICENSE.md`)
