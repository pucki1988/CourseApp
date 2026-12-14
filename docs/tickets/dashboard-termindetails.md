# Termindetails über das Dashboard-Widget

## Status

Abgeschlossen; zugeordnet zu [Sprint Dashboard-Termindetails](../sprints/dashboard-termindetails.md).

## Ziel und Akzeptanzkriterien

- Das Widget bietet für den angezeigten Termin einen direkten Einstieg in die
  bestehenden Termindetails, einschließlich manuellen Check-ins.
- Kursverantwortliche und zugeordnete Trainer mit Check-in-Berechtigung können
  die Details öffnen. Die bestehenden serverseitigen Prüfungen gelten auch für
  manipulierte Direktaufrufe; Trainer sehen weiterhin keine Abrechnungsdaten.
- Auch Details eines laufenden Termins lassen sich öffnen. Die Auswahl des
  nächsten Termins und der vorhandene Kamera-Check-in bleiben unverändert.
- Ohne Berechtigung oder passenden Termin wird kein Detail-Button angezeigt.
- Feature-Tests prüfen die Direkteinstiege, Berechtigungen, laufende Termine
  und den weiterhin funktionierenden manuellen und Kamera-Check-in.

## Technischer Rahmen

Die bestehende Terminaktion und ihre Prüfungen werden wiederverwendet. Eine
Datenbankänderung oder neue Abhängigkeit ist nicht vorgesehen.

## Review

- Widget-, Detail-, Filter- und Check-in-Tests erfolgreich; Pint-Prüfung der
  Widget- und Kursseite sowie der Widget-Tests erfolgreich.
- Die bestehende Terminansicht und ihre Datenfreigabe wurden wiederverwendet.
- Eine gesonderte Prüfung im Browser und mit MySQL wurde nicht durchgeführt.
