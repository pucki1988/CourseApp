# Sprint: Coupon-Terminbeschränkung

## Planung

- **Status:** In Arbeit
- **Sprintnummer:** Noch nicht festgelegt
- **Zeitraum:** Noch nicht festgelegt
- **Sprintziel:** Coupons optional auf bestimmte Kurstermine beschränken.

## Ticket

| Ticket | Status | Implementierungsstand |
| --- | --- | --- |
| [Coupon auf bestimmte Kurstermine beschränken](../tickets/coupon-terminbeschraenkung.md) | Abgeschlossen | Implementiert und geprüft |

## Umfang

Ein terminbeschränkter Coupon soll nur angewendet werden, wenn alle gebuchten
Termine dafür freigeschaltet sind. Bei Ganzkursbuchungen gilt dies für alle
aktiven, automatisch mitgebuchten Termine. Die Einzelheiten und
Akzeptanzkriterien stehen im Ticket.

## Entscheidungen

- Die Condition Engine von `binafy/laravel-discount` ist als technischer Ansatz
  vorgesehen.
- Ist mindestens ein gebuchter Termin nicht freigeschaltet, wird der Coupon mit
  einer Fehlermeldung abgelehnt.
- Ohne Terminbeschränkung bleibt das bisherige Couponverhalten erhalten.
- Gelöschte freigeschaltete Termine werden angezeigt; die übrigen Freigaben
  bleiben gültig.

## Offene Punkte und Abhängigkeiten

- Sprintnummer und Zeitraum festlegen.
- Die Fach- und Workflow-Dokumente sind inzwischen vorhanden und wurden geprüft.
- Ein gesonderter MySQL-Parallelitätstest für Terminsperren wurde nicht
  durchgeführt; die Feature-Tests laufen mit SQLite.

## Implementierungsstand und Abschluss

- **Implementierung:** Condition Engine, Prüfung bei Vorschau und Buchung sowie
  Terminauswahl und Anzeige in beiden bestehenden Couponverwaltungen umgesetzt.
- **Tests und Review:** 51 gezielte Feature-Tests mit 359 Assertions erfolgreich;
  Formatprüfung der neuen Condition und `git diff --check` erfolgreich.
- **Tatsächlich geänderte Dateien:**
  - `app/Conditions/CourseSlotCondition.php`
  - `app/Filament/Pages/CourseSettings.php`
  - `app/Http/Controllers/Course/CourseBookingController.php`
  - `app/Services/Course/CourseBookingService.php`
  - `app/Services/Course/CourseCouponService.php`
  - `config/laravel-discount.php`
  - `resources/views/livewire/course_management/coupons/index.blade.php`
  - `tests/Feature/CourseCouponTest.php`
  - `tests/Feature/FilamentCourseSettingsTest.php`
  - `COUPONS_README.md`
  - `docs/business-rules.md`
  - `docs/domain-model.md`
  - `docs/tickets/coupon-terminbeschraenkung.md`
  - `docs/sprints/coupon-terminbeschraenkung.md`
- **Abweichungen:** Keine Migration; die Terminsperren wurden nicht gesondert
  unter MySQL auf Parallelität getestet.
- **Git-Abschluss des Tickets:** Ticket-Commit.
