# Mitglieder-Dateiimport

Die Mitgliederverwaltung bietet zusätzlich zum bestehenden Import aus der
Vereinssoftware einen Dateiimport für CSV und XLSX mit Vorlagendownload.
Der Upload wird vor der Bestätigung vollständig geprüft; die Vorschau zeigt
neue, geänderte und unveränderte Mitglieder sowie zeilenbezogene Fehler.
Bei Fehlern ist keine Bestätigung möglich.

Der Abgleich erfolgt über die externe ID. Unter MySQL gelten dabei die
Vergleichsregeln der dokumentierten Kollation `utf8mb4_unicode_ci`, auch
für die Duplikatprüfung innerhalb der Datei. Die Schreibweise der externen
ID eines bestehenden Mitglieds bleibt erhalten. Die Vorlage enthält Vorname,
Nachname, Geburtsdatum, Eintrittsdatum, externe ID, Straße, PLZ, Ort,
Geschlecht, Gruppen und Sparten. Leere optionale Werte erhalten vorhandene
Werte. Namen mehrerer bestehender Gruppen oder Sparten werden mit `|`
getrennt; ein nichtleeres Feld ersetzt die entsprechenden Zuordnungen.
Unbekannte Namen und doppelte externe IDs sind Fehler.

Neue Mitglieder erhalten bei vorhandenem Eintrittsdatum einen
`joined`-Historieneintrag. Der Dateiimport verändert weder Austrittsstatus
noch Mitgliedschaftszuordnungen und löscht keine fehlenden Mitglieder.
Bei Änderungen des Datenbestands zwischen Vorschau und Bestätigung ist eine
erneute Vorschau erforderlich. Änderungen werden transaktional übernommen.

CSV-Dateien verwenden UTF-8 und Semikolon als Trennzeichen. XLSX-Dateien
dürfen nur ein Tabellenblatt enthalten. Datumswerte verwenden `TT.MM.JJJJ`
oder `JJJJ-MM-TT`. Eine Datei darf höchstens 5.000 nichtleere Datenzeilen
enthalten. Externe IDs und Postleitzahlen müssen in Excel als Text formatiert
sein, damit führende Nullen erhalten bleiben. Der Zugriff erfordert neben
den Berechtigungen der Mitgliederverwaltung `members.create` und
`members.update`.

Der Dateiimport ist nur bei privatem lokalem Livewire-Uploadspeicher unter
`storage/app/private` verfügbar. Nach Bestätigung oder Abbruch wird die
temporäre Datei gelöscht; bei einem unvollständigen Abbruch übernimmt die
Livewire-Bereinigung die spätere Entfernung.
Weicht die MySQL-Kollation der externen ID vom dokumentierten Schema ab,
wird der Import mit einer Fehlermeldung abgebrochen.

Bereits zugeordnete verstorbene Mitglieder dürfen ihre Gruppen und Sparten
behalten; neue Zuordnungen zu verstorbenen Mitgliedern sind nicht zulässig.

Der bestehende Import aus der Vereinssoftware bleibt unverändert. Er kann
aktive Datei-Mitglieder löschen, deren externe ID dort nicht vorkommt.
