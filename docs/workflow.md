# Entwicklungsworkflow

## 1. Zweck

Die Vereinsplattform wird dokumentationsgetrieben entwickelt.

Die Dokumentation bildet die fachliche und technische Grundlage für die Implementierung.

Der Workflow stellt sicher, dass:

- Anforderungen vor der Implementierung geklärt sind
- Architekturentscheidungen nachvollziehbar sind
- Änderungen ticketbezogen erfolgen
- Tests und Reviews durchgeführt werden
- Dokumentation und Code konsistent bleiben
- der Abschluss eines Tickets nachvollziehbar ist

Die verbindlichen Arbeitsregeln für den KI-Agenten befinden sich in:

`.github/copilot-instructions.md`

Dieses Dokument beschreibt den Entwicklungsprozess.

---

# 2. Entwicklungsfluss

Der grundsätzliche Ablauf lautet:

Feature
↓
Dokumentation
↓
Sprint
↓
Ticket
↓
Analyse
↓
Implementierungsplan
↓
Freigabe
↓
Implementierung
↓
Tests
↓
Review
↓
Dokumentationsprüfung
↓
Sprint-Datei aktualisieren
↓
Git-Abschluss
↓
Ticket abgeschlossen

Kein nachgelagerter Schritt darf als erledigt betrachtet werden, wenn ein erforderlicher vorheriger Schritt fehlt.

---

# 3. Feature auswählen

Neue Features werden anhand der Roadmap ausgewählt.

Bei größeren Features wird zunächst eine Feature-Spezifikation erstellt:

`docs/features/<feature>.md`

Vor der Umsetzung wird geprüft, ob das Feature zur Produktvision passt.

---

# 4. Fachliche Prüfung

Vor der Planung der Implementierung werden die betroffenen fachlichen Grundlagen geprüft.

## Domain Model

Prüfen:

- Werden neue Fachobjekte benötigt?
- Ändern sich Beziehungen?
- Ändern sich Verantwortlichkeiten?

Falls erforderlich:

`docs/domain-model.md`

aktualisieren.

## Business Rules

Prüfen:

- Welche Geschäftsregeln sind betroffen?
- Entstehen neue Regeln?
- Ändern sich bestehende Regeln?
- Sind Rollen und Berechtigungen betroffen?

Falls erforderlich:

`docs/business-rules.md`

aktualisieren.

---

# 5. Technische Prüfung

## Database Schema

Prüfen:

- neue Tabellen
- neue Spalten
- Beziehungen
- Foreign Keys
- Constraints
- Indizes
- Integritätsregeln

Falls erforderlich:

`docs/database-schema.md`

aktualisieren.

## Architektur

Prüfen:

- Models
- Services
- Actions
- Policies
- Form Requests
- Enums
- Events
- weitere technische Komponenten

Zusätzlich bei kritischen Änderungen prüfen:

- Transaktionen
- Parallelzugriffe
- Locking
- Retry-Verhalten
- Idempotenz


---

# 6. Sprint und Ticket

Die konkrete Implementierung erfolgt innerhalb eines Sprints.

Für jedes Ticket müssen vorhanden sein:

- eindeutige Ticketbeschreibung
- Akzeptanzkriterien
- Definition of Done
- relevante Abhängigkeiten

Der Agent bearbeitet immer nur das ausgewählte Ticket.

---

# 7. Ticketanalyse

Vor der Implementierung:

1. Sprint-Datei lesen.
2. Ticket lesen.
3. Akzeptanzkriterien prüfen.
4. Feature-Dokumentation lesen.
5. relevante fachliche Dokumentation prüfen.
6. relevante technische Dokumentation prüfen.
7. bestehenden Code analysieren.
8. Abhängigkeiten identifizieren.
9. notwendige Dokumentationsänderungen identifizieren.

Ergebnis ist eine klare Grundlage für den Implementierungsplan.

---

# 8. Implementierungsplan

Vor jeder Implementierung wird ein Implementierungsplan erstellt.

Der Plan beschreibt:

- Ziel
- Vorgehen
- betroffene Dateien
- betroffene Komponenten
- Datenbankänderungen
- Tests
- Dokumentationsänderungen
- Abhängigkeiten
- Risiken
- offene Fragen

Der Implementierungsplan ist die Grundlage für die anschließende Freigabe.

---

# 9. Freigabe

Die Implementierung beginnt erst nach ausdrücklicher Zustimmung zum Implementierungsplan.

Die Freigabe bedeutet:

> Der vorgelegte Implementierungsplan darf umgesetzt werden.

Wenn sich während der Implementierung wesentliche neue Entscheidungen ergeben, muss die Implementierung unterbrochen und die neue Entscheidung geklärt werden.

---

# 10. Implementierung

Die Implementierung erfolgt ticketweise.

Grundsätze:

- nur freigegebenes Ticket bearbeiten
- bestehende Architektur einhalten
- Business Rules einhalten
- Domain Model einhalten
- Database Schema einhalten
- keine zusätzlichen Features implementieren
- keine eigenständigen Architekturentscheidungen treffen

---

# 11. Tests

Für jedes Ticket werden relevante Tests erstellt oder erweitert.

Mindestens:

- Feature Tests

Bei komplexer Businesslogik zusätzlich:

- Unit Tests

Nach der Implementierung müssen die relevanten Tests erfolgreich ausgeführt werden.

---

# 12. Review

Nach der Implementierung erfolgt ein Review gegen:

- Ticket
- Akzeptanzkriterien
- Definition of Done
- Domain Model
- Business Rules
- Database Schema
- Architektur
- Feature-Dokumentation

Dabei wird geprüft:

- wurde das Ticket vollständig umgesetzt?
- wurden unerlaubte Änderungen vorgenommen?
- gibt es Seiteneffekte?
- sind Tests vorhanden?
- sind Tests erfolgreich?
- ist die Dokumentation noch korrekt?

---

# 13. Dokumentationsprüfung

Nach erfolgreicher Implementierung wird geprüft, ob der tatsächliche Implementierungsstand noch der Dokumentation entspricht.

Betroffene Dokumente können sein:

- `domain-model.md`
- `business-rules.md`
- `database-schema.md`
- `docs/features/*.md`

Nur tatsächlich betroffene Dokumente werden geändert.

---

# 14. Sprint-Datei aktualisieren

Vor dem Abschluss des Tickets wird die Sprint-Datei aktualisiert.

Dokumentiert werden:

- Ticketstatus
- aktueller Implementierungsstand
- geänderte Dateien
- implementierte Funktionalität
- relevante Entscheidungen
- offene Punkte
- Abweichungen

Die Sprint-Datei bildet anschließend den tatsächlichen Implementierungsstand ab.

---

# 15. Git-Abschluss

Git ist Bestandteil des Ticket-Abschlusses.

Nach erfolgreichem Review und Aktualisierung der Sprint-Datei:

1. Git-Status prüfen.
2. Änderungen prüfen.
3. Nur relevante Änderungen berücksichtigen.
4. Commit vorbereiten.
5. Aussagekräftige Commit-Nachricht verwenden.
6. Commit durchführen.
7. Commit-Ergebnis prüfen.

Push und Pull Request erfolgen erst nach manueller Prüfung.

---

# 16. Definition of Done

Ein Ticket ist abgeschlossen, wenn:

- Implementierung abgeschlossen ist
- Akzeptanzkriterien erfüllt sind
- Tests erfolgreich sind
- Review abgeschlossen ist
- Dokumentation geprüft wurde
- Sprint-Datei aktualisiert wurde
- Implementierungsstand dokumentiert wurde
- offene Punkte dokumentiert wurden
- Git-Abschluss durchgeführt wurde

---

# 17. Sprint-Abschluss

Nach Abschluss aller Tickets eines Sprints erfolgt ein Sprint Review.

## Voraussetzungen

Ein Sprint darf erst abgeschlossen werden, wenn:

- alle Sprint-Tickets abgeschlossen sind
- alle Definition-of-Done-Kriterien erfüllt sind
- relevante Tests erfolgreich sind
- Sprint- und Implementierungsdokumentation aktuell ist
- alle Ticket-Commits vorhanden sind

## Sprint Review

Prüfen:

- Sind alle geplanten Tickets umgesetzt?
- Entspricht die Implementierung der Architektur?
- Stimmen Code und Dokumentation überein?
- Gibt es technische Schulden?
- Gibt es offene Entscheidungen?
- Gibt es Abhängigkeiten für kommende Sprints?

## Sprint-Dokumentation

Nach erfolgreichem Review:

- Sprintstatus auf abgeschlossen setzen
- Sprint-Ergebnis dokumentieren
- offene Punkte dokumentieren
- relevante Architekturentscheidungen dokumentieren
- Abhängigkeiten für kommende Sprints dokumentieren

## Git

Nach dem Sprint-Abschluss:

- Änderungen prüfen
- Sprint-Abschluss committen
- optional Git-Tag für den Meilenstein erstellen

Beispiel:

`sprint-1-foundation-complete`