# Hotfix-Log (Dringende Bugfixes)

Diese Datei dokumentiert akute Bugfixes außerhalb regulärer Sprints.

## Verbindliche Regeln für den Agenten bei Hotfixes
1. **Ursache & Doku prüfen:** Prüfe vor dem Fix, ob es sich um einen echten Bug (Code weicht von `domain-model.md` / `business-rules.md` / `database-schema.md` ab) oder eine fehlerhafte fachliche Definition handelt.
2. **Kein Scope-Creep:** Behebe ausschließlich den gemeldeten Fehler.
3. **Regressionstest Pflicht:** Erstelle oder erweitere mindestens einen Feature- oder Unit-Test, der den Bug reproduziert und absichert.
4. **Doku & Abschluss:** Aktualisiere betroffene Dokumente unter `docs/`, trage das Ergebnis hier ein und erstelle einen eigenen Commit (`Fix H1.x ...`).

---

## Übersicht

| ID | Datum | Kurztitel | Status | Commit |
| :--- | :--- | :--- | :--- | :--- |
| H1.1 | YYYY-MM-DD | [Kurztitel] | Offen | - |

---

## H1.1 – [Kurztitel des Bugs]

- **Status:** Offen *(Offen | In Arbeit | Abgeschlossen)*
- **Gemeldet am:** YYYY-MM-DD

### Fehlerbeschreibung
- **Ist-Zustand (Symptom):** [Was passiert aktuell?]
- **Soll-Zustand:** [Was müsste laut Business Rules / Erwartung passieren?]
- **Betroffener Bereich:** [z. B. Kursbuchung / Filament Resource / Policy]

### Abschlussdokumentation *(wird vom Agenten ausgefüllt)*
- **Ursache:** 
- **Geänderte Dateien:** 
- **Regressionstest:** 
- **Dokumentation aktualisiert:** Nein *(oder betroffene Datei nennen)*