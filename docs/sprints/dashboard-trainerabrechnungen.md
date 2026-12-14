# Sprint: Dashboard-Trainerabrechnungen

## Planung

- **Status:** Abgeschlossen
- **Ziel:** Eigene Trainerabrechnungen und die neuesten sichtbaren Abrechnungen
  im Dashboard zugänglich machen.
- **Ticket:** [Dashboard und Kursverwaltung: Trainerabrechnungen](../tickets/dashboard-trainerabrechnungen.md)
- **Abhängigkeiten:** Filament-Kursverwaltung, Trainerprofil, `courses.manage`
  und gespeicherte Monatsabrechnungen.
- **Entscheidungen:** Trainerprofil genügt; `courses.manage` hat auch bei
  zusätzlichem Trainerprofil Vorrang. Die neuesten Abrechnungsmonate werden
  zuerst angezeigt, bei gleichem Monat nach absteigender ID.
- **Datenbank:** Keine Änderung.

## Implementierungsstand und Abschluss

- **Implementierung:** Trainer sehen eigene Abrechnungen mit Details;
  Kursverwalter sehen alle. Das Widget zeigt die drei neuesten sichtbaren
  Abrechnungen und öffnet die vollständige Übersicht.
- **Tests und Review:** 20 gezielte Feature-Tests mit 199 Assertions erfolgreich;
  Pint erfolgreich für neue PHP-Dateien, Model, Kursseite und Abrechnungstest.
  Die bestehende Abrechnungstabelle weist weitere Formatierungsabweichungen auf.
- **Tatsächlich geänderte Dateien:**
  - `app/Filament/Pages/CourseManagement.php`
  - `app/Filament/Tables/CoachBillingTable.php`
  - `app/Filament/Widgets/RecentCoachBillings.php`
  - `app/Models/Coach/CoachMonthlyBilling.php`
  - `resources/views/filament/widgets/recent-coach-billings.blade.php`
  - `tests/Feature/FilamentCoachBillingTest.php`
  - `tests/Feature/RecentCoachBillingsWidgetTest.php`
  - `docs/business-rules.md`
  - `docs/tickets/dashboard-trainerabrechnungen.md`
  - `docs/sprints/dashboard-trainerabrechnungen.md`
- **Abweichungen und offene Punkte:** Keine Migration oder Änderung der
  separaten bisherigen Abrechnungsroute. Keine gesonderte Browser- oder
  MySQL-Prüfung.
- **Git-Abschluss:** Ticket-Commit.
