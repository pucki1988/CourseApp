# Terminbuchungen und Auslastung

## Status

Abgeschlossen; zugeordnet zum [Sprint Terminbuchungen und Auslastung](../sprints/terminbuchungen-auslastung.md).

## Ziel und Akzeptanzkriterien

- Die Termindetails zeigen nur Buchungstermine mit Status `booked` oder
  `refunded`; bei ausschließlich anderen Status erscheint der Leerzustand.
- Das Widget für den nächsten Kurstermin zeigt die Anzahl der `booked`-Termine
  und die Terminkapazität. Ohne Kapazitätsangabe erscheint `–`.
- Erstattete, stornierte, ausstehende und fehlgeschlagene Erstattungen zählen
  nicht als belegte Plätze.
- Zugriffsrechte, Check-in und Abrechnung bleiben unverändert.
- Feature-Tests prüfen Statusfilter, Leerzustand, Auslastung und Rollen.

## Technischer Rahmen und Definition of Done

Bestehende Terminansicht und Beziehung `bookedSlots` verwenden. Keine Migration
oder neue Abhängigkeit. Freigegebenen Plan umsetzen, testen, prüfen, Sprint
dokumentieren und Ticket committen.

## Review

- Elf Widget- und fünf gezielte Termin-, Filter- und Check-in-Tests mit
  insgesamt 206 Assertions sowie Pint erfolgreich.
- Ein breiterer Testlauf meldete drei Fehler in Kurssuche und Terminaktionen
  außerhalb der geänderten Funktionen. Die Kurstestdatei hatte bereits
  dokumentierte Fehler; diese drei wurden nicht erneut auf HEAD geprüft.
- `pending` wurde in der Ansicht mit einem nicht gespeicherten Testobjekt
  geprüft, da die SQLite-Testmigration diesen Status nicht zulässt.
- Keine gesonderte visuelle oder MySQL-Prüfung.
