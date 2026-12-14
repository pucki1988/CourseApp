# Sprint: Termin-Check-in

## Planung

- **Status:** Abgeschlossen
- **Ziel:** Check-in in der Filament-Kursverwaltung an den Termin verlagern.
- **Ticket:** [Terminbezogener Check-in](../tickets/termin-checkin.md)
- **Abhängigkeiten:** Bestehende Check-in-Policy, Benutzer- und Karten-Tokens,
  Terminbuchungen und Treuepunkt-Service.
- **Entscheidungen:** Kamera-Scanner; Zugang für Kursverwalter und dem Kurs
  zugeordnete Trainer mit Check-in-Berechtigung; keine Migration vorgesehen.
- **Offene Punkte:** Physischen Kamerascan im Zielbrowser prüfen. Acht
  bestehende Fehler in der vollständigen Kurstestdatei sind unabhängig von
  diesem Ticket und wurden auf dem unveränderten Ausgangsstand reproduziert.

## Implementierungsstand und Abschluss

- **Implementierung:** Manueller Check-in in den Termindetails und QR-Dialog
  in den Terminaktionen; Check-in aus Buchungsdetails entfernt.
- **Berechtigungen:** Kursverwalter und zugeordnete Trainer mit
  Check-in-Berechtigung; Trainer erhalten keine Abrechnungsdaten.
- **Tests und Review:** Sechs gezielte Feature-Tests mit 121 Assertions
  erfolgreich. Browserprüfung mit simuliertem Scanner einschließlich
  erfolgreichem und ungültigem Scan, Kamerafehler, Stop und manuellem
  Check-in. Die vollständige Kurstestdatei hat acht bereits auf HEAD
  reproduzierte Fehler; ein physischer Kamerascan steht aus.
- **Tatsächlich geänderte Dateien:**
  - `app/Filament/Pages/CourseManagement.php`
  - `app/Filament/Tables/CourseSlotTable.php`
  - `resources/views/filament/pages/course-booking-details.blade.php`
  - `resources/views/filament/pages/course-slot-details.blade.php`
  - `resources/views/filament/pages/course-slot-checkin.blade.php`
  - `tests/Feature/FilamentCourseManagementTest.php`
  - `docs/business-rules.md`
  - `docs/tickets/termin-checkin.md`
  - `docs/sprints/termin-checkin.md`
- **Datenbank und Domain-Modell:** Keine Änderung; `checked_in_at` bleibt am
  Buchungstermin. Die bestehende Traineransicht bleibt erhalten.
- **Formatprüfung:** Kursseite und Tests bestehen Pint; die Termin-Tabelle
  hatte bereits auf HEAD abweichende Formatierung.
- **Git-Abschluss:** Ticket-Commit.
