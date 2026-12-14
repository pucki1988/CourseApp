# Terminbezogener Check-in

## Status

Abgeschlossen. Zugeordnet zu [Sprint Termin-Check-in](../sprints/termin-checkin.md).

## Ziel und Akzeptanzkriterien

- In Buchungsdetails bleibt der Check-in-Status sichtbar; ein Check-in ist
  dort nicht möglich.
- Die Terminübersicht bietet für berechtigte Kursverwalter und zugeordnete
  Trainer pro aktivem Termin einen Kamera-QR-Dialog.
- In den Termindetails kann ein berechtigter Benutzer Teilnehmer manuell
  einchecken. Trainer sehen keine Abrechnungsdaten.
- Beide Wege prüfen Zugriff, Trainerzuordnung, Policy, aktiven Termin,
  gebuchte Position und bezahlte oder teilweise erstattete Buchung.
- Aktive Benutzer-Tokens und Tokens aktiver, zugeordneter Karten funktionieren;
  ungültige, widerrufene und nicht passende Tokens werden abgelehnt.
- Mehrfacher Check-in vergibt keine zusätzlichen Punkte. Fehler und
  Kamera-Freigaben werden verständlich auf Deutsch gemeldet.
- Bestehende Traineransicht und Check-in-Daten bleiben erhalten.
- Feature-Tests prüfen die Bedienorte, Berechtigungen und Statusfälle;
  der Kameraablauf wird nach Möglichkeit im Browser geprüft.

## Technischer Rahmen

Der bestehende Check-in-Service und `course_booking_slots.checked_in_at`
bleiben erhalten. Eine Migration ist nicht vorgesehen.

## Implementierungsstand und Review

- Die Filament-Buchungsdetails zeigen nur noch den Status. Manuelle Check-ins
  erfolgen in Termindetails, QR-Check-ins über die Terminaktion.
- Die gemeinsame serverseitige Prüfung erzwingt Terminkontext, Zugriffsrechte,
  Policy und Buchungsstatus; der bestehende Service vergibt Punkte idempotent.
- Sechs gezielte Feature-Tests mit 121 Assertions bestanden. In der gesamten
  Kurstestdatei schlagen acht andere Tests fehl; derselbe Befund wurde mit
  unverändertem Ausgangsstand reproduziert.
- Im Browser wurden manueller Check-in, QR-Erfolg und -Fehler, Kamerafehler
  sowie Scanner-Start und -Stop mit einem simulierten Scanner geprüft. Ein
  tatsächlicher Kamerascan mit physischem QR-Code wurde nicht durchgeführt.
- Die bisherige Traineransicht und die signierte QR-Route wurden nicht geändert.
