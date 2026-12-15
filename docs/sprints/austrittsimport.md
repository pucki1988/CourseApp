# Sprint: Austrittsimport

## Planung

- **Status:** Abgeschlossen
- **Sprintnummer und Zeitraum:** Nicht festgelegt
- **Sprintziel:** Austritte beim bestehenden Mitgliederimport berücksichtigen.

## Ticket

| Ticket | Status | Implementierungsstand |
| --- | --- | --- |
| [Austritte aus der Vereinssoftware importieren](../tickets/austrittsimport.md) | Abgeschlossen | Implementiert und geprüft |

## Entscheidungen

- Die aktuelle Mitgliederliste hat Vorrang vor historischen Austritten.
- Bei mehreren Austritten derselben Person wird das neueste Datum verwendet.
- Der Abruf endet beim ersten ausdrücklich als leer gemeldeten Jahr.
- Austritte werden nicht durch den bisherigen Bestandsabgleich gelöscht.
- Austrittsimport und Wiederaufnahme ändern keine Statushistorie oder
  Mitgliedschaftszuordnungen.

## Implementierungsstand und Abschluss

- **Implementierung:** Der bestehende Mitgliederimport verarbeitet zusätzlich
  historische Austritte und schützt sie beim Bestandsabgleich.
- **Tests und Review:** 14 gezielte Feature-Tests mit 95 Assertions erfolgreich;
  Formatprüfung der neuen PHP-Dateien erfolgreich.
- **Tatsächlich geänderte Dateien:**
  - `app/Services/Member/MemberImportService.php`
  - `database/migrations/2026_12_15_000001_allow_null_member_entry_date.php`
  - `resources/views/livewire/member_management/members/show.blade.php`
  - `tests/Feature/MemberImportServiceTest.php`
  - `tests/Feature/FilamentMemberManagementTest.php`
  - `docs/domain-model.md`
  - `docs/business-rules.md`
  - `docs/database-schema.md`
  - `docs/tickets/austrittsimport.md`
  - `docs/sprints/austrittsimport.md`
- **Offene Punkte und Abweichungen:** Kein Live-Abruf der zustandsbehafteten
  Quelle und kein separater MySQL-Test. Die Migration ist im Zielsystem noch
  auszuführen. Ein leeres Zwischenjahr beendet den historischen Abruf.
- **Git-Abschluss des Tickets:** Ticket-Commit.
