# Sprint 1: [Sprint-Name, z. B. Grundlagen & Berechtigungen]

- **Status:** In Arbeit *(Offen | In Arbeit | Abgeschlossen)*
- **Ziel:** [Kurzes Gesamtziel dieses Sprints]
- **Relevante Dokumente:**
  - `docs/domain-model.md`
  - `docs/business-rules.md`
  - `docs/database-schema.md`
  - `docs/architecture.md`

---

## Ticket-Übersicht

| ID | Titel | Status | Commit |
| :--- | :--- | :--- | :--- |
| T1.3 | Einstellungen für die Mitgliederverwaltung | Abgeschlossen | Ticket-Commit |

---

## T1.3 – Einstellungen für die Mitgliederverwaltung

- **Status:** Abgeschlossen
- **Feature-Spezifikation:** Keine separate Spezifikation vorhanden.
- **Abhängigkeiten:** Bestehende Filament-Mitgliederverwaltung und bestehende Verwaltung von Sparten, Gruppen und Mitgliedschaftstypen.

### Beschreibung

Die Mitgliederverwaltung erhält eine Einstellungsseite nach dem Vorbild der
Kurseinstellungen. Sie ist über eine Header Action der Filament-Seite
„Mitglieder“ erreichbar und bietet getrennte Bereiche für Sparten, Gruppen und
Mitgliedschaftstypen. Die bestehenden fachlichen Regeln und
Verwaltungsmöglichkeiten bleiben erhalten. Die Filament-Ansicht entsteht
zusätzlich zu den bestehenden Blade-/Livewire-Ansichten.

### Akzeptanzkriterien

- [x] Berechtigte Benutzer können die Einstellungsseite über eine Header Action
  der Mitgliederverwaltung öffnen. Gestaltung und Bedienung orientieren sich
  an den bestehenden Kurseinstellungen.
- [x] Die Einstellungsseite bietet getrennte, auf Deutsch bezeichnete Bereiche
  für Sparten, Gruppen und Mitgliedschaftstypen.
- [x] Sparten können angezeigt, angelegt und bearbeitet werden, einschließlich
  Name, optionaler Verbands-ID und Mitgliederzuordnung.
- [x] Gruppen können angezeigt, angelegt und bearbeitet werden, einschließlich
  Name und Mitgliederzuordnung. Bei Sparten und Gruppen können Mitglieder für
  die Zuordnung gesucht und bestehende Zuordnungen geändert werden.
- [x] Mitgliedschaftstypen können angezeigt, angelegt und bearbeitet werden.
  Die bisher verwalteten Felder einschließlich Abrechnungsart, -intervall,
  Bedingungen, Aktivstatus und Kennzeichnung als Vereinsmitgliedschaft
  bleiben pflegbar.
- [x] Mitgliedschaftstypen können wie bisher gelöscht werden, sofern sie nicht
  bereits von Mitgliedschaften verwendet werden. Andernfalls wird das Löschen
  verhindert und eine verständliche Meldung angezeigt.
- [x] Eingaben werden anhand der bestehenden fachlichen Regeln und
  Datenbank-Constraints validiert; Fehler und erfolgreiche Änderungen werden
  verständlich auf Deutsch angezeigt.
- [x] Zugriff und Änderungen sind serverseitig anhand der bestehenden
  Berechtigungen abgesichert, auch bei direktem Seitenaufruf und Aktionen.
- [x] Bestehende Daten und Zuordnungen bleiben erhalten; die bestehende
  Mitgliederverwaltung funktioniert weiterhin.
- [x] Die bestehenden Blade-/Livewire-Einstellungsseiten für Sparten, Gruppen
  und Mitgliedschaftstypen bleiben unter ihren bisherigen URLs erreichbar und
  funktionsfähig; es erfolgt keine Weiterleitung auf die Filament-Ansicht.
- [x] Feature-Tests decken Erreichbarkeit, Berechtigungen, die Pflege aller drei
  Bereiche, Validierung, den Löschschutz verwendeter Mitgliedschaftstypen und
  die fortbestehende Erreichbarkeit der bisherigen Seiten ab.

### Referenzen und Abgrenzung

- Vorbild: [Kurseinstellungen](../../app/Filament/Pages/CourseSettings.php)
  und [Kursverwaltung](../../app/Filament/Pages/CourseManagement.php).
- Bestehende Verwaltung: [Sparten](../../resources/views/livewire/member_management/departments/index.blade.php),
  [Gruppen](../../resources/views/livewire/member_management/groups/index.blade.php)
  und [Mitgliedschaftstypen](../../resources/views/livewire/member_management/membership_types/index.blade.php).
- Das Löschen von Sparten und Gruppen ist in den bestehenden Ansichten nicht
  vorgesehen und nicht Bestandteil dieses Tickets.

### Definition of Done

- [x] Implementierungsplan erstellt und freigegeben
- [x] Implementierung gemäß Architektur- und Business-Rules abgeschlossen
- [x] Feature-Tests erstellt und erfolgreich ausgeführt
- [x] Betroffene Dokumentation geprüft und bei Bedarf aktualisiert
- [x] Sprint-Datei aktualisiert und Git-Commit durchgeführt

### Implementierungsdokumentation *(wird vor Abschluss ausgefüllt)*

- **Implementierungsstand:** Implementiert und geprüft.
- **Geänderte / erstellte Dateien:**
  - `app/Filament/Pages/MemberManagement.php`
  - `app/Filament/Pages/MemberSettings.php`
  - `resources/views/filament/pages/member-settings.blade.php`
  - `tests/Feature/FilamentMemberManagementTest.php`
  - `tests/Feature/FilamentMemberSettingsTest.php`
  - `docs/business-rules.md`
  - `docs/sprints/sprint-1.md`
- **Implementierte Funktionalität:** Zusätzliche Filament-Einstellungsseite
  mit Verwaltung von Sparten, Gruppen, Mitgliederzuordnungen und
  Mitgliedschaftstypen; Header Action, Validierung, Berechtigungsprüfung und
  Löschschutz. Bestehende Einstellungsseiten und URLs bleiben erhalten.
- **Tests und Review:** 13 gezielte Feature-Tests mit 192 Assertions sowie
  Pint-Formatprüfung erfolgreich. Ticket, Dokumentation und Schema geprüft;
  keine Datenbankänderung.
- **Relevante Entscheidungen:** Die bestehenden Blade-/Livewire-Ansichten und
  URLs bleiben erhalten; die Filament-Ansicht kommt zusätzlich hinzu. Für
  Zugriff und Pflege gelten `members.manage` und `members.view`. Eine
  zwischenzeitlich vorhandene Änderung wurde auf ausdrückliche Entscheidung
  übernommen: Der Import befindet sich in den Tabellenaktionen und die
  Header Action „Bisherige Ansicht“ entfällt; die bisherige URL bleibt erhalten.
- **Offene Punkte / Abweichungen:** Die bestehende SQLite-Testmigration behält
  einen alten CHECK-Constraint für Mitgliedschaftsintervalle. Die
  Speichertests verwenden daher `monthly` und `null`; `quarterly`,
  `semi_annual` und `annual` sind im dokumentierten MySQL-Schema erlaubt,
  wurden aber nicht gegen dieses Schema ausgeführt. Die Migration wurde nicht
  geändert.

---

## Sprint-Abschluss & Review *(wird am Ende des Sprints ausgefüllt)*

- **Sprint-Ergebnis:**
- **Relevante Architekturentscheidungen:**
- **Offene Punkte / Technische Schulden:**
- **Abhängigkeiten für Sprint 2:**
- **Meilenstein-Tag:** `sprint-1-complete`
