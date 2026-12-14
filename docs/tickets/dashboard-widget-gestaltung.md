# Gestaltung der Dashboard-Widgets

## Status

Abgeschlossen; zugeordnet zum [Sprint Dashboard-Widget-Gestaltung](../sprints/dashboard-widget-gestaltung.md).

## Ziel und Akzeptanzkriterien

- Die Widgets für den nächsten Kurstermin und die letzten Trainerabrechnungen
  verwenden eine übersichtliche, zum bestehenden Filament-Design passende
  Darstellung mit klarer visueller Hierarchie und getrennten Inhalten.
- Darstellung und Leerzustände funktionieren auch auf schmalen Bildschirmen
  und im Dark Mode.
- Angezeigte Daten, Sortierung, Berechtigungen, Links und Aktionen bleiben
  unverändert. Bestehende unabhängige Änderungen bleiben erhalten.
- Die bestehenden Widget-Feature-Tests werden ausgeführt und für die
  dargestellten Inhalte und Leerzustände bei Bedarf ergänzt.

## Technischer Rahmen und Definition of Done

Bestehende Filament-Komponenten und Detailkarten wiederverwenden. Keine
Migration, neue Abhängigkeit oder Änderung der Geschäftsregeln. Freigegebenen
Plan umsetzen, testen, prüfen, Sprint dokumentieren und Ticket committen.

## Review

- Zwanzig gezielte Widget- und Abrechnungstests mit 207 Assertions sowie die
  Pint-Prüfung der geänderten Tests erfolgreich.
- Die bestehenden Detailkarten enthalten responsive Regeln und Dark-Mode-Farben.
  Eine visuelle Dashboard-Prüfung war nicht möglich: Der lokale Browser wurde
  zur Anmeldung weitergeleitet.
- Die vorhandene unabhängige Änderung am Check-in-Button bleibt im
  Arbeitsverzeichnis und ist nicht Bestandteil des Ticket-Commits.
