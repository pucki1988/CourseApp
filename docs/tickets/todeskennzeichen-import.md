# Todeskennzeichen beim Mitgliederimport berücksichtigen

## Status

Abgeschlossen. Zugeordnet zu [Sprint: Austrittsimport](../sprints/austrittsimport.md).

## Ziel und Entscheidungen

- Für den neuesten Austrittsdatensatz jeder externen ID setzt
  `bVerstorben = 1` sowohl `left_at` als auch `deceased_at` auf das
  Austrittsdatum. Das gilt auch, wenn die ID in der aktuellen Mitgliederliste
  vorkommt.
- Bei `bVerstorben = 0` oder fehlendem Kennzeichen bleibt ein bereits
  gespeichertes Sterbedatum erhalten. Ansonsten gelten die bisherigen
  Importregeln.
- Die Änderung erzeugt keine zusätzliche Statushistorie und verändert keine
  Mitgliedschaftszuordnungen.

## Akzeptanzkriterien

- Neue und bestehende Mitglieder erhalten bei Todeskennzeichen beide Daten.
- Das Todeskennzeichen des neuesten Austritts hat Vorrang vor einer
  übereinstimmenden ID in der aktuellen Mitgliederliste.
- Ältere Austritte und wiederholte Importe ändern diese Regeln nicht.
- Fehlende oder nicht gesetzte Todeskennzeichen löschen kein Sterbedatum.
- Gezielte Feature-Tests prüfen die Fälle und die bestehenden Importregeln.

## Abhängigkeiten und Risiken

- `members.left_at` und `members.deceased_at` sind bereits nullable; eine
  Schemaänderung ist nicht erforderlich.
- Ein gesetztes Sterbedatum beeinflusst unter anderem Reaktivierung und
  Mitgliederauswahl.

## Definition of Done

- [x] Implementierungsplan freigegeben
- [x] Implementierung und relevante Tests
- [x] Review und Dokumentationsprüfung
- [x] Sprint aktualisiert und Ticket-Commit erstellt

## Implementierungsstand

Der Import übernimmt das Todeskennzeichen des neuesten Austrittsdatensatzes
für neue und bestehende Mitglieder. Die Tests verwenden SQLite und HTTP-Fakes;
ein Live-Abruf und ein separater MySQL-Test wurden nicht durchgeführt.
