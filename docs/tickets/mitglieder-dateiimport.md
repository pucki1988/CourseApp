# Mitglieder per Datei importieren

## Status

Abgeschlossen. Zugeordnet zu [Sprint: Mitglieder-Dateiimport](../sprints/mitglieder-dateiimport.md).

## Ziel und Akzeptanzkriterien

- Berechtigte laden eine Vorlage herunter und importieren CSV- oder XLSX-Dateien.
- Die Vorschau validiert die gesamte Datei ohne Änderungen und zeigt neue,
  geänderte, unveränderte und fehlerhafte Datensätze nachvollziehbar an.
- Bei Fehlern ist keine Bestätigung möglich; bei verändertem Datenbestand
  muss die Vorschau erneut erstellt werden.
- Externe ID, Felder, Gruppen, Sparten und Historie verhalten sich gemäß
  [Feature-Spezifikation](../features/mitglieder-dateiimport.md).
- Die Bestätigung übernimmt alle Änderungen atomar; fehlende Mitglieder
  bleiben erhalten. Der bestehende Import bleibt unverändert.
- Berechtigungen, Fehlerfälle, beide Dateiformate und der bestehende Import
  sind durch gezielte Feature-Tests abgedeckt.

## Abhängigkeiten und Risiken

- Bestehende Mitgliederverwaltung, Datenbank-Constraints, Gruppen und Sparten.
- Das bereits installierte OpenSpout unterstützt CSV und XLSX.
- Der bestehende externe Import kann Datei-Mitglieder später löschen.

## Definition of Done

- [x] Implementierungsplan freigegeben
- [x] Implementierung und relevante Tests
- [x] Review und Dokumentationsprüfung
- [x] Sprint aktualisiert und Ticket-Commit erstellt

## Implementierungsstand

Dateiimport, Vorlage, Vorschau und Bestätigung sind umgesetzt. Die MySQL-
Kollation wird für Abgleich und Duplikatprüfung berücksichtigt; eine
abweichende Kollation führt zu einem Fehler. Der bestehende externe Import
bleibt unverändert.

31 gezielte Tests mit 189 Assertions sowie Pint waren erfolgreich. Der
MySQL-Test verwendete ausschließlich synthetische Daten in temporären
Tabellen auf einer eigenen Verbindung. Eine separate visuelle Prüfung der
Oberfläche wurde nicht durchgeführt.
