# Coupon auf bestimmte Kurstermine beschränken

## Status

Abgeschlossen. Zugeordnet zu [Sprint: Coupon-Terminbeschränkung](../sprints/coupon-terminbeschraenkung.md).
Eine Ticketnummer ist nicht zugewiesen.

## Ziel

In der Couponverwaltung soll ein Coupon optional auf einen oder mehrere
Kurstermine (`CourseSlot`) beschränkt werden können. Ein terminbeschränkter
Coupon darf nur eingelöst werden, wenn alle Termine der Buchung für den Coupon
freigeschaltet sind.

## Fachliche Anforderungen

- Ein Coupon ohne Terminbeschränkung bleibt wie bisher verwendbar.
- Bei einer Terminbuchung müssen alle ausgewählten Termine freigeschaltet sein.
  Andernfalls wird der Coupon mit einer deutschen Fehlermeldung abgelehnt; die
  Buchung wird nicht mit diesem Coupon abgeschlossen.
- Bei einer Ganzkursbuchung müssen alle aktiven, automatisch mitgebuchten
  Kurstermine freigeschaltet sein.
- Sind alle Termine freigeschaltet, wird der Rabatt wie bisher auf die gesamte
  Buchung berechnet und verteilt.
- Eine leere oder ungültige Terminkonfiguration und eine Buchung ohne prüfbare
  Termine dürfen einen terminbeschränkten Coupon nicht versehentlich freigeben.
- Die bestehende Behandlung von Mitgliederrabatt, Treuepunkten,
  Einlösungsgrenzen und Teilstornierungen bleibt erhalten.

## Technischer Ansatz

- Die Condition Engine des bestehenden Pakets `binafy/laravel-discount` mit
  einer eigenen Condition verwenden. Die freigeschalteten `CourseSlot`-IDs
  werden in `conditions.rules` des Coupons gespeichert.
- Die Terminauswahl in der Couponverwaltung beim Erstellen eines Coupons
  ermöglichen und die Beschränkung in der Übersicht anzeigen.
- Sowohl bei der Couponvorschau als auch bei der Einlösung die tatsächlich
  gebuchten Termine an die Condition übergeben. Beim Kauf wird erneut geprüft.
- Vorhandene Bedingungen, insbesondere die Einstellungen für Buy X Get Y,
  erhalten. Eine neue Datenbanktabelle ist für diesen Ansatz nicht vorgesehen.

## Akzeptanzkriterien

1. Ein uneingeschränkter Coupon funktioniert wie zuvor.
2. Sind bei einer Terminbuchung alle ausgewählten Termine freigeschaltet,
   wird der Coupon entsprechend seiner bestehenden Rabattregeln angewendet.
3. Ist mindestens ein ausgewählter Termin nicht freigeschaltet, wird der Coupon
   mit einer deutschen Fehlermeldung abgelehnt. Es entsteht keine Buchung mit
   diesem Coupon und keine Coupon-Einlösung.
4. Bei einer Ganzkursbuchung wird der terminbeschränkte Coupon nur akzeptiert,
   wenn alle aktiven, mitgebuchten Kurstermine freigeschaltet sind.
5. Vorschau und tatsächliche Buchung prüfen dieselbe Terminauswahl; eine
   zwischenzeitliche Änderung wird bei der Buchung erneut berücksichtigt.
6. Eine leere oder ungültige Terminbedingung sowie fehlende prüfbare Termine
   führen nicht zu einer unbeabsichtigten Freigabe.
7. Die Couponverwaltung speichert und zeigt die ausgewählten Termine an und
   bleibt durch die bestehende Berechtigung geschützt.
8. Passende Tests decken die genannten Fälle sowie bestehende Couponarten und
   die Rückerstattung bei Teilstornierung ab.

## Betroffene Bereiche

- `app/Services/Course/CourseCouponService.php`
- `app/Services/Course/CourseBookingService.php`
- `app/Http/Controllers/Course/CourseBookingController.php`
- `config/laravel-discount.php` und eine neue Condition-Klasse
- `resources/views/livewire/course_management/coupons/index.blade.php`
- `tests/Feature/CourseCouponTest.php`
- `COUPONS_README.md`

## Entscheidungen und Abgrenzung

- Gelöschte freigeschaltete Termine werden in der Verwaltung gekennzeichnet.
  Andere Freigaben bleiben gültig; eine leere oder ungültige Beschränkung
  wird nicht zu einer allgemeinen Freigabe.
- Eine nachträgliche Bearbeitung der Terminzuordnung bestehender Coupons
  gehört nicht zum Ticketumfang.
- Die IDs in der JSON-Konfiguration besitzen keine Fremdschlüssel.

## Definition of Done

- [x] Implementierungsplan freigegeben und Ticket umgesetzt
- [x] Relevante Feature-Tests erfolgreich und Review durchgeführt
- [x] Fachliche Dokumentation und Sprintdatei aktualisiert
- [x] Ticketbezogener Git-Abschluss

## Implementierungsstand

Beide Couponverwaltungen speichern und zeigen Terminbeschränkungen an. Die
Condition Engine prüft bei Vorschau und Einlösung alle gebuchten Termine.
Für Ganzkurse wird dieselbe gesperrte aktive Terminauswahl für die Prüfung
und das Anlegen der Buchungstermine verwendet. Die bestehenden Rabatt- und
Rückerstattungsberechnungen bleiben erhalten.

Die gezielten Tests liefen erfolgreich mit SQLite. Ein gesonderter
MySQL-Parallelitätstest für Terminsperren wurde nicht durchgeführt.
