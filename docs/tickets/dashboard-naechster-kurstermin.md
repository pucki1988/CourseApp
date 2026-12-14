# Dashboard: nächster Kurstermin und Kamera-Check-in

## Status

Abgeschlossen; zugeordnet zu [Sprint Dashboard-Kurstermin](../sprints/dashboard-kurstermin.md).

## Ziel und Akzeptanzkriterien

- Das Dashboard zeigt Trainern ohne Kursverwaltungsrecht den nächsten Termin
  ihrer zugeordneten Kurse; mit `courses.manage` den allgemein nächsten Termin.
  Letzteres gilt auch bei gleichzeitig vorhandenem Trainerprofil.
- Nur aktive Termine mit Startzeit werden berücksichtigt. Laufende Termine
  bleiben bis zur Endzeit sichtbar; ohne Endzeit entfallen sie ab Beginn.
  Gibt es keinen passenden Termin, wird ein Hinweis angezeigt.
- Berechtigte können über das Widget den vorhandenen Kamera-Check-in für den
  angezeigten Termin öffnen. Die bestehenden serverseitigen Zugriffs- und
  Check-in-Prüfungen gelten unverändert, auch bei direkten Aufrufen.
- Feature-Tests decken Rollen, Trainerzuordnung, Zeitgrenzen, Terminstatus,
  leere Ergebnisse, Scanner-Einstieg und unberechtigte Zugriffe ab.

## Technischer Rahmen

Keine Migration, keine neue Check-in-Logik. Das Widget öffnet die bestehende
Terminaktion in der Kursverwaltung. Für diesen Direktaufruf wird die
Terminübersicht einschließlich laufender Termine geöffnet.

## Review

- Zwölf gezielte Widget-, Rollen-, Filter- und Check-in-Tests mit 168
  Assertions erfolgreich; die neuen PHP-Dateien und die Kursseite bestehen
  die Pint-Prüfung.
- Ein physischer Kamerascan im Zielbrowser und eine gesonderte Prüfung mit
  MySQL wurden nicht durchgeführt. Der bestehende Scanner wurde nicht geändert.
