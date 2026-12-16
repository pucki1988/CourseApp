# Austritte aus der Vereinssoftware importieren

## Status

Abgeschlossen. Zugeordnet zu [Sprint: Austrittsimport](../sprints/austrittsimport.md).

Die Vorrangregel wird durch das
[Nachfolgeticket zum Todeskennzeichen](./todeskennzeichen-import.md) erweitert.

## Ziel und fachliche Entscheidungen

- Der bestehende Mitgliederimport ruft zusätzlich die Austritte des aktuellen
  Jahres und danach jeweils des vorherigen Jahres ab, bis die Quelle ein
  leeres Jahr ausdrücklich meldet. Ältere Jahre nach einer Lücke werden nicht
  abgerufen.
- Unbekannte Mitglieder werden mit externer ID, den vorhandenen Personendaten
  und Austrittsdatum, aber ohne Eintrittsdatum angelegt. Bei vorhandenen
  Mitgliedern wird nur das Austrittsdatum aktualisiert.
- Mitglieder der aktuellen Mitgliederliste haben Vorrang vor historischen
  Austritten. Ein zuvor gesetztes `left_at` wird bei ihnen entfernt.
- Bei mehreren Austritten derselben externen ID gilt das neueste Datum.
- Bereits ausgetretene Mitglieder werden durch den Abgleich nicht gelöscht.
  Für andere fehlende Mitglieder bleibt das bisherige Löschverhalten bestehen.
- Der Import verändert weder Mitgliedschaftszuordnungen noch Statushistorie
  für Austritte oder die Wiederaufnahme in die aktuelle Mitgliederliste.

## Akzeptanzkriterien

- Beide Datenquellen werden mit derselben authentifizierten Sitzung abgerufen.
  Jahreswechsel erfolgen relativ zum zuletzt abgefragten Jahr.
- Die Quelle kennzeichnet ein leeres Jahr mit „Keine Datensätze vorhanden!“.
  Fehler, ungültige Daten und unerwartete Antworten brechen den Import ab,
  ohne den Datenbestand teilweise zu verändern.
- Ein erneuter Import erzeugt keine doppelten Mitglieder. Ein historischer
  Austritt setzt kein Austrittsdatum für ein aktuell gemeldetes Mitglied.
- Die Mitgliederansichten funktionieren auch ohne Eintrittsdatum.
- Gezielte Feature-Tests prüfen Abgleich, Jahreswechsel, Abbruch, Fehlerfälle
  und bestehende Zugriffsberechtigungen.

## Abhängigkeiten und Risiken

- `members.entry_date` muss nullable werden; die übrigen Pflichtfelder des
  bestehenden Schemas bleiben unverändert.
- Die externe Jahresauswahl ist sitzungsabhängig. Wiederholungen nach
  fehlgeschlagenen Abrufen dürfen kein falsches Jahr annehmen.
- Der bestehende Import bleibt für die Anlage neuer aktiver Mitglieder und
  ihre `joined`-Historie verantwortlich.

## Definition of Done

- [x] Implementierungsplan freigegeben
- [x] Implementierung und relevante Tests
- [x] Review und Dokumentationsprüfung
- [x] Sprint aktualisiert und Ticket-Commit erstellt

## Implementierungsstand

Der bestehende Import liest beide Quellen mit einer Sitzung und verarbeitet
die Daten transaktional. Die Migration erlaubt ein unbekanntes Eintrittsdatum;
beide Mitgliederansichten zeigen es ohne Fehler an. Die Feature-Tests nutzen
HTTP-Fakes und SQLite; ein Live-Abruf und ein MySQL-Test wurden nicht
durchgeführt.
