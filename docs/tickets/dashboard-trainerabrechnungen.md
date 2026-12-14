# Dashboard und Kursverwaltung: Trainerabrechnungen

## Status

Abgeschlossen; zugeordnet zu [Sprint Dashboard-Trainerabrechnungen](../sprints/dashboard-trainerabrechnungen.md).

## Ziel und Akzeptanzkriterien

- Trainer mit zugeordnetem Profil können ohne zusätzliches Recht
  `courses.coachview` ausschließlich ihre eigenen Monatsabrechnungen und
  deren Positionen in der Kursverwaltung einsehen.
- Benutzer mit `courses.manage` sehen alle Abrechnungen und behalten ihre
  Verwaltungsaktionen, auch wenn sie ein Trainerprofil besitzen.
- Das Dashboard zeigt höchstens drei sichtbare Abrechnungen nach
  Abrechnungsmonat und bei gleichem Monat nach ID absteigend. Ohne
  Abrechnungen erscheint ein Hinweis.
- Ein Button öffnet unmittelbar die vollständige, entsprechend berechtigte
  Abrechnungsübersicht. Unberechtigte Direktzugriffe auf Übersicht, Details und
  Verwaltungsaktionen sind serverseitig ausgeschlossen.
- Feature-Tests prüfen die Rollen und Doppelrolle, Einschränkungen auf eigene
  Daten, Sortierung, Anzahl, Leerzustand, Link und Direktzugriffe.

## Technischer Rahmen und Abhängigkeiten

Bestehende Filament-Kursverwaltung und Detailansicht, Trainerzuordnung,
`courses.manage`, Dashboard und gespeicherte Monatsabrechnungen. Keine
Migration, Änderung der Berechnung oder Änderung der separaten bisherigen
Abrechnungsroute.

## Definition of Done

Implementierungsplan freigegeben; Umsetzung, gezielte Tests, Review,
Dokumentationsprüfung, Sprint-Dokumentation und Ticket-Commit abgeschlossen.

## Review

- Zwanzig gezielte Abrechnungs- und Dashboardtests mit 199 Assertions
  erfolgreich; der bestehende Termin-Check-in bleibt unverändert.
- Keine Migration; die separate bisherige Abrechnungsroute und ihre
  Berechtigungen bleiben unverändert.
- Neue PHP-Dateien, Model, Kursseite und geänderter Abrechnungstest bestehen
  die Pint-Prüfung. Die bestehende Abrechnungstabelle hat abweichende
  Formatierung außerhalb der Ticketänderung.
- Keine gesonderte Browser- oder MySQL-Prüfung.
