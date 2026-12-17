# Geschäftliche Regeln – Bestandsaufnahme

## Einordnung

Dieser Katalog beschreibt den bei der Analyse vorgefundenen Code, keine
zusätzlich beschlossenen Soll-Regeln. Eine Regel gilt nur im jeweils
genannten Ausführungspfad. Insbesondere sind Formularvalidierung,
Policy-Entscheidung, Serviceprüfung und Datenbank-Constraint nicht
gleichzusetzen. Quellen verlinken auf die Stelle, an der der beschriebene
Pfad implementiert ist; eine Policy allein garantiert nicht, dass alle
Aufrufer sie verwenden. Datenbankspezifika stehen in
[database-schema.md](./database-schema.md), das fachliche Umfeld in
[domain-model.md](./domain-model.md).

`app/Observers` ist im untersuchten Stand nicht vorhanden; relevante
Model-Ereignisse werden bei den jeweiligen Regeln berücksichtigt. Der
Katalog umfasst auch vorhandene, möglicherweise widersprüchliche Regeln;
bekannte Einschränkungen stehen am Ende.

## 1. Regel-Katalog nach Fachbereich

### Mitglieder und Mitgliedschaften

**BR-MIT-01 – Mitgliedschaft erkennen.** `User::isMember()` gibt bereits
beim Vorhandensein eines verknüpften `Member` true zurück; `left_at` und
`deceased_at` werden dabei nicht geprüft.
Quelle: [User](../app/Models/User.php).

**BR-MIT-02 – Zuordnung eines bestehenden Mitglieds.** Die
Filament-Benutzerdetails ordnen nur ein Mitglied ohne `user_id` einem
Benutzer ohne bestehendes Mitglied zu; beide Datensätze werden dabei
gesperrt. Die Datenbank beschränkt zusätzlich nichtleere
`members.user_id` auf eindeutige Werte.
Quellen: [UserDetails](../app/Filament/Pages/UserDetails.php),
[Migration](../database/migrations/2026_05_17_120000_add_manager_relation_to_members_table.php).

**BR-MIT-03 – Mitgliedsanfrage.** Die Anfrageabfrage berücksichtigt
Benutzer mit `member_requested = true`, die noch kein Mitglied besitzen.
Beim Zuweisen wird ein noch nicht verknüpftes Mitglied verwendet und die
Anfrage zurückgesetzt; beim Ablehnen wird das Flag zurückgesetzt.
Quellen: [UserService](../app/Services/User/UserService.php),
[UserManagement](../app/Filament/Pages/UserManagement.php).

**BR-MIT-04 – Sicht auf Familienzugehörigkeit.** `Family::members()` und
`Member::families()` liefern nur Zuordnungen mit leerem
`family_member.left_at`; `Family::allMembers()` umfasst auch beendete
Zuordnungen.
Quellen: [Family](../app/Models/Member/Family.php),
[Member](../app/Models/Member/Member.php).

**BR-MIT-05 – Typvorschlag.** `MembershipService` schlägt, sofern erlaubt
und anhand vorhandener Bedingungen geeignet, zuerst einen aktiven
Familientyp vor; andernfalls sucht er einen aktiven Einzeltyp anhand seiner
Altersbedingungen. Das ist ein Vorschlag und keine allgemeine
Altersvalidierung jeder Zuweisung.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-06 – Familienbedingungen.** Bei der Neuzuweisung prüft
`validateMembershipConditions()` für `slug = family` vorhandene
Mindestzahlen für Mitglieder, Erwachsene und Kinder. Erwachsene sind dabei
mindestens 18 Jahre alt; nur Mitglieder mit Geburtsdatum zählen zur
jeweiligen Altersgruppe.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-07 – Einzelmitgliedschaft und Zahler.** Im Pfad zur Neuanlage
lehnt `assignMembership()` bei anderen Typen als `family` mehr als ein
geladenes Mitglied ab und verlangt, dass die Zahler-ID in den übergebenen
Mitglieds-IDs vorkommt. Bereits vorhandene Mitgliedschaften können vorher
zurückgegeben oder zusammengeführt werden.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-08 – Bestehende Mitgliedschaft.** `assignMembership()` sucht für
den Einzeltyp eine aktive bestehende Mitgliedschaft derselben Art und
Person; bei `family` kann eine vorhandene aktive Familienmitgliedschaft mit
überlappenden Personen zusammengeführt werden.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-09 – Konfliktprüfung Vereinsmitgliedschaft.** Bei einer Neuanlage
für einen Typ mit `is_club_membership` prüft der Service aktive
Zuordnungen zu anderen Vereinsmitgliedschaftstypen und lehnt gefundene
Konflikte ab. Beim Familientyp werden zuvor bestimmte andere aktive
Vereinsmitgliedschaften beendet.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-10 – Zahler vorschlagen.** Für eine Auswahl schlägt
`getSuggestedPayer()` die älteste volljährige Person mit Geburtsdatum vor;
gibt es keine, nimmt die Methode das erste Mitglied der Auswahl.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-11 – Ausscheiden.** `endMemberMembership()` versucht den Zahler zu
ersetzen, entfernt das Mitglied aus seinen aktiven
Mitgliedschaftszuordnungen, setzt `left_at` und schreibt `exited` in die
Historie. Beim Entfernen des letzten aktiven Mitglieds wird die
Mitgliedschaft beendet.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-12 – Todesfall und Reaktivierung.** `markMemberDeceased()` setzt
`deceased_at` und `left_at` auf das angegebene Datum und schreibt die Aktion
`deceased`. `reactivateMemberMembership()` lehnt Mitglieder mit
`deceased_at` ab; andernfalls entfernt sie `left_at`, schreibt
`reactivated` und versucht bei fehlender aktiver Mitgliedschaft eine
passende Zuweisung.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-13 – Familienmitgliedschaft nach Entfernung.** Erfüllt eine
Familienmitgliedschaft nach einer Entfernung ihre Bedingungen nicht mehr,
beendet der Service sie; für verbliebene, nicht ausgetretene und nicht
verstorbene Personen ohne andere aktive Zuordnung versucht er eine
Einzelmitgliedschaft zu finden beziehungsweise zuzuweisen.
Quelle: [MembershipService](../app/Services/Member/MembershipService.php).

**BR-MIT-14 – Importabgleich.** Der Mitgliederimport legt neue aktive externe
IDs mit `joined`-Historieneintrag an und übernimmt Austritte bis zum ersten
ausdrücklich leeren Jahr. Bei mehreren Austritten derselben ID wird das neueste
Datum verwendet. Bei `bVerstorben = 1` werden `left_at` und `deceased_at` auf
dieses Datum gesetzt, auch für aktuell gemeldete Mitglieder. Andernfalls haben
aktuell gemeldete Mitglieder Vorrang und ihr `left_at` wird entfernt; ein
vorhandenes `deceased_at` bleibt unverändert. Fehlende ausgetretene Mitglieder
werden ohne Eintrittsdatum angelegt; bereits ausgetretene Mitglieder bleiben
beim Bestandsabgleich erhalten. Andere fehlende Mitglieder werden gelöscht.
Für Austritte und die Wiederaufnahme in die aktuelle Liste werden keine
Statushistorie oder Mitgliedschaftszuordnungen geändert. Dies ist keine
generelle Austrittslogik.
Quelle: [MemberImportService](../app/Services/Member/MemberImportService.php).

**BR-MIT-15 – Mitgliedskonto übernehmen.** Beim Erstellen eines `Member`
übernimmt der Model-Callback, falls kein eigener Account gesetzt ist, den
Account des zugeordneten Benutzers oder ersatzweise des verwaltenden
Benutzers. Beim Erstellen einer `Card` wird entsprechend der Account ihres
Mitglieds übernommen, wenn die Karte noch keinen Account hat.
Quellen: [Member](../app/Models/Member/Member.php),
[Card](../app/Models/Member/Card.php).

**BR-MIT-16 – Filament-Mitgliedereinstellungen.** Zugriff und Pflege
verlangen `members.manage` und `members.view`. Sparten und Gruppen können
mit ihren Mitgliederzuordnungen angelegt und bearbeitet werden; bereits
zugeordnete verstorbene Mitglieder bleiben beim unveränderten Speichern
erhalten. Mitgliedschaftstypen können angelegt und bearbeitet werden;
ein bereits verwendeter Typ kann nicht gelöscht werden. Die bisherigen
Blade-/Livewire-Seiten und ihre Routen bestehen zusätzlich.
Quelle: [MemberSettings](../app/Filament/Pages/MemberSettings.php).

**BR-MIT-17 – Mitglieder-Dateiimport.** Der gesonderte CSV-/XLSX-Import
gleicht Mitglieder über die externe ID anhand der Datenbankkollation ab.
Er meldet doppelte IDs vor der Bestätigung, erhält die Schreibweise
vorhandener IDs und löscht keine in der Datei fehlenden Mitglieder. Weitere
Validierungs-, Zuordnungs- und Bestätigungsregeln stehen in der
[Feature-Spezifikation](features/mitglieder-dateiimport.md).
Quelle: [MemberFileImport](../app/Services/Member/MemberFileImport.php).

### Kurse, Termine und Trainer

**BR-KUR-01 – Kursdaten bei Neuanlage.** `CourseService` verlangt Titel,
`booking_type` (`per_course` oder `per_slot`) und Ort. Optionale Preise
und Mitgliederrabatte müssen nichtnegativ, optionale Kapazitäten mindestens
eins und eine angegebene Trainer-ID in `coaches` vorhanden sein.
Quelle: [CourseService](../app/Services/Course/CourseService.php).

**BR-KUR-02 – Terminvalidierung.** `CourseSlotService::createSlots()`
verlangt mindestens einen Termin mit Datum, Start und Ende im Format
`H:i`; das Ende muss nach dem Start liegen. Preis ist optional und
nichtnegativ, Kapazität optional und mindestens eins, Mindestteilnehmerzahl
erforderlich und mindestens eins.
Quelle: [CourseSlotService](../app/Services/Course/CourseSlotService.php).

**BR-KUR-03 – Terminserie im Filament.** Die Erstellungsmaske erlaubt
tägliche, wöchentliche, zweiwöchentliche und monatliche Wiederholung.
`repeat = 0` erstellt den ersten Termin, jeder weitere Zählschritt einen
zusätzlichen. Zusätzlich werden Kursverwaltungsberechtigung und
`CourseSlotPolicy::create` geprüft.
Quelle: [CourseSlotTable](../app/Filament/Tables/CourseSlotTable.php).

**BR-KUR-04 – Sichtbares Kursangebot.** `CourseService::listCourses()`
wählt Kurse mit mindestens einem aktiven Termin in der Zukunft. Die
Model-Methode `Course::isVisible()` gibt für `per_slot` true zurück; für
`per_course` verlangt sie einen vorhandenen zukünftigen ersten Termin.
Dies sind zwei unterschiedliche Prüfpfade.
Quellen: [CourseService](../app/Services/Course/CourseService.php),
[Course](../app/Models/Course/Course.php).

**BR-KUR-05 – Kapazitätsberechnung.** `CourseSlot::availableSlots()`
zieht die Zahl der zugehörigen Buchungstermine mit Status `booked` von der
Kapazität ab und begrenzt das Ergebnis auf mindestens null.
Quelle: [CourseSlot](../app/Models/Course/CourseSlot.php).

**BR-KUR-06 – Erinnerungen.** Bei `createSlots()` werden für neu erstellte
Termine `info`-Erinnerungen 120 Minuten und
`min_participants_check`-Erinnerungen 1.440 Minuten vor Beginn angelegt,
sofern der jeweilige Erinnerungszeitpunkt nicht bereits vergangen ist.
Quelle: [CourseSlotService](../app/Services/Course/CourseSlotService.php).

**BR-KUR-07 – Trainervergütung.** Der Trainer findet die erste
Vergütungsstufe, deren Mindest- und Höchstteilnehmerzahl die Zahl
einschließen. Die Filament-Maske verlangt je Stufe mindestens einen
Teilnehmer, Maximum mindestens Minimum und nichtnegative Vergütung.
Quellen: [Coach](../app/Models/Coach/Coach.php),
[CourseSettings](../app/Filament/Pages/CourseSettings.php).

**BR-KUR-08 – Monatsabrechnung.** Die Berechnung berücksichtigt aktive
Termine des Trainers im Monat und zählt pro Termin gebuchte Teilnahmen mit
`checked_in_at`; ohne passende Vergütungsstufe wird null verwendet. Der
Persistierungspfad lehnt eine bereits vorhandene Abrechnung desselben
Trainers für Jahr und Monat ab.
Quelle: [CoachService](../app/Services/Coach/CoachService.php).

**BR-KUR-09 – Couponverwaltung.** Die Filament-Anlage verlangt einen
eindeutigen Coupon-Code aus Buchstaben, Ziffern, Bindestrich und
Unterstrich; der Code wird getrimmt und großgeschrieben. Die Maske
beschränkt Prozentwerte auf 0,01 bis 100 und verlangt bei
`buy_x_get_y` positive ganzzahlige Kauf- und Rabattmengen. Ein
angegebenes Ablaufdatum muss nach dem Startdatum liegen.
Quellen: [CourseSettings](../app/Filament/Pages/CourseSettings.php),
[UniqueDiscountCode](../app/Rules/UniqueDiscountCode.php).

### Buchung, Stornierung und Check-in

**BR-BUC-01 – Eingaben zur Buchung.** `CreateBookingAction` akzeptiert
`mollie` oder `wallet` als optionalen Provider. Bei `per_slot` sind
mindestens ein Termin und unterschiedliche ganzzahlige Termin-IDs
erforderlich; ein Coupon-Code darf höchstens 255 Zeichen lang sein.
Quelle: [CreateBookingAction](../app/Actions/CourseBooking/CreateBookingAction.php).

**BR-BUC-02 – Einzeltermine prüfen.** `bookPerSlot()` lädt und sperrt
aktive ausgewählte Termine des betreffenden Kurses. Keine Auswahl oder eine
nicht verfügbare beziehungsweise fremde ID wird abgelehnt.
Quelle: [CourseBookingService](../app/Services/Course/CourseBookingService.php).

**BR-BUC-03 – Kapazität und Doppelbuchung bei Einzelterminen.** Für jeden
ausgewählten Termin zählt der Buchungsservice nur Buchungstermine mit
Status `booked`. Er lehnt bei erreichter Kapazität oder bereits vorhandenem
`booked`-Termin desselben Benutzers ab.
Quelle: [CourseBookingService](../app/Services/Course/CourseBookingService.php).

**BR-BUC-04 – Gesamtkurskapazität.** `bookWholeCourse()` zählt
Kursbuchungen mit Status `paid` oder `partially_refunded` gegen die
Kurskapazität und legt Buchungstermine für aktive Kurstermine an.
Quelle: [CourseBookingService](../app/Services/Course/CourseBookingService.php).

**BR-BUC-05 – Mitgliederrabatt.** Die Buchungspfade ziehen bei einem
Benutzer, für den `isMember()` true liefert, den `member_discount` vom
Kurs- beziehungsweise Terminpreis ab. Der Coupon-Vorbereitungspfad begrenzt
seine Ausgangspreise zusätzlich auf mindestens null.
Quellen: [CourseBookingService](../app/Services/Course/CourseBookingService.php),
[CourseCouponService](../app/Services/Course/CourseCouponService.php).

**BR-BUC-06 – Coupon-Bedingungen.** Der Coupon-Service normalisiert den
Code mit `trim` und Großschreibung, akzeptiert für Kurse nur `fixed`,
`percentage` und `buy_x_get_y`, delegiert Gültigkeits- und Limitprüfungen
an das Rabattpaket und begrenzt den Rabatt auf den Gesamtpreis. Ein Rabatt
von null wird abgelehnt.
Quelle: [CourseCouponService](../app/Services/Course/CourseCouponService.php).

**BR-BUC-06a – Terminbeschränkte Coupons.** Ist ein Coupon auf Kurstermine
beschränkt, müssen bei Einzelterminbuchungen alle ausgewählten und bei
Ganzkursbuchungen alle aktiven, mitgebuchten Kurstermine freigeschaltet sein.
Andernfalls wird der Coupon abgelehnt. Eine leere oder ungültige Bedingung
und eine Buchung ohne prüfbare Termine erfüllen die Bedingung nicht.
Gelöschte freigeschaltete Termine bleiben in der Verwaltung sichtbar; andere
Freigaben behalten ihre Gültigkeit. Coupons ohne Terminbedingung bleiben
unbeschränkt.
Quellen: [CourseSlotCondition](../app/Conditions/CourseSlotCondition.php),
[CourseCouponService](../app/Services/Course/CourseCouponService.php).

**BR-BUC-07 – Couponverteilung.** Bei Einzelterminen verteilt
`CourseCouponService::allocate()` den Rabatt proportional in Cent auf die
Preise; verbleibende Cent werden nach den größten Resten vergeben.
Quelle: [CourseCouponService](../app/Services/Course/CourseCouponService.php).

**BR-BUC-08 – Punkte bei Einzelterminen.** `bookPerSlot()` setzt Punkte nur
bei angeforderter Nutzung, vorhandenem Treuekonto, positivem Punktwert und
ohne Coupon ein; die Zahl wird durch Kontostand und Buchungspreis begrenzt.
Quelle: [CourseBookingService](../app/Services/Course/CourseBookingService.php).

**BR-BUC-09 – Buchung als bezahlt behandeln.** Der Zahlungsprozessor setzt
bei einer Kursbuchung deren Buchungstermine erst dann auf `booked`, wenn
die Summe der `paid`-Zahlungen mindestens dem Buchungsgesamtpreis
entspricht. Anschließend berechnet er den Buchungsstatus neu.
Quelle: [PaymentProcessor](../app/Services/Payments/PaymentProcessor.php).

**BR-BUC-10 – Buchungsstatus ableiten.** `refreshBookingStatus()` setzt
`paid`, wenn kein Buchungstermin `canceled` oder `refunded` ist;
`partially_refunded`, wenn nur ein Teil, und `refunded`, wenn alle
Buchungstermine so markiert sind. Der vorherige Zahlungsstatus wird dabei
nicht geprüft.
Quelle: [CourseBookingService](../app/Services/Course/CourseBookingService.php).

**BR-BUC-11 – Einzelstorno durch Benutzer.** Für Benutzer außerhalb des
`admin`-/`manager`-Vorabzugriffs verlangt `cancelBookingSlot` eine eigene
Buchung, eine andere Buchungsart als `per_course`, einen vorhandenen
zukünftigen Termin, keinen Check-in und eine noch zukünftige
Mindestteilnehmer-Erinnerungsgrenze, sofern eine entsprechende Erinnerung
existiert.
Quelle: [CourseBookingPolicy](../app/Policies/CourseBookingPolicy.php).

**BR-BUC-12 – Gesamte Buchung stornieren.** Für Benutzer außerhalb des
Vorabzugriffs prüft `cancelBooking` den Besitzer und
`CourseBooking::isCancelable()`: Es muss mindestens einen Buchungstermin
geben, `booking_type` muss `per_course` sein, alle Termine müssen `booked`
sein und die Erinnerungsgrenze des ersten Termins muss noch in der Zukunft
liegen.
Quellen: [CourseBookingPolicy](../app/Policies/CourseBookingPolicy.php),
[CourseBooking](../app/Models/Course/CourseBooking.php).

**BR-BUC-13 – Erinnerungsgrenze.** Für einen Termin ist die Grenze
`startDateTime - minutes_before` der ersten
`min_participants_check`-Erinnerung; ohne solche Erinnerung gibt die
Model-Methode true zurück.
Quelle: [CourseSlot](../app/Models/Course/CourseSlot.php).

**BR-BUC-14 – Terminabsage durch Verwaltung.** Die
`CourseSlotPolicy::cancel` erlaubt `admin` unmittelbar. Für andere
Benutzer verlangt sie `courseslots.cancel`, einen aktiven zukünftigen
Termin eines `per_slot`-Kurses und weniger gebuchte Plätze als
`min_participants`.
Quelle: [CourseSlotPolicy](../app/Policies/CourseSlotPolicy.php).

**BR-BUC-15 – Technische Stornierung und Erstattung.** Die
Einzeltermin-Action setzt den Buchungstermin auf `canceled`, berechnet den
Buchungsstatus neu und startet bei positivem Positionspreis einen
asynchronen Erstattungsjob. Die Gesamtbuchungs-Action storniert
`booked`-Positionen und startet bei positivem Gesamtpreis einen
Gesamterstattungsjob.
Quellen: [CancelBookingSlotAction](../app/Actions/CourseBooking/CancelBookingSlotAction.php),
[CancelCourseBookingAction](../app/Actions/CourseBooking/CancelCourseBookingAction.php).

**BR-BUC-16 – Absage durch Verantwortliche.** Die Terminabsage verarbeitet
alle `booked`-Buchungstermine über die technische Einzelstorno-Action,
setzt den Termin auf `canceled` und löst nach Commit das
Absageereignis aus. Bei der Kursabsage werden die Buchungen der
`booked`-Positionen des übergebenen Termins einmalig storniert und alle
aktiven Termine des zugehörigen Kurses auf `canceled` gesetzt.
Quellen: [CancelCourseSlotAction](../app/Actions/Course/CancelCourseSlotAction.php),
[CancelCourseAction](../app/Actions/Course/CancelCourseAction.php).

**BR-BUC-17 – Check-in.** Die Filament-Kursverwaltung prüft Zugriff,
Trainerzuordnung beziehungsweise Kursverwaltungsrecht, die
`checkin`-Policy, einen aktiven Kurstermin, eine `booked`-Position und
eine Buchung mit Status `paid` oder `partially_refunded`. Der Service
setzt `checked_in_at` nur einmal und bucht dabei einen Sportpunkt.
Der Check-in erfolgt in der Terminübersicht über einen QR-Kamera-Dialog
oder manuell bei einem Teilnehmer in den Termindetails. Das Dashboard bietet
berechtigten Benutzern einen direkten Einstieg in denselben QR-Kamera-Dialog;
in der Buchungsdetailansicht wird nur der Check-in-Status angezeigt. Berechtigte
Trainer erhalten Zugriff auf die Termindetails ihrer zugeordneten Kurse,
ohne Zugriff auf die dortigen Abrechnungsdaten. In der Buchungsliste der
Termindetails erscheinen nur Buchungstermine mit `booked` oder `refunded`.
Für den QR-Check-in gelten
dieselben Prüfungen wie für den manuellen Check-in. Akzeptiert werden aktive
Benutzer-Tokens und Tokens aktiver, einem Benutzer zugeordneter Karten.
Quellen: [CourseManagement](../app/Filament/Pages/CourseManagement.php),
[CourseBookingSlotService](../app/Services/Course/CourseBookingSlotService.php).

### Beiträge, Zahlungsverkehr und Bankverbindungen

**BR-FIN-01 – Beitragsperioden.** Der
`MembershipPaymentService::generateRecurringPayments()` verarbeitet
Mitgliedschaften mit `status = active`, ohne `ended_at` und mit
`billing_mode = recurring`; vor dem Erstellen prüft er, ob für die
Mitgliedschaft und denselben Periodenbeginn und -endtermin bereits eine
Forderung existiert.
Quelle: [MembershipPaymentService](../app/Services/Payment/MembershipPaymentService.php).

**BR-FIN-02 – Beitragshöhe und Fälligkeit.** Der Beitragserzeugungspfad
verwendet zunächst `MembershipType.base_amount`; bei einer nicht das ganze
Kalenderjahr umfassenden Jahresperiode berechnet er den Anteil über die
betroffenen Monate. Die Fälligkeit wird auf den 15. des Anfangsmonats der
Periode gesetzt.
Quelle: [MembershipPaymentService](../app/Services/Payment/MembershipPaymentService.php).

**BR-FIN-03 – Standardbankverbindung.** Beim Erstellen oder Aktualisieren
einer Bankverbindung mit gesetztem `is_default` entfernt
`BankAccountService` das Standardkennzeichen von den anderen Verbindungen
dieses Mitglieds. IBAN wird ohne Leerzeichen und großgeschrieben, BIC
großgeschrieben gespeichert; das Model verschlüsselt die betreffenden
Felder `iban`, `bic` und `account_holder`.
Quellen: [BankAccountService](../app/Services/Member/BankAccountService.php),
[BankAccount](../app/Models/Member/BankAccount.php).

**BR-FIN-04 – Widerruf und Löschen einer Bankverbindung.** Der
Bankkonto-Service setzt beim Widerruf `status = revoked` und
`is_default = false`. Das Löschen über diesen Service wird abgelehnt, wenn
Zahlungen auf die Bankverbindung verweisen.
Quelle: [BankAccountService](../app/Services/Member/BankAccountService.php).

**BR-FIN-05 – Zahlungslauf bearbeiten und einreichen.** Ein Zahlungslauf
wird als `draft` erstellt und ist nur in diesem Status bearbeitbar. Er
kann nur mit mindestens einer Zahlung eingereicht werden; beim Einreichen
legt der Service einen Journaleintrag an.
Quellen: [PaymentRun](../app/Models/Payment/PaymentRun.php),
[PaymentRunService](../app/Services/Payment/PaymentRunService.php).

**BR-FIN-06 – Auswahl für Zahlungsläufe.** Beim Hinzufügen wählt der
Service `pending`-Beitragsforderungen, für die keine `pending`-Zahlung in
einem `draft`- oder `submitted`-Lauf existiert; optional gilt eine obere
Fälligkeitsgrenze. Als Bankverbindung wird, falls vorhanden, die
Standardverbindung des Zahlers zugeordnet.
Quelle: [PaymentRunService](../app/Services/Payment/PaymentRunService.php).

**BR-FIN-07 – Zahlungslauf abschließen oder stornieren.** Der
Service akzeptiert den Abschluss nur bei `submitted`; einen
`completed`-Lauf storniert er nicht. Beim Stornieren werden vorhandene
`pending`-Zahlungen auf `cancelled` gesetzt. Die
Schema-Unverträglichkeit der geschriebenen Zahlungsstatus steht unter
Widersprüche.
Quelle: [PaymentRunService](../app/Services/Payment/PaymentRunService.php).

**BR-FIN-08 – Erstattbarer Betrag.** Der
`BookingPaymentRefundService` verteilt eine angeforderte Rückerstattung in
ID-Reihenfolge auf `paid`-Zahlungen. Er berücksichtigt bereits vorhandene
Refunds außer `failed` und `canceled` und wirft einen Fehler, wenn ein
positiver Restbetrag nicht gedeckt werden kann.
Quelle: [BookingPaymentRefundService](../app/Services/Payments/BookingPaymentRefundService.php).

**BR-FIN-09 – Fehler einer unvollständig bezahlten Buchung.** Bei
`failed`, `expired` oder `canceled` gibt der Zahlungsprozessor bei einer
nicht vollständig bezahlten Kursbuchung vorhandene Coupon-Nutzung und
eingelöste Punkte zurück. Für eine neu verarbeitete fehlgeschlagene
Mollie-Zahlung wird zusätzlich ein Wallet-Erstattungsjob eingeplant.
Quelle: [PaymentProcessor](../app/Services/Payments/PaymentProcessor.php).

### Wallet, Gutscheine, Treuepunkte und Shop

**BR-WAL-01 – Systemwallets.** Der `Account`-Model-Callback stellt beim
Erstellen die Wallet-Slugs `sports-voucher` und `loyalty-points` sicher;
`walletBySlug()` erstellt eine noch fehlende Wallet.
Quelle: [Account](../app/Models/Accounting/Account.php).

**BR-WAL-02 – Wallet beim Kurscheckout.** Bei ausgewählter Wallet-Zahlung
muss der Kurs eine erlaubte Wallet vorgeben; eine angegebene Wallet muss
darunter sein. Bei genau einer erlaubten Wallet wird sie automatisch
gewählt, bei mehreren ist die Auswahl erforderlich. Bei positivem Preis
ist ein Account erforderlich; der Wallet-Anteil ist höchstens Guthaben
und Gesamtbetrag, der Rest geht an Mollie.
Quelle: [CreateBookingAction](../app/Actions/CourseBooking/CreateBookingAction.php).

**BR-WAL-03 – Gutschein ausstellen und einlösen.** Der
`VoucherWalletService` verlangt einen positiven Ausstellungsbetrag.
Einlösungen erfordern einen Account mit mindestens einem Benutzer, einen
gültigen, nicht abgelaufenen und noch nicht eingelösten Gutschein, einen
positiven Betrag und den Wallet-Slug `sports-voucher`. Der Wert wird
dieser Wallet gutgeschrieben; der Pfad erlaubt nur eine globale Einlösung.
Quelle: [VoucherWalletService](../app/Services/Wallet/VoucherWalletService.php).

**BR-WAL-08 – Rückerstattete Gutscheinbestellung.** Beim Refund einer
Bestellzahlung lässt `PaymentProcessor::handleRefunded()` die zugehörigen
noch nicht eingelösten Sportgutscheine sofort ablaufen. Bereits eingelöste
oder abgelaufene Gutscheine bleiben im aufgerufenen Service unverändert.
Quellen: [PaymentProcessor](../app/Services/Payments/PaymentProcessor.php),
[VoucherWalletService](../app/Services/Wallet/VoucherWalletService.php).

**BR-WAL-04 – Punktebewegungen.** `LoyaltyPointService::earn()` bucht den
Betrag positiv, `redeem()` prüft den aktuellen Saldo gegen den übergebenen
Betrag und bucht den Absolutwert negativ. `balance_after` wird aus der
Summe der Kontobewegungen berechnet.
Quelle: [LoyaltyPointService](../app/Services/Loyalty/LoyaltyPointService.php).

**BR-WAL-05 – Punkte zurückgeben.** Der
`BookingLoyaltyPointRestorationService` gibt positive eingelöste Punkte nur
zurück, wenn `points_restored` noch nicht gesetzt ist; ein fehlendes
Treuekonto führt dann zu einem Fehler.
Quelle: [BookingLoyaltyPointRestorationService](../app/Services/Loyalty/BookingLoyaltyPointRestorationService.php).

**BR-WAL-06 – Produktcheckout.** `OrderService` akzeptiert nur ein aktives
Produkt, eine Menge von mindestens eins und eine nichtleere Kunden-E-Mail.
Er erstellt eine Bestellung und Position sowie eine `pending`-Zahlung;
der Gesamtbetrag ist das auf zwei Dezimalstellen gerundete Produkt aus
Stückpreis und Menge.
Quelle: [OrderService](../app/Services/Shop/OrderService.php).

**BR-WAL-07 – Gutscheinbestellung erfüllen.** Für
`sports_voucher`-Positionen ohne bereits gespeicherte Gutscheine erzeugt
der Erfüllungsservice je Einheit einen Gutschein über den Stückpreis mit
Ablauf am 31. Dezember des dritten Folgejahres. Eine bereits in
`voucher_mail_sent_at` vermerkte Versandmail wird nicht erneut versendet.
Quelle: [OrderFulfillmentService](../app/Services/Shop/OrderFulfillmentService.php).

### Rollen, Zugriff und Sichtbarkeit

**BR-ROL-01 – Adminpanel.** `User::canAccessPanel()` erlaubt das Panel
`admin` bei passender Kombination aus Benutzerverwaltungs- oder
Mitgliederverwaltungsrechten, `courses.manage` oder vorhandenem
Trainerprofil.
Quelle: [User](../app/Models/User.php).

**BR-ROL-02 – Rollenbestand laut Seeder.** Der Seeder legt `admin`,
`manager`, `course_manager`, `member_manager` an und synchronisiert
`admin` und `manager` auf alle im Seeder angelegten Berechtigungen.
Zuweisungen in der tatsächlichen Datenbank können davon abweichen.
Quelle: [RoleSeeder](../database/seeders/RoleSeeder.php).

**BR-ROL-03 – Rollenänderung in Filament.** Die Benutzer-Detailaktion
verlangt `users.manage` und `users.view`. Nur `admin` kann die Rolle
`admin` verändern; `admin` oder `manager` können `manager` verändern.
Für andere Bearbeitende bleiben bereits vorhandene geschützte Rollen des
Zielbenutzers erhalten.
Quelle: [UserDetails](../app/Filament/Pages/UserDetails.php).

**BR-ROL-04 – Mitgliedersicht.** `MemberService::getMembers()` zeigt mit
`members.view` alle Mitglieder; mit ausschließlich `members.view.own`
beschränkt er auf den verknüpften oder verwaltenden Benutzer. Ohne die
Rechte liefert er eine leere Abfrage.
Quelle: [MemberService](../app/Services/Member/MemberService.php).

**BR-ROL-05 – Kurslöschung laut Policy.** Außer für den unmittelbaren
`admin`-Vorabzugriff verlangt `CoursePolicy::delete` die Berechtigung
`courses.delete` und lehnt das Löschen ab, wenn mindestens ein Termin
gebuchte Positionen hat.
Quelle: [CoursePolicy](../app/Policies/CoursePolicy.php).

**BR-ROL-06 – Terminerstellung und -löschung laut Policy.**
`CourseSlotPolicy::create` erlaubt die Rollen `admin` und `manager`;
`delete` gibt für alle Benutzer false zurück.
Quelle: [CourseSlotPolicy](../app/Policies/CourseSlotPolicy.php).

**BR-ROL-07 – Kursverwaltung für Trainer.** Die Filament-Seite ist mit
`courses.manage` oder Trainerprofil zugänglich. Ohne `courses.manage`
schränkt `scopeAccessibleCourses()` auf Kurse ein, deren Trainer dem
angemeldeten Benutzer zugeordnet ist.
Quelle: [CourseManagement](../app/Filament/Pages/CourseManagement.php).

**BR-ROL-07a – Nächster Kurstermin im Dashboard.** Das Dashboard zeigt
Benutzern mit `courses.manage` den allgemein nächsten aktiven Kurstermin,
anderen Benutzern mit Trainerprofil nur den nächsten Termin eines ihnen
zugeordneten Kurses. `courses.manage` hat Vorrang, auch bei vorhandenem
Trainerprofil. Termine ohne Startzeit und abgesagte Termine werden nicht
berücksichtigt. Laufende Termine bleiben bis zu ihrer Endzeit sichtbar;
Termine ohne Endzeit entfallen ab ihrem Beginn. Ohne passenden Termin wird
ein Hinweis angezeigt. Das Widget zeigt die Anzahl der `booked`-Buchungstermine
und die Terminkapazität; ohne Kapazitätsangabe erscheint `–`.
Der Schnellzugriff zum Kamera-Check-in erscheint nur
mit der bestehenden Check-in-Berechtigung und öffnet die Terminaktion der
Kursverwaltung mit ihren unveränderten serverseitigen Prüfungen. Ein weiterer
Schnellzugriff öffnet die bestehenden Termindetails für Kursverantwortliche
oder zugeordnete Trainer mit Check-in-Berechtigung. Die bestehenden
Zugriffsprüfungen und die Einschränkung der Abrechnungsdaten bleiben erhalten.
Quelle: [NextCourseSlot](../app/Filament/Widgets/NextCourseSlot.php).

**BR-ROL-07b – Einsicht in Trainerabrechnungen.** In der Filament-Kursverwaltung
dürfen Benutzer mit Trainerprofil ihre eigenen Monatsabrechnungen einschließlich
Terminpositionen einsehen; ein zusätzliches Recht `courses.coachview` ist dafür
nicht erforderlich. Benutzer mit `courses.manage` sehen alle Abrechnungen,
auch wenn sie selbst ein Trainerprofil haben. Nur sie dürfen Abrechnungsläufe
starten, Abrechnungen neu berechnen oder löschen. Das Dashboard zeigt denselben
Berechtigten die höchstens drei neuesten Abrechnungsmonate entsprechend ihrer
Sichtbarkeit und einen Link zur vollständigen Übersicht. Bei gleichem Monat
entscheidet die absteigende Abrechnungs-ID über die Reihenfolge.

**BR-ROL-08 – Zugangs-Token.** Beim Erstellen eines `CheckinToken` prüft
das Model für eine Karte, dass noch kein Token für sie existiert, und für
einen Benutzer, dass kein aktiver Token existiert. Fehlende Tokenwerte
werden als UUID erzeugt. `User::issueCheckinToken()` kann vorhandene
aktive Tokens widerrufen oder ohne Widerruf eine Doppelanlage ablehnen.
Quellen: [CheckinToken](../app/Models/CheckinToken.php),
[User](../app/Models/User.php).

**BR-ROL-09 – Registrierung.** Der `RegisterRequest` verlangt Name,
eindeutige gültige E-Mail, ein mindestens sechs Zeichen langes Passwort und
ein boolesches `member_requested`. Der Fortify-Registrierungspfad besitzt
eine eigene Validierung und weist anschließend die Rolle `user` zu.
Quellen: [RegisterRequest](../app/Http/Requests/Auth/RegisterRequest.php),
[CreateNewUser](../app/Actions/Fortify/CreateNewUser.php).

### Kommunikation und Benachrichtigung

**BR-KOM-01 – Blog-Sichtbarkeit.** `NewsService::paginatePublished()`
zeigt nur Meldungen mit erreichtem `published_at`, `show_in_blog = true`
und aktivem zugeordnetem Nachrichtenbereich; wichtige Meldungen werden
zuerst sortiert.
Quelle: [NewsService](../app/Services/News/NewsService.php).

**BR-KOM-02 – Nachrichtenversand.** Bereits mit `sent_at` markierte
Meldungen werden durch `deliver()` nicht erneut versendet. Bei
`send_mail = false` setzt der Service dennoch `sent_at`. Normale Meldungen
adressieren Benutzer mit `receives_news = true`, wichtige Meldungen
werden diesbezüglich nicht gefiltert.
Quelle: [NewsService](../app/Services/News/NewsService.php).

**BR-KOM-03 – Versandzeitpunkt.** Der Listener plant für noch nicht
versandte Nachrichten einen Job ein und verzögert ihn bei zukünftigem
`published_at` bis zu diesem Zeitpunkt.
Quelle: [ScheduleNewsDelivery](../app/Listeners/ScheduleNewsDelivery.php).

**BR-KOM-04 – Terminbenachrichtigungen.** Die Listener für
Terminverschiebungen berücksichtigen Buchungstermine mit `booked`; die
Listener für Terminabsagen berücksichtigen `canceled` oder `refunded`.
E-Mail-Versand setzt im jeweiligen Listener einen Benutzer mit E-Mail
voraus; Push-Versand einen Benutzer mit Push-Abonnement.
Quellen: [SendCourseSlotRescheduleMail](../app/Listeners/SendCourseSlotRescheduleMail.php),
[SendCourseSlotRescheduleWebPush](../app/Listeners/SendCourseSlotRescheduleWebPush.php),
[SendCourseSlotCanceledMail](../app/Listeners/SendCourseSlotCanceledMail.php),
[SendCourseSlotCanceledWebPush](../app/Listeners/SendCourseSlotCanceledWebPush.php).

**BR-KOM-05 – Buchungsbestätigung.** Die Listener für die
Buchungsanlage verwenden den Status der neuesten Zahlung oder ersatzweise
`payment_status` und verarbeiten nur `paid`, `open` oder `pending`.
Der Push-Listener verlangt zusätzlich ein vorhandenes Abonnement.
Quellen: [SendCourseBookingCreateMail](../app/Listeners/SendCourseBookingCreateMail.php),
[SendCourseBookingCreateWebPush](../app/Listeners/SendCourseBookingCreateWebPush.php).

## 2. Widersprüche und Lücken

Die folgenden Punkte beschreiben belegte Unterschiede oder fehlende
Absicherungen, keine beschlossenen neuen Regeln.

1. **Rollen und Registrierung:** Der
   [RoleSeeder](../database/seeders/RoleSeeder.php) entfernt `user` und
   `member`, während [CreateNewUser](../app/Actions/Fortify/CreateNewUser.php)
   `user` zuweist. [UserService::register](../app/Services/User/UserService.php)
   weist dagegen keine Rolle zu und erzeugt zusätzlich ein Treuekonto.
2. **Mitgliedsstatus:** `User::isMember()` prüft weder Austritt noch
   Todesfall; damit verwendet der Rabattpfad auch für solche verknüpften
   Datensätze die Mitgliedserkennung.
   Quellen: [User](../app/Models/User.php),
   [CourseBookingService](../app/Services/Course/CourseBookingService.php).
3. **Mitgliedschaftsvalidierung:** Bestehende Einzel- oder
   Familienmitgliedschaften werden in `assignMembership()` vor den
   Prüfungen auf Bedingungen und Zahler zurückgegeben beziehungsweise
   zusammengeführt. Eine allgemeine Durchsetzung dieser Prüfungen für
   jeden Zuweisungspfad ist daher nicht belegt.
   Quelle: [MembershipService](../app/Services/Member/MembershipService.php).
4. **Todesfall:** `markMemberDeceased()` setzt die Datumsfelder und den
   Historieneintrag, entfernt aber nicht selbst aktive
   Mitgliedschafts-Pivots. Ob dies fachlich erwünscht ist, bleibt offen.
   Quelle: [MembershipService](../app/Services/Member/MembershipService.php).
5. **Kurskapazität bei parallelen Buchungen:** Die Gesamtkursprüfung zählt
   nur bereits bezahlte beziehungsweise teilweise erstattete Buchungen;
   der gezeigte Pfad sperrt den Kurs nicht. Beim Einzeltermin zählen nur
   `booked`-Positionen, nicht `pending`. Eine Reservierung aller
   ausstehenden Zahlungen ist damit nicht belegt.
   Quelle: [CourseBookingService](../app/Services/Course/CourseBookingService.php).
6. **Kursaktualisierung:** Die Update-Validierung prüft
   `slots.*.id` gegen `slots`, während das dokumentierte Schema
   `course_slots` verwendet; das Update-Regelwerk enthält zudem kein
   `member_discount`, obwohl die Neuanlage es validiert.
   Quelle: [CourseService](../app/Services/Course/CourseService.php).
7. **Stornierung eines Einzeltermins:** Die Policy prüft Besitzer und
   Eigenschaften des übergebenen Buchungstermins, verifiziert dort aber
   nicht ausdrücklich dessen Zugehörigkeit zur übergebenen Buchung.
   Der Controller übergibt beide separat an die Policy. Ob eine zusätzliche
   Absicherung außerhalb dieses Pfads greift, ist separat zu klären.
   Quellen: [CourseBookingPolicy](../app/Policies/CourseBookingPolicy.php),
   [CourseBookingController](../app/Http/Controllers/Course/CourseBookingController.php).
8. **Stornierbarkeit der Gesamtbuchung:** `CourseBooking::isCancelable()`
   prüft die Erinnerungsgrenze des ersten Termins und alle
   Buchungstermin-Status, nicht aber für jeden Termin dessen Zukunft oder
   Check-in. `admin` und `manager` umgehen die Policy-Prüfung über
   `before`.
   Quellen: [CourseBooking](../app/Models/Course/CourseBooking.php),
   [CourseBookingPolicy](../app/Policies/CourseBookingPolicy.php).
9. **Zahlungsstatus und Refundstatus:** Der
   [PaymentRunService](../app/Services/Payment/PaymentRunService.php)
   schreibt `collected` und `cancelled` auf `Payment`, obwohl das
   dokumentierte Enum nur `open`, `pending`, `paid`, `canceled`,
   `expired`, `failed` enthält. Der ältere
   [BookingRefundService](../app/Services/Bookings/BookingRefundService.php)
   schreibt `processing`, das bei `course_booking_refunds.status` nicht
   zugelassen ist.
10. **Erstattungsanzeige:** Die Buchungs-Neuberechnung berücksichtigt
    `canceled` bereits wie `refunded`. Der Buchungsstatus `refunded`
    beweist deshalb keine abgeschlossene finanzielle Rückerstattung.
    Quelle: [CourseBookingService](../app/Services/Course/CourseBookingService.php).
11. **Beitragsberechnung:** [MembershipType](../app/Models/Member/MembershipType.php)
    multipliziert `base_amount` für Intervalle als Monatsbetrag; der
    [MembershipPaymentService](../app/Services/Payment/MembershipPaymentService.php)
    behandelt ihn im Erzeugungspfad als Abrechnungsbetrag. Welche
    Interpretation fachlich maßgeblich sein soll, ist offen.
12. **Berechtigungen und direkte Services:** Policy-Regeln gelten nicht
    automatisch bei direkten Serviceaufrufen. Beispielsweise löscht
    `CourseService::deleteCourse()` direkt; der Controller autorisiert
    separat. Die `admin`-Vorabfreigabe der Policy umgeht außerdem die
    Prüfung auf gebuchte Termine.
    Quellen: [CourseService](../app/Services/Course/CourseService.php),
    [CoursePolicy](../app/Policies/CoursePolicy.php),
    [CourseController](../app/Http/Controllers/Course/CourseController.php).
13. **Trainerzuordnung:** `Coach::courses()` verwendet eine nicht
    importierte Klasse und `belongsToMany`, während der Kurs
    `coach_id` verwendet. Außerdem ist `coaches.user_id` im
    dokumentierten Schema nicht eindeutig, obwohl `User::coach()`
    `hasOne` ausdrückt.
    Quellen: [Coach](../app/Models/Coach/Coach.php),
    [User](../app/Models/User.php), [database-schema.md](./database-schema.md).
14. **Token-Eindeutigkeit:** Die Prüfungen im
    [CheckinToken-Model](../app/Models/CheckinToken.php) sind
    Anwendungsprüfungen; das Schema erzwingt nicht die beschriebene
    Eindeutigkeit je Besitzer. Bei konkurrierenden Schreibvorgängen ist
    eine entsprechende Datenbankgarantie nicht nachgewiesen.
15. **Trainerabrechnung im Testlauf:** Der
    [Abrechnungsbefehl](../app/Console/Commands/GenerateCoachBilling.php)
    ruft auch bei `dry_run` die Persistierung auf. Ob ein Testlauf
    persistieren soll, ist fachlich ungeklärt.
16. **Mandanten- und Organisationsgrenzen:** Eine getrennte Plattform- und
    Organisationsrollenstruktur ist im untersuchten Schema nicht
    nachgewiesen; `teams` ist deaktiviert. Der
    [CheckinController](../app/Http/Controllers/Course/CheckinController.php)
    referenziert dennoch `organization_id`; dessen beabsichtigte Bedeutung
    und Wirksamkeit sind ungeklärt.
17. **Kursabsage:** Die
    [CancelCourseAction](../app/Actions/Course/CancelCourseAction.php)
    ermittelt zu stornierende Buchungen nur über den übergebenen Termin,
    sagt aber alle aktiven Termine des Kurses ab. Buchungen, die
    ausschließlich andere Termine betreffen, werden in diesem Schritt
    nicht ermittelt.
18. **Unterschiedliche Zugriffsprüfungen:** `CoursePolicy::viewAny()`
    gibt auch ohne `courses.view` true zurück. Der
    [CheckinController](../app/Http/Controllers/Course/CheckinController.php)
    fragt `user_id` an `course_booking_slots` ab, obwohl das
    [Schema](./database-schema.md) diese Spalte dort nicht aufführt.
    Quellen: [CoursePolicy](../app/Policies/CoursePolicy.php),
    [CheckinController](../app/Http/Controllers/Course/CheckinController.php).