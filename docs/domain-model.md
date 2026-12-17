# Domänenmodell – Bestandsaufnahme

## 1. Domänenübersicht

Diese Bestandsaufnahme beschreibt den vorgefundenen Code und das in
[database-schema.md](./database-schema.md) dokumentierte Datenbankschema.
Sie ist keine neue fachliche Vorgabe. Ein Datenbank-Constraint, eine
Serviceprüfung und eine lediglich im Model ausgedrückte Beziehung sind
unterschiedliche Arten der Absicherung.

| Bereich | Vorhandene fachliche Konzepte |
|---|---|
| Verein und Mitglieder | `Member`, `Membership`, `MembershipType`, `Family`, `Department`, `MemberGroup`, Statushistorie |
| Benutzer und Zugang | `User`, `Account`, Rollen und Berechtigungen, `Card` und `CheckinToken` |
| Kursangebot | `Course`, `CourseSlot`, `Coach`, Sportarten, Ausstattung und Erinnerungen |
| Buchung und Check-in | `CourseBooking`, `CourseBookingSlot`, Stornierung und Rückerstattung |
| Finanzen | Mitgliedsbeiträge, `Payment`, `PaymentRun`, `JournalEntry`, Bankverbindungen und Trainerabrechnungen |
| Guthaben und Verkauf | Wallets, Treuepunkte, Gutscheine, Rabatt-Coupons, Produkte und Bestellungen |
| Kommunikation | `NewsArea`, `NewsItem`, E-Mail und Push-Benachrichtigungen |

Ein eigenständiges Projekt-Model für einen Verein oder eine Organisation ist
nicht vorhanden; ein mehrmandantenfähiges Organisationsmodell lässt sich aus
den untersuchten Strukturen nicht ableiten. `Department` bezeichnet eine
Abteilung, nicht nachgewiesen eine eigenständige Organisation. Die folgenden
Gruppierungen erleichtern die Orientierung; formale DDD-Aggregatgrenzen sind
im Code nicht ausdrücklich festgelegt.

## 2. Kern-Entitäten und fachliche Zusammenhänge

Kardinalitäten beziehen sich auf das dokumentierte Schema und werden bei
abweichenden Model-Annahmen gesondert erläutert. `0..1` bedeutet optional;
`n:m` bedeutet eine Zuordnung über eine Zwischentabelle.

### Benutzer, Mitglieder und Struktur

**`User` – Benutzerkonto.** Identität zur Anmeldung mit `name`, `email`,
Passwort und Benachrichtigungseinstellungen. Ein Benutzer kann über `user_id`
mit höchstens einem `Member` verbunden sein und über `managed_by_user_id`
mehrere Mitglieder verwalten. Er kann einem `Account` und einem
`LoyaltyAccount` zugeordnet sein. `isMember()` prüft, ob ein verknüpftes
`Member` existiert, nicht dessen Austritts- oder Todesdatum; `isCoach()` prüft
die Existenz eines Trainerprofils.
Quelle: [User](../app/Models/User.php).

**`Member` – Person im Mitgliederbestand.** Wesentliche Attribute sind Name,
Geburtsdatum, Eintrittsdatum, `external_id`, Adresse, `gender`, `left_at` und
`deceased_at`. `external_id` ist eindeutig; `user_id` ist optional und für
nichtleere Werte eindeutig. Ein Mitglied hat optional einen verwaltenden
Benutzer und einen `Account`, mehrere Karten, Bankverbindungen und
Historieneinträge. Zu Familien, Gruppen, Abteilungen und Mitgliedschaften
bestehen jeweils n:m-Beziehungen. Der Mitgliedsstatus wird unter anderem aus
Datumsfeldern abgeleitet und ist nicht identisch mit `Membership.status`.
Der Import ergänzt aktive externe Mitglieder mit `joined`-Historieneintrag
und übernimmt historische Austritte ohne Eintrittsdatum für neu angelegte
Mitglieder. Aktuelle Mitglieder haben Vorrang, außer wenn der neueste
Austrittsdatensatz die Person als verstorben kennzeichnet: Dann setzt der
Import Austritts- und Sterbedatum auf denselben Wert. Bereits ausgetretene
Mitglieder bleiben beim Bestandsabgleich erhalten; andere fehlende Mitglieder
werden gelöscht. Das ist ein konkreter Importpfad, keine allgemeine
Austrittsregel.
Ein separater Dateiimport gleicht Mitglieder über ihre externe ID ab und
löscht keine Mitglieder, die in der Datei fehlen.
Quellen: [Member](../app/Models/Member/Member.php),
[MembershipService](../app/Services/Member/MembershipService.php),
[MemberImportService](../app/Services/Member/MemberImportService.php),
[MemberFileImport](../app/Services/Member/MemberFileImport.php).

**`Department` und `MemberGroup` – Zuordnungen.** Sie bündeln Mitglieder
jeweils n:m über `department_member` bzw. `member_group_member`. Die Bedeutung
einer Gruppe oder Abteilung als Berechtigungs- oder Organisationsgrenze ist
nicht im Modell nachgewiesen.
Quellen: [Department](../app/Models/Member/Department.php),
[MemberGroup](../app/Models/Member/MemberGroup.php).

**`Family` – Familienzuordnung.** Eine Familie umfasst mehrere Mitglieder;
ein Mitglied kann mehreren Familien zugeordnet sein. `family_member` enthält
`joined_at` und `left_at`; `Family::members()` und `Member::families()`
berücksichtigen nur Zuordnungen ohne `left_at`, `Family::allMembers()` auch
beendete. Eine Familie ist nicht selbst die Mitgliedschaft.
Quelle: [Family](../app/Models/Member/Family.php).

**`MembershipType` und `Membership` – Mitgliedschaftsart und konkrete
Mitgliedschaft.** `MembershipType` beschreibt unter anderem `slug`,
`base_amount`, `billing_mode`, `billing_interval`, `conditions`,
`is_club_membership` und `active`; eine Art kann viele Mitgliedschaften
haben. `Membership` trägt `started_at`, `ended_at`, `status`,
`payer_member_id` und `calculated_amount`. Sie verbindet n:m Mitglieder über
`membership_member` mit `role`, `amount_override`, `joined_at`, `left_at`.
Der Zahler ist ein `Member`; eine Mitgliedschaft kann viele
`MembershipPayment`-Forderungen haben.

Bei einer neuen Zuweisung prüft `MembershipService` unter anderem, dass bei
einer Nicht-Familienart nicht mehr als eine Person übergeben wird und der
Zahler zu den übergebenen IDs gehört. Für `family` werden vorhandene
`conditions` auf Mindestzahlen geprüft. Der Service sucht bei bestimmten
Duplikaten zunächst eine bestehende Mitgliedschaft und kann Familien
zusammenführen; die Prüfungen sind deshalb keine allgemeine
Datenbankgarantie. Vereinsmitgliedschaftskonflikte werden im zugehörigen
Servicepfad geprüft. `MembershipType::total_price` multipliziert den
`base_amount` abhängig vom Intervall; die Beitragserzeugung verwendet ihn
anders – siehe offene Punkte.
Quellen: [Membership](../app/Models/Member/Membership.php),
[MembershipType](../app/Models/Member/MembershipType.php),
[MembershipService](../app/Services/Member/MembershipService.php).

**`MemberStatusHistory` – Ereignishistorie.** Einem Mitglied sind mehrere
Einträge mit `action` und `action_date` zugeordnet. Sie dokumentieren
`joined`, `exited`, `reactivated` und `deceased`; sie ersetzen nicht die
Datumsfelder am `Member`.
Quelle: [MemberStatusHistory](../app/Models/Member/MemberStatusHistory.php).

**`Account`, `Card` und `CheckinToken`.** `Account` ist ein zentrales Konto
für die Verknüpfung von Benutzern, Mitgliedern, Karten und Bestellungen sowie
für Wallets und Gutscheine; es ist keine nachgewiesene Vereinsorganisation.
Ein Account kann mehrere dieser Objekte haben. Eine `Card` gehört optional zu
einem Mitglied, einem Account und einem Treuekonto. `CheckinToken` ist über
`tokenable_type`/`tokenable_id` polymorph mit `User` oder `Card` verbunden.
Der Code erzeugt für neue Benutzer und Karten Tokens und prüft beim Anlegen
höchstens einen aktiven Benutzer-Token beziehungsweise einen Karten-Token;
die Datenbank erzwingt diese Besitzerregeln nicht als Unique-Constraint.
`AppleWalletDevice` speichert Geräte- und Passidentifikatoren für die
Apple-Wallet-Anbindung; das Model definiert keine direkte Eloquent-Beziehung
zu einem Benutzer.
Quellen: [Account](../app/Models/Accounting/Account.php),
[Card](../app/Models/Member/Card.php), [CheckinToken](../app/Models/CheckinToken.php),
[AppleWalletDevice](../app/Models/AppleWalletDevice.php).

### Kursangebot und Buchung

**`Coach` – Trainerprofil.** Enthält unter anderem `name`, `active` und einen
optionalen `user_id`. Ein Trainer hat mehrere Vergütungsstufen und
Monatsabrechnungen. `Course.coach_id` verweist optional auf einen Trainer:
Ein Trainer kann darüber mehrere Kurse betreuen, ein Kurs hat höchstens einen
Trainer. Die Gegenbeziehung `Coach::courses()` ist davon abweichend
implementiert und derzeit nicht auflösbar; siehe offene Punkte.
Quelle: [Coach](../app/Models/Coach/Coach.php).

**`Course` – Kursangebot.** Attribute umfassen `title`, Beschreibung,
`booking_type`, Preis, Kapazität, Ort, Adresse, `member_discount`,
Schwierigkeitsgrad und erlaubte Wallet-Slugs. Ein Kurs hat mehrere Termine und
Buchungen sowie n:m Sportarten (`SportType`) und Ausstattungsgegenstände
(`EquipmentItem`). `per_course` bucht den ganzen Kurs, `per_slot` einzelne
Termine. `Course::isVisible()` behandelt Einzeltermin-Kurse anders als
Gesamtkurse und verlangt bei letzteren einen zukünftigen ersten Termin.
Quellen: [Course](../app/Models/Course/Course.php),
[CourseBookingService](../app/Services/Course/CourseBookingService.php).

**`CourseSlot` und `CourseSlotReminder` – Termin und Erinnerung.** Ein
Termin gehört zu einem Kurs und hat Datum, Zeiten, Preis, Kapazität,
Mindestteilnehmerzahl und `status`. Er hat mehrere Buchungstermine und
Erinnerungen. Freie Plätze werden aus der Kapazität und Buchungsterminen mit
`status = booked` berechnet. Die
`min_participants_check`-Erinnerung bestimmt im Model eine zeitliche
Stornierungsgrenze; ohne solche Erinnerung entfällt diese Einschränkung.
Die Stornierungs-Policy berücksichtigt zusätzlich Rolle, Buchungsart,
Zeitpunkt und Mindestteilnehmerzahl.
Quellen: [CourseSlot](../app/Models/Course/CourseSlot.php),
[CourseSlotPolicy](../app/Policies/CourseSlotPolicy.php).

**`CourseBooking` und `CourseBookingSlot` – Buchung und gebuchter Termin.**
Eine Buchung verweist optional auf Benutzer und Kurs und enthält Preis,
`booking_type`, Buchungs- und älteren Zahlungsstatus, eingelöste Punkte sowie
Coupon-Snapshots. Sie hat mehrere Buchungstermine und polymorphe Zahlungen;
ein Buchungstermin verweist auf genau eine Buchung und einen Kurstermin.
Das Paar (`course_booking_id`, `course_slot_id`) ist eindeutig.

Im Einzeltermin-Pfad prüft der Service, dass die ausgewählten Termine zum
Kurs gehören, aktiv und nicht ausgebucht sind und der Benutzer nicht bereits
einen entsprechenden `booked`-Termin hat. Der Gesamtkurs-Pfad prüft die
Kurskapazität und legt Buchungstermine für aktive Termine an. Der Check-in
setzt `checked_in_at`; wiederholter Check-in bleibt im Service ohne erneute
Punktebuchung. Buchungs-, Termin- und Zahlungsstatus sind getrennt.
Quellen: [CourseBookingService](../app/Services/Course/CourseBookingService.php),
[CourseBookingSlotService](../app/Services/Course/CourseBookingSlotService.php).

### Finanzen, Guthaben und Shop

**`MembershipPayment` – Beitragsforderung.** Sie gehört zu einer
Mitgliedschaft und beschreibt Zeitraum, Fälligkeit, Betrag und Status.
Mehrere `Payment`-Datensätze können polymorph darauf verweisen. Der
Beitragsservice erzeugt für aktive, nicht beendete wiederkehrende
Mitgliedschaften periodenbezogene Forderungen und prüft, ob dieselbe Periode
bereits existiert.
Quelle: [MembershipPaymentService](../app/Services/Payment/MembershipPaymentService.php).

**`BankAccount` – Bankverbindung und Mandat.** Gehört zu einem Mitglied und
kann von mehreren `Payment`-Datensätzen referenziert werden. `iban`, `bic`
und `account_holder` sind im Model verschlüsselt; Mandatsreferenz,
Unterschriftsdatum, `is_default` und `status` sind weitere Merkmale. Der
Service setzt beim Festlegen einer Standardverbindung andere Standardflags
des Mitglieds zurück; ein Konto mit zugeordneten Zahlungen wird über diesen
Service nicht gelöscht.
Quelle: [BankAccountService](../app/Services/Member/BankAccountService.php).

**`Payment` und `Refund` – Zahlung und Rückerstattung.** Eine Zahlung trägt
Betrag, Währung, Methode, Provider, Status und optionale Referenzen auf
Bankkonto und Zahlungslauf. Ihre Quelle ist polymorph, unter anderem
`CourseBooking`, `MembershipPayment` oder `Order`. Eine Zahlung hat mehrere
`Refund`-Datensätze; ein Refund gehört zu einer Zahlung und enthält Betrag,
Währung, Provider-ID und Status. Rückerstattungen für Kursbuchungen werden
auf bezahlte Zahlungen verteilt und dürfen im Service den jeweils noch
erstattbaren Betrag nicht überschreiten. Daneben existiert das ältere,
buchungsbezogene `CourseBookingRefund`; beide Datensätze sind nicht
gleichzusetzen.
Quellen: [Payment](../app/Models/Payment/Payment.php),
[Refund](../app/Models/Payment/Refund.php),
[BookingPaymentRefundService](../app/Services/Payments/BookingPaymentRefundService.php).

**`PaymentRun` und `JournalEntry` – Zahlungslauf und Journaleintrag.** Ein
Zahlungslauf hat Referenz, Ausführungsdatum, Status, Summen und mehrere
Zahlungen. Der Service legt ihn als Entwurf an, nimmt offene
Beitragsforderungen auf und erstellt beim Einreichen einen Journaleintrag.
Die Model-Beziehung zum Journaleintrag verwendet die textuelle `reference`
und `entry_type`, keinen Fremdschlüssel; die behauptete 1:1-Beziehung ist
nicht durch einen eindeutigen Index abgesichert.
Quelle: [PaymentRunService](../app/Services/Payment/PaymentRunService.php).

**`CoachCompensationTier`, `CoachMonthlyBilling` und
`CoachMonthlyBillingItem`.** Eine Vergütungsstufe ordnet einem Trainer für
einen Teilnehmerbereich eine Vergütung zu. Eine Monatsabrechnung gehört zu
einem Trainer und enthält Zeitraum, Summen, Versandstatus und mehrere
Positions-Snapshots. Das Schema erzwingt höchstens eine Abrechnung je
(`coach_id`, `year`, `month`). Für die Berechnung zählt `CoachService`
aktive Termine und dort gebuchte, eingecheckte Teilnahmen.
Quelle: [CoachService](../app/Services/Coach/CoachService.php).

**`LoyaltyAccount` und `LoyaltyPointTransaction` – Treuekonto und
Punktebewegungen.** Ein Treuekonto hat mehrere Transaktionen und Karten;
Benutzer können darauf verweisen. Eine Transaktion dokumentiert signierte
Punkte, Typ, Herkunft, optional eine polymorphe Quelle und `balance_after`.
Der Kontostand ergibt sich aus der Summe der Punkte. Der Check-in-Service
vergibt einen Sportpunkt; bei Einzelterminbuchungen können Punkte verwendet
werden, sofern kein Coupon verwendet wird. Die Rückbuchung verwendet
`points_restored` als Schutz vor erneuter Rückbuchung.
Quellen: [LoyaltyAccount](../app/Models/Loyalty/LoyaltyAccount.php),
[LoyaltyPointService](../app/Services/Loyalty/LoyaltyPointService.php),
[BookingLoyaltyPointRestorationService](../app/Services/Loyalty/BookingLoyaltyPointRestorationService.php).

**Wallet, Gutschein und Coupon.** Ein `Account` besitzt paketbasierte Wallets;
beim Anlegen werden `sports-voucher` und `loyalty-points` vorgesehen.
Wallet-Guthaben kann bei dafür zugelassenen Kursen zusammen mit einer
externen Restzahlung verwendet werden. `Voucher` ist ein Gutschein mit Code,
Daten und Ablaufdatum; über `account_voucher` wird eine Einlösung einem
Account zugeordnet. Der Service behandelt einen Gutschein als global einmal
einlösbar; das Schema sichert `voucher_id` in dieser Zuordnung eindeutig ab.
`Discount` und `DiscountUsage` bilden davon getrennt Rabatt-Coupons ab.
Bei Kursbuchungen akzeptiert der Coupon-Service `fixed`, `percentage` und
`buy_x_get_y`; der Zahlungsprozessor gibt eine Einlösung bei nicht vollständig
bezahlter Buchung und den Zahlungszuständen `failed`, `expired` oder
`canceled` wieder frei. Eine allgemeine Freigabe bei jeder
Buchungsstornierung ist damit nicht belegt.
Ein Coupon kann über eine gespeicherte Condition auf `CourseSlot`-IDs
beschränkt sein; alle gebuchten Termine müssen dann freigeschaltet sein.
Die gespeicherten IDs bilden keine Datenbank-Fremdschlüssel.
Quellen: [Account](../app/Models/Accounting/Account.php),
[VoucherWalletService](../app/Services/Wallet/VoucherWalletService.php),
[CourseCouponService](../app/Services/Course/CourseCouponService.php).

**`Product`, `Order`, `OrderItem` – Produkt und Bestellung.** Ein Produkt
hat unter anderem Typ, Name, Preis, Währung und Aktivkennzeichen. Eine
Bestellung enthält Kunden- und Betragssnapshots und mehrere Positionen;
eine Position kann auf ein Produkt zeigen. Ein Benutzer oder Account ist
optional zugeordnet; eine Bestellung hat polymorphe Zahlungen. Der
Checkout-Service verlangt ein aktives Produkt, eine Menge von mindestens
eins und eine nichtleere Kunden-E-Mail. Für bezahlte
`sports_voucher`-Positionen erzeugt die Abwicklung Gutscheine.
Quellen: [OrderService](../app/Services/Shop/OrderService.php),
[OrderFulfillmentService](../app/Services/Shop/OrderFulfillmentService.php).

### Kommunikation

**`NewsArea` und `NewsItem`.** Ein Bereich hat mehrere Meldungen; eine Meldung
gehört zu einem Bereich und optional zu einem erstellenden Benutzer. Titel,
Text, Veröffentlichungszeit, Tags, Wichtigkeit und Versand-/Blog-Flags
bestimmen die Darstellung. Der News-Service listet nur freigegebene
Blog-Meldungen aktiver Bereiche mit erreichtem Veröffentlichungszeitpunkt.
Beim Versand werden wichtige Meldungen unabhängig von `receives_news`
berücksichtigt; `sent_at` wird auch gesetzt, wenn `send_mail` deaktiviert
ist.
Quelle: [NewsService](../app/Services/News/NewsService.php).

## 3. Rollen- und Berechtigungsmodell

Der Code verwendet [Spatie Permission](../config/permission.php) für Rollen
und Berechtigungen an `User`. Im [RoleSeeder](../database/seeders/RoleSeeder.php)
werden `admin`, `manager`, `course_manager` und `member_manager` angelegt.
`admin` und `manager` erhalten dort alle angelegten Berechtigungen;
`course_manager` und `member_manager` erhalten jeweils Teilmengen. Beispiele
sind `courses.manage`, `members.manage`, `users.manage`, `coaches.manage`
und `news.manage`; daneben existieren einzelne `.own`-Berechtigungen.
Policies und einzelne Oberflächen prüfen zusätzlich konkrete Bedingungen;
die Seeder-Liste allein ist keine vollständige Zugriffsentscheidung.

Eine technische Unterscheidung zwischen Plattformrollen und vereins- oder
organisationsgebundenen Rollen ist nicht nachgewiesen: Die Spatie-Option
`teams` ist deaktiviert und im dokumentierten Schema gibt es keine
Organisationszuordnung für Rollen. Daher werden die gefundenen Rollen hier
nicht spekulativ einer der beiden Ebenen zugeordnet. Ein `Coach`-Profil oder
`Member`-Datensatz ist nicht automatisch eine Spatie-Rolle.

Die Registrierung weist `user` zu, während der Seeder `user` und `member`
entfernt statt sie anzulegen. Ob und wie diese Rolle anderweitig bereitsteht,
ist offen. Der Zugriff auf das Filament-Panel kombiniert konkrete
Berechtigungen mit der Existenz eines Trainerprofils.
Quellen: [CreateNewUser](../app/Actions/Fortify/CreateNewUser.php),
[User](../app/Models/User.php), [RoleSeeder](../database/seeders/RoleSeeder.php).

## 4. Statusmodelle und Lebenszyklen

Die folgenden Diagramme zeigen belegte Schreibpfade, keine vollständigen
Zustandsautomaten. Ein Pfeil bedeutet nicht, dass andere Übergänge technisch
verhindert werden. Werte ohne belegten allgemeinen Übergang stehen in den
jeweiligen Listen. Standardwerte stammen aus dem dokumentierten Ist-Schema.
`canceled` und `cancelled` sind unterschiedliche tatsächliche Schreibweisen.

### Mitglied und Mitgliedschaft

Beim Mitglied sind `left_at` und `deceased_at` maßgeblich; die folgenden
Bezeichnungen sind daraus abgeleitete Zustände, keine gespeicherten Enums.
Der Service setzt beim Tod beide Felder und erlaubt keine Reaktivierung eines
verstorbenen Mitglieds. `markMemberDeceased()` beendet dabei nicht selbst
alle Mitgliedschafts-Pivots.

```mermaid
stateDiagram-v2
    state "Nicht ausgetreten" as present
    state "Ausgetreten" as exited
    state "Verstorben" as deceased
    present --> exited: endMemberMembership
    exited --> present: reactivateMemberMembership
    present --> deceased: markMemberDeceased
    exited --> deceased: markMemberDeceased
```

`Membership.status` erlaubt `active` (Default), `ended`, `cancelled`. Der
Service setzt `ended`, wenn nach Entfernung kein aktives Mitglied übrig ist;
in einem Wiederzuweisungspfad wird eine beendete Mitgliedschaft reaktiviert.
Für `cancelled` ist hier kein allgemeiner Übergang belegt.

```mermaid
stateDiagram-v2
    [*] --> active
    active --> ended: letztes aktives Mitglied entfernt
    ended --> active: bestehende Mitgliedschaft reaktiviert
    state "cancelled" as cancelled
```

Historienaktionen: `joined`, `exited`, `reactivated`, `deceased`.
Quellen: [MembershipService](../app/Services/Member/MembershipService.php),
[database-schema.md](./database-schema.md).

### Termin, Buchung und Teilnahme

`CourseSlot.status`: `active` (Default), `canceled`. Die
Stornierungs-Actions setzen betroffene Termine auf `canceled`.

```mermaid
stateDiagram-v2
    [*] --> active
    active --> canceled: Termin oder Kurs absagen
```

`CourseBooking.status`: `pending` (Default), `paid`,
`partially_refunded`, `refunded`. Der Service berechnet den Status aus der
Anzahl `canceled` und `refunded` markierter Buchungstermine neu: keiner
bedeutet `paid`, ein Teil `partially_refunded`, alle `refunded`. Die
Neuberechnung wird unter anderem nach vollständiger Bezahlung und bei
Stornierungen aufgerufen; sie prüft nicht selbst den bisherigen Status.

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> paid: vollständige Zahlung und Neuberechnung
    paid --> partially_refunded: Teil der Termine storniert oder erstattet
    paid --> refunded: alle Termine storniert oder erstattet
    partially_refunded --> refunded: alle Termine storniert oder erstattet
```

`CourseBookingSlot.status`: `pending` (Ist-Default), `booked`, `canceled`,
`refunded`, `refund_failed`. Nach vollständiger Zahlung setzt der
Zahlungsprozessor Buchungstermine auf `booked`; bei Stornierung wird
`canceled` gesetzt, bei erfolgreicher Erstattung `refunded`, beim endgültigen
Fehlschlag des Einzeltermin-Jobs `refund_failed`.

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> booked: Buchung vollständig bezahlt
    booked --> canceled: Stornierung
    canceled --> refunded: Erstattung verarbeitet
    canceled --> refund_failed: Erstattungsjob endgültig fehlgeschlagen
```

Der ältere `CourseBooking.payment_status` besitzt unabhängig davon die Werte
`open`, `pending`, `paid`, `canceled`, `expired`, `failed`; eine vollständige
Synchronisierung mit `Payment.status` ist nicht belegt.
Quellen: [CourseBookingService](../app/Services/Course/CourseBookingService.php),
[PaymentProcessor](../app/Services/Payments/PaymentProcessor.php),
[RefundBookingSlot](../app/Jobs/RefundBookingSlot.php).

### Zahlungen und Rückerstattungen

`Payment.status` erlaubt im Ist-Schema `open` (Default), `pending`, `paid`,
`canceled`, `expired`, `failed`. Der Checkout erzeugt Zahlungen als
`pending`; der Mollie-Service setzt sie auf `open`. Der
Zahlungsprozessor setzt bei erfolgreicher Verarbeitung `paid` und bei
Fehlschlag entsprechend `failed`, `canceled` oder `expired`. Die Methoden
schreiben diese Werte ohne vollständige Zustandsübergangsprüfung.

```mermaid
stateDiagram-v2
    [*] --> pending: Checkout
    pending --> open: Mollie-Zahlung angelegt
    pending --> paid: Wallet oder kostenlos
    open --> paid: Provider meldet bezahlt
    open --> failed: Provider meldet Fehler
    open --> canceled: Provider meldet Storno
    open --> expired: Provider meldet Ablauf
```

`MembershipPayment.status`: `pending` (Default), `collected`, `failed`,
`cancelled`. Der Zahlungslauf-Service setzt Beitragsforderungen beim
Abschluss auf `collected`; seine Einzelstatus-Aktualisierung erlaubt
`collected`, `failed` und `cancelled` ohne Prüfung des vorherigen Status.
Dabei verwendet er dieselben Werte auch für `Payment`, obwohl `collected`
und `cancelled` dort im Ist-Schema nicht erlaubt sind.

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> collected: Zahlungslauf abgeschlossen
    pending --> failed: Einzelstatus gesetzt
    pending --> cancelled: Einzelstatus gesetzt
```

`PaymentRun.status`: `draft` (Default), `submitted`, `completed`,
`cancelled`. Eingereicht werden kann nur ein Entwurf mit Zahlungen;
abgeschlossen nur ein eingereichter Lauf. Ein abgeschlossener Lauf kann im
Service nicht storniert werden.

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> submitted: mit mindestens einer Zahlung einreichen
    submitted --> completed: abschließen
    draft --> cancelled: stornieren
    submitted --> cancelled: stornieren
```

`Refund.status`: `queued` (Default), `pending`, `processing`, `refunded`,
`failed`, `canceled`. Der Mollie-Abgleich übernimmt diese Providerwerte,
ohne eine feste Reihenfolge zu erzwingen; ein Wallet-Refund kann sofort
`refunded` sein. Daher sind folgende Pfeile beobachtete Schreibpfade, keine
vollständige Reihenfolge:

```mermaid
stateDiagram-v2
    [*] --> queued: lokaler Mollie-Refund angelegt
    [*] --> refunded: Wallet-Refund
    queued --> pending: Providerabgleich
    queued --> processing: Providerabgleich
    queued --> refunded: Providerabgleich
    queued --> failed: Providerabgleich
    queued --> canceled: Providerabgleich
```

`CourseBookingRefund.status` erlaubt `pending`, `completed`, `failed`.
Der ältere [BookingRefundService](../app/Services/Bookings/BookingRefundService.php)
versucht zusätzlich `processing` zu setzen; dieser Wert ist im Ist-Schema
nicht zugelassen.
Quellen: [PaymentRunService](../app/Services/Payment/PaymentRunService.php),
[MolliePaymentService](../app/Services/Payments/MolliePaymentService.php),
[WalletPaymentService](../app/Services/Payments/WalletPaymentService.php).

### Bankkonto, Bestellung und Trainerabrechnung

`BankAccount.status` erlaubt `active` (Default) und `revoked`. Der
Bankkonto-Service setzt beim Widerruf `revoked` und entfernt das
Standardkennzeichen.

```mermaid
stateDiagram-v2
    [*] --> active
    active --> revoked: Widerruf
```

`Order.status` ist ein freies Textfeld mit Default `draft`. Der
Checkout-Service erstellt `pending_payment`, der Zahlungsprozessor setzt bei
Erfolg `paid` oder überträgt `failed`, `canceled` beziehungsweise `expired`.
Die zulässigen Gesamtzustände sind durch die Datenbank nicht begrenzt.

```mermaid
stateDiagram-v2
    [*] --> pending_payment: Checkout
    pending_payment --> paid: Zahlung erfolgreich
    pending_payment --> failed: Zahlung fehlgeschlagen
    pending_payment --> canceled: Zahlung storniert
    pending_payment --> expired: Zahlung abgelaufen
    state "draft" as draft
```

`CoachMonthlyBilling.status` ist ein Textfeld mit Default `generated`. Der
Abrechnungslauf verwendet außerdem `emailed`, `email_failed` und
`skipped_no_email`; `dry_run` wird im Testlauf bei vorhandener E-Mail als
Status an die Persistierung übergeben. Im Pfad ohne E-Mail wird auch im
Testlauf `skipped_no_email` persistiert. Ein allgemeiner Zustandsautomat ist
nicht belegt. `Card.active`/`revoked_at` und `CheckinToken.revoked_at` beschreiben
Aktivierung bzw. Widerruf ohne eigenen Enum-Status.
Quellen: [OrderService](../app/Services/Shop/OrderService.php),
[GenerateCoachBilling](../app/Console/Commands/GenerateCoachBilling.php),
[BankAccountService](../app/Services/Member/BankAccountService.php).

### Weitere Enum- und Klassifikationswerte

Unter `app/Enums` liegen keine PHP-Enum-Dateien. Die folgenden Werte sind
Datenbank-Enums beziehungsweise der verwendete Paket-Enum, nicht alles davon
sind Lebenszykluszustände:

| Objekt und Feld | Werte |
|---|---|
| `Course.booking_type`, `CourseBooking.booking_type` | `per_course`, `per_slot` |
| `Course.difficulty_level` | `beginner`, `intermediate`, `advanced`, `expert` |
| `CourseSlotReminder.type` | `info`, `min_participants_check` |
| `Member.gender` | `female`, `male`, `diverse` |
| `membership_member.role` | `participant`, `payer` |
| `MembershipType.billing_mode` | `recurring`, `one_time` |
| `MembershipType.billing_interval` | `monthly`, `quarterly`, `semi_annual`, `annual` |
| `LoyaltyPointTransaction.type` | `earn`, `redeem` |
| `LoyaltyPointTransaction.origin` | `sport`, `event`, `ticket`, `work`, `other` |
| `Discount.type` / Paket-Enum `DiscountType` | `percentage`, `fixed`, `buy_x_get_y`, `tiered`, `free_shipping` |
| Wallet-`transactions.type` | `deposit`, `withdraw` |
| Wallet-`transfers.status`, `transfers.status_last`, `wallet_purchases.status` | `exchange`, `transfer`, `paid`, `refund`, `gift` |

Quelle: [database-schema.md](./database-schema.md) und
[DiscountType](../vendor/binafy/laravel-discount/src/Enums/DiscountType.php).
Bei den Wallet-Paketwerten ist aus den untersuchten Projektpfaden kein
vollständiger Lebenszyklus abgeleitet.

## 5. Offene Punkte und Unklarheiten

1. **Verein und Mandantengrenze:** Es gibt kein nachgewiesenes
   Organisations-Model oder organisationsgebundenes Rollenmodell. Ein
   Check-in-Controller referenziert dennoch `organization_id`; dessen
   fachliche Bedeutung und Funktionsfähigkeit sind zu klären.
2. **Rollenbestand:** Der Seeder entfernt `user` und `member`, die
   Registrierung weist aber `user` zu. Welche Rollen und direkten
   Berechtigungen in einer konkreten Installation vorhanden sein sollen,
   geht daraus nicht eindeutig hervor.
3. **Trainerbeziehung:** `Coach::courses()` referenziert eine nicht
   importierte Klasse und verwendet `belongsToMany`, während das Schema
   `courses.coach_id` verwendet. Außerdem ist `coaches.user_id` nicht
   eindeutig, obwohl `User::coach()` `hasOne` ausdrückt.
4. **Mitglied und Mitgliedschaft:** `User::isMember()` berücksichtigt nur
   das Vorhandensein eines `Member`. Ob ausgetretene oder verstorbene
   Personen dadurch weiterhin alle mit dieser Prüfung verbundenen Vorteile
   erhalten sollen, ist fachlich nicht festgelegt. Die Todesmarkierung setzt
   Datumsfelder, entfernt aber nicht selbst Mitgliedschaftszuordnungen.
5. **Beitragshöhe:** `MembershipType::total_price` interpretiert
   `base_amount` als monatlichen Betrag und multipliziert je Intervall;
   `MembershipPaymentService` verwendet ihn als Abrechnungsbetrag und
   rechnet Jahresanteile anders. Die maßgebliche fachliche Definition ist
   offen.
6. **Zahlungsstatus:** `PaymentRunService` schreibt `collected` und
   `cancelled` auf `Payment`, obwohl das dokumentierte Datenbank-Enum diese
   Werte nicht enthält. Der ältere `BookingRefundService` verwendet
   `processing`, das bei `CourseBookingRefund` nicht zugelassen ist.
7. **Stornos und Rückerstattung:** Die Neuberechnung von
   `CourseBooking.status` berücksichtigt auch `canceled` bereits als
   erstattungsrelevant; der Status allein beweist damit keine abgeschlossene
   finanzielle Erstattung. Die genaue Synchronisierung mit
   `CourseBooking.payment_status` ist nicht allgemein belegt.
8. **Integritätsgrenzen:** Der Bezug `course_bookings.coupon_usage_id` ist
   kein Fremdschlüssel; polymorphe Bezüge und die Journalzuordnung sind
   ebenfalls nicht vollständig datenbankseitig abgesichert. Aus
   Model-`hasOne`-Beziehungen folgt nicht automatisch Eindeutigkeit.
9. **Offene Abläufe:** Für mehrere erlaubte Statuswerte, insbesondere
   `Membership.cancelled` und Paket-Wallet-Status, ist kein vollständiger
   Übergangsautomat belegt. Rechnung als eigenständige Entität sowie formale
   Aggregatgrenzen sind im untersuchten Projektcode nicht nachgewiesen.
10. **Testlauf der Trainerabrechnung:** Der Befehl persistiert auch bei
    `dry_run` eine Monatsabrechnung. Ob dies für einen Testlauf beabsichtigt
    ist, bleibt offen.

Diese Punkte sind Beobachtungen beziehungsweise Klärungsbedarf, keine
freigegebenen Änderungen der fachlichen Definition.