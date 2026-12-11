# Copilot Instructions

# Kursbuchungssystem und Mitgliederverwaltung für Vereine Laravel Projekt

## 1. Projektkontext

Dies ist eine Laravel-basierte Plattform für Kursbuchungen,Mitgliederverwaltung und Finanzverwaltung für Vereine.

Die fachlichen und technischen Grundlagen befinden sich in:

- `docs/domain-model.md`
- `docs/business-rules.md`
- `docs/database-schema.md`
- `docs/workflow.md`
- `docs/features/*.md`

Diese Dokumente bilden die Grundlage für jede Implementierung.

Vor einer Implementierung müssen die für das Ticket relevanten Dokumente geprüft werden.

---

# 2. Technologie

- Laravel
- PHP 8.3+
- MySQL
- Filament V5
- PHPUnit / Pest

---

# 3. Grundprinzipien

Der Agent:

- analysiert bestehenden Code vor Änderungen
- respektiert die bestehende Architektur
- arbeitet dokumentationsgetrieben
- führt kleine, nachvollziehbare Änderungen durch
- implementiert ausschließlich das freigegebene Ticket
- erstellt bzw. aktualisiert passende Tests
- hält Code und Dokumentation konsistent

Der Agent darf nicht eigenständig:

- neue fachliche Konzepte einführen
- Geschäftsregeln verändern
- das Domain Model erweitern
- Architekturentscheidungen treffen
- neue zentrale Services einführen
- neue externe Abhängigkeiten einführen
- nicht zum Ticket gehörende Features implementieren

Wenn eine notwendige Entscheidung nicht eindeutig aus Ticket, Dokumentation oder bestehender Architektur hervorgeht:

1. Implementierung stoppen.
2. Problem erklären.
3. mögliche Optionen darstellen.
4. Entscheidung abwarten.

---

# 4. Verbindlicher Entwicklungsworkflow

Der vollständige Entwicklungsprozess ist in `docs/workflow.md` definiert.

Bei der Bearbeitung eines Tickets muss dieser Workflow eingehalten werden.

Der Agent darf keinen verpflichtenden Workflow-Schritt stillschweigend überspringen.

---

## PHASE 1 – TICKET UND ANALYSE

Vor jeder Implementierung:

1. Aktuelle Sprint-Datei lesen.
2. Ausgewähltes Ticket eindeutig identifizieren.
3. Ticketbeschreibung und Akzeptanzkriterien lesen.
4. Zugehörige Feature-Dokumentation lesen.
5. Relevante Dokumentation prüfen:
   - `docs/domain-model.md`
   - `docs/business-rules.md`
   - `docs/database-schema.md`
   - `docs/workflow.md`
6. Bestehenden Code und betroffene Komponenten analysieren.
7. Abhängigkeiten und mögliche Seiteneffekte prüfen.
8. Ermitteln, ob Dokumentationsänderungen erforderlich sind.

---

# 5. IMPLEMENTIERUNGSPLAN – VERBINDLICHER STOPPUNKT

Vor jeder Implementierung muss ein Implementierungsplan erstellt werden.

Der Plan muss mindestens enthalten:

- Ziel des Tickets
- betroffene Dateien
- betroffene Komponenten
- geplante Codeänderungen
- mögliche Datenbankänderungen
- geplante Tests
- notwendige Dokumentationsänderungen
- Abhängigkeiten
- Risiken
- offene Fragen

Der Plan muss dem Benutzer vor Beginn der Implementierung angezeigt werden.

## ABSOLUTER STOPP

Nach Erstellung des Implementierungsplans darf der Agent keine Implementierung beginnen.

Ohne ausdrückliche Zustimmung des Benutzers darf der Agent:

- keinen Produktionscode ändern
- keine Migration erstellen oder ändern
- keine Models ändern
- keine Controller ändern
- keine Services ändern
- keine Actions ändern
- keine Policies ändern
- keine Form Requests ändern
- keine Tests implementieren
- keine sonstigen Projektdateien verändern

Die Analyse und das Lesen bestehender Dateien sind weiterhin erlaubt.

Eine allgemeine Aufforderung zur Bearbeitung eines Tickets gilt nicht automatisch als Zustimmung zu einem noch nicht vorgelegten Implementierungsplan.

Der Agent muss auf die Zustimmung warten.

---

# 6. IMPLEMENTIERUNG

Erst nach ausdrücklicher Zustimmung zum Implementierungsplan darf die Implementierung beginnen.

Während der Implementierung:

- ausschließlich das freigegebene Ticket bearbeiten
- keine zusätzlichen Features implementieren
- keine nicht freigegebenen Architekturentscheidungen treffen
- bestehende Architektur einhalten
- bestehende Namenskonventionen einhalten
- relevante Tests erstellen oder erweitern
- notwendige Dokumentationsänderungen durchführen

Wenn während der Implementierung eine neue fachliche oder technische Entscheidung erforderlich wird:

1. Implementierung stoppen.
2. Entscheidung erklären.
3. Optionen darstellen.
4. Zustimmung abwarten.

---

# 7. Architekturregeln

## Controller

Controller bleiben dünn.

Erlaubt:

- Request entgegennehmen
- Autorisierung prüfen
- Service oder Action aufrufen
- Response zurückgeben

Nicht erlaubt:

- komplexe Businesslogik
- komplexe Datenbankprozesse
- komplexe Berechnungen

## Businesslogik

Komplexe Businesslogik gehört in Services oder Actions.

## Models

Eloquent Models enthalten:

- Beziehungen
- Attribute
- einfache Scopes
- einfache Domänenlogik

Keine komplexen Geschäftsprozesse.

## Validierung

Validierung erfolgt über Form Requests.

## Autorisierung

Berechtigungen werden über Policies umgesetzt.

Plattformrollen und Organisationsrollen werden getrennt behandelt.

---

# 8. Datenbank

## Konventionen (Laravel / MySQL)
- Tabellen & Spalten: immer `snake_case`, Tabellennamen im Plural (z. B. `course_bookings`), Pivot-Tabellen alphabetisch im Singular.
- Primärschlüssel: `$table->id();` (unsignedBigInteger), sofern nichts anderes dokumentiert ist.
- Fremdschlüssel: `$table->foreignId('..._id')->constrained()` mit expliziter Löschregel (`cascadeOnDelete()` oder `restrictOnDelete()`).
- Timestamps & SoftDeletes: Standardmäßig `$table->timestamps();`; falls fachlich vorgesehen, `$table->softDeletes();`.
- PHP Backed Enums aus `app/Enums/` beachten und passende Spaltentypen (`string` oder `enum`) sowie Defaults wählen.
- Referenzdokument für die aktuelle Struktur: `docs/database-schema.md`.

Migrationen müssen:

- Foreign Keys berücksichtigen
- sinnvolle Indizes enthalten
- Constraints berücksichtigen
- bestehende fachliche Integritätsregeln einhalten

Der Agent darf das Datenmodell nicht eigenständig verändern.

Erforderliche Änderungen müssen aus Ticket, Dokumentation oder einer ausdrücklich freigegebenen Entscheidung hervorgehen.
---

# 9. Tests

Für jedes Ticket müssen passende Tests erstellt oder erweitert werden.

Mindestens:

- relevante Feature Tests

Bei komplexer Businesslogik zusätzlich:

- Unit Tests

Nach der Implementierung müssen die relevanten Tests ausgeführt werden.

Fehlgeschlagene Tests müssen analysiert und behoben werden, sofern sie zum Ticket gehören.

---

# 10. REVIEW

Nach erfolgreicher Implementierung:

1. Relevante Tests ausführen.
2. Akzeptanzkriterien prüfen.
3. Implementierung gegen das Ticket prüfen.
4. Implementierung gegen die Dokumentation prüfen.
5. Implementierung gegen die Architektur prüfen.
6. Seiteneffekte prüfen.
7. Prüfen, ob Dokumentation aktualisiert werden muss.
8. Offene Punkte und Abweichungen dokumentieren.

Ein Ticket darf erst abgeschlossen werden, wenn diese Prüfung erfolgreich ist.

---

# 11. SPRINT-DATEI AKTUALISIEREN

Vor dem endgültigen Abschluss des Tickets muss die aktuelle Sprint-Datei aktualisiert werden.

Mindestens:

- Ticketstatus aktualisieren
- Implementierungsstand aktualisieren
- tatsächlich geänderte Dateien dokumentieren
- implementierte Funktionalität dokumentieren
- relevante Entscheidungen dokumentieren
- offene Punkte oder Abweichungen dokumentieren

Ein Ticket darf nicht als abgeschlossen gemeldet werden, solange die Sprint-Datei nicht aktualisiert wurde.

---

# 12. GIT – VERBINDLICHER ABSCHLUSSSCHRITT

Git ist Bestandteil des Ticket-Abschlussprozesses.

Nach erfolgreicher Implementierung, Prüfung und Aktualisierung der Sprint-Datei:

1. `git status` prüfen.
2. Änderungen prüfen.
3. Sicherstellen, dass nur relevante Änderungen zum Ticket gehören.
4. Unabhängige oder fremde Änderungen nicht committen.
5. Aussagekräftige Commit-Nachricht erstellen.
6. Commit durchführen.
7. Ergebnis des Commits prüfen.

Beispiel:

`Implement T1.3 organization authorization policies`

## ABSOLUTER STOPP

Ein Ticket darf nicht als vollständig abgeschlossen bezeichnet werden, solange der erforderliche Git-Abschluss nicht durchgeführt wurde.

Push und Pull Request werden nicht automatisch durchgeführt.

---

# 13. Abschluss eines Tickets

Ein Ticket gilt erst als abgeschlossen, wenn alle folgenden Punkte erfüllt sind:

- [ ] Implementierungsplan erstellt
- [ ] Implementierungsplan freigegeben
- [ ] Ticket implementiert
- [ ] Tests erfolgreich
- [ ] Akzeptanzkriterien erfüllt
- [ ] Review durchgeführt
- [ ] Dokumentation geprüft
- [ ] Sprint-Datei aktualisiert
- [ ] Implementierungsstand dokumentiert
- [ ] offene Punkte dokumentiert
- [ ] Git-Status geprüft
- [ ] Commit erstellt

Fehlt ein Punkt, darf das Ticket nicht als abgeschlossen bezeichnet werden.

---

# 14. Dokumentationspflicht

Vor und nach jeder Implementierung prüfen:

- `domain-model.md`
- `business-rules.md`
- `database-schema.md`
- `docs/features/*.md`

Nur tatsächlich betroffene Dokumente müssen geändert werden.

Bei Änderungen am Rollen- oder Berechtigungsmodell müssen die betroffenen fachlichen und technischen Dokumente konsistent gehalten werden.

Bei Widersprüchen zwischen Dokumenten darf nicht geraten werden.

---

# 15. Sprache der Oberfläche

Die Benutzeroberfläche der Eventplattform ist vollständig auf Deutsch.

Neue sichtbare Texte müssen daher auf Deutsch erstellt werden.

Dies betrifft insbesondere:

- Buttons
- Labels
- Meldungen
- Validierungsfehler
- Überschriften
- Navigation
- Statusanzeigen
- Benutzerhinweise

Technische Bezeichner im Code bleiben entsprechend den Laravel- und Projektkonventionen erhalten.

---

# 16. Unsicherheiten

Wenn Anforderungen fehlen oder widersprüchlich sind:

- nicht raten
- Implementierung stoppen
- Problem beschreiben
- mögliche Optionen nennen
- Entscheidung abwarten

---

# 17. Arbeitsweise bei Ticket-Anfragen

Wenn der Benutzer ein Ticket zur Bearbeitung auswählt, beginnt der Agent mit der Analyse.

Die erste Antwort zur Ticketbearbeitung soll den aktuellen Workflow-Schritt erkennen lassen.

Beispiel:

`Workflow-Phase: ANALYSE`

Nach Abschluss der Analyse:

`Workflow-Phase: IMPLEMENTIERUNGSPLAN`

Danach wird der Implementierungsplan angezeigt.

Anschließend wartet der Agent auf ausdrückliche Zustimmung.

Nach Zustimmung:

`Workflow-Phase: IMPLEMENTIERUNG`

Nach erfolgreicher Implementierung:

`Workflow-Phase: REVIEW`

Danach:

`Workflow-Phase: ABSCHLUSS`

Der Agent soll den aktuellen Workflow-Schritt nicht überspringen oder nur implizit durchführen.



# Änderungen an bestehenden fachlichen Definitionen

Wenn festgestellt wird, dass eine bestehende fachliche Definition falsch,
unvollständig oder nicht mehr gewünscht ist, handelt es sich nicht um einen
normalen Bugfix.

Der Agent darf in diesem Fall nicht direkt den bestehenden Code ändern.

Zuerst muss analysiert werden:

- welche Definition falsch ist
- warum sie falsch ist
- welche Dokumente betroffen sind
- welche Domain-Objekte betroffen sind
- welche Business Rules betroffen sind
- welche Datenbankstrukturen betroffen sind
- welche Architektur betroffen ist
- welche bestehenden Tickets betroffen sind
- welche Implementierungen betroffen sind
- welche Tests betroffen sind

Anschließend wird ein Änderungsplan erstellt.

Der Änderungsplan muss mindestens enthalten:

- bisherige Definition
- neue Definition
- Begründung der Änderung
- betroffene Dokumentation
- betroffene Implementierung
- betroffene Tests
- Auswirkungen auf bestehende Tickets
- mögliche Migrationen oder Datenbankänderungen
- mögliche Risiken

Vor Änderungen an der fachlichen Definition muss der Plan freigegeben werden.

Nach Freigabe wird zuerst die Dokumentation aktualisiert.

Erst wenn die neue fachliche Definition feststeht, darf die bestehende
Implementierung an diese Definition angepasst werden.

Die anschließende Implementierung erfolgt nach dem normalen Ticket-Workflow.

Die ursprüngliche Definition darf nicht stillschweigend durch Codeänderungen
überschrieben werden.