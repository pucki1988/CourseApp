# Datenbankschema

## Umfang und Datenquellen

- Bestandsaufnahme: 11.12.2026, Datenbank `course_app`, Server `10.4.32-MariaDB`. Die Dokumentation beschreibt ausschließlich den vorgefundenen Stand, nicht ein Soll-Schema.
- 67 Basistabellen und 574 Spalten; keine Views im betrachteten Schema. Enthalten sind auch Laravel- und Paket-Tabellen.
- Jede Tabelle wurde mit `php artisan db:table <Tabelle> --json` ausgelesen; Namen, Spalten- und Indexdetails sowie `SHOW CREATE TABLE` wurden lesend mit `information_schema` abgeglichen. Die Übersicht `php artisan db:show` schlug fehl, weil `performance_schema.session_status` auf dem Server nicht vorhanden ist.
- Ausgewertet wurden die 76 Dateien in [`database/migrations`](../database/migrations), der Migrationsstatus, alle 37 Projekt-Models in [`app/Models`](../app/Models) und die acht Filament-Dateien in [`app/Filament`](../app/Filament). Unter `app/Enums` lagen keine Dateien; Filament-Resources waren nicht vorhanden. Filament nutzt Pages und Tabellen, unter anderem für Mitglieder, Benutzer, Kurse, Trainerabrechnung, Gutscheine und Rabatte.
- `db:table` liefert die tatsächlich angelegten Fremdschlüssel, nicht automatisch jede Beziehung aus Eloquent. Anwendungen können zusätzliche polymorphe oder konventionelle Bezüge ohne Datenbank-Constraint verwenden.
- Bei Defaults bedeutet `—`: laut Metadaten kein Default-Wert; `NULL` ist ein SQL-NULL-Default. `AUTO_INCREMENT` und `ON UPDATE` stehen unter „Extra“. Quoten bei Textdefaults stammen aus den Servermetadaten. Die ursprüngliche Schreibweise „MySQL“ wird hier für den kompatiblen Dialekt verwendet; der konkrete Server ist MariaDB.
- Spaltentypen sind die Servertypen einschließlich Integer-Anzeigebreite und `unsigned`; unter MariaDB sind Laravel-JSON-Spalten hier `longtext` mit `json_valid`-Check. PK, UQ und FK sind ergänzende Kennzeichen; vollständige zusammengesetzte Schlüssel stehen bei den Indizes bzw. Fremdschlüsseln.

## ER-Diagramm

Durchgezogene Linien sind die 63 tatsächlichen Fremdschlüssel. Kardinalität folgt nur aus NULL-Zulässigkeit und eindeutigen Indizes; eine Mindestanzahl von Kindzeilen ist nicht garantiert. Gestrichelte Linien zeigen ausgewählte, im Projektcode belegte logische bzw. polymorphe Beziehungen ohne Fremdschlüssel; polymorphe Typen können grundsätzlich weitere Ziele besitzen. Das Diagramm enthält alle Tabellen, auch isolierte Infrastruktur-Tabellen.

```mermaid
erDiagram
    accounts {
        bigint id PK
    }
    account_voucher {
        bigint id PK
    }
    apple_wallet_devices {
        bigint id PK
    }
    bank_accounts {
        bigint id PK
    }
    cache {
        varchar key PK
    }
    cache_locks {
        varchar key PK
    }
    cards {
        bigint id PK
    }
    checkin_tokens {
        bigint id PK
    }
    coaches {
        bigint id PK
    }
    coach_compensation_tiers {
        bigint id PK
    }
    coach_monthly_billings {
        bigint id PK
    }
    coach_monthly_billing_items {
        bigint id PK
    }
    courses {
        bigint id PK
    }
    course_bookings {
        bigint id PK
    }
    course_booking_refunds {
        bigint id PK
    }
    course_booking_slots {
        bigint id PK
    }
    course_equipment {
        bigint id PK
    }
    course_slots {
        bigint id PK
    }
    course_slot_reminders {
        bigint id PK
    }
    course_sport_type {
        bigint id PK
    }
    departments {
        bigint id PK
    }
    department_member {
        bigint id PK
    }
    discountables {
        bigint id PK
    }
    discounts {
        bigint id PK
    }
    discount_usages {
        bigint id PK
    }
    equipment_items {
        bigint id PK
    }
    failed_jobs {
        bigint id PK
    }
    families {
        bigint id PK
    }
    family_member {
        bigint id PK
    }
    jobs {
        bigint id PK
    }
    job_batches {
        varchar id PK
    }
    journal_entries {
        bigint id PK
    }
    loyalty_accounts {
        bigint id PK
    }
    loyalty_point_transactions {
        bigint id PK
    }
    members {
        bigint id PK
    }
    memberships {
        bigint id PK
    }
    membership_member {
        bigint id PK
    }
    membership_payments {
        bigint id PK
    }
    membership_types {
        bigint id PK
    }
    member_groups {
        bigint id PK
    }
    member_group_member {
        bigint id PK
    }
    member_status_history {
        bigint id PK
    }
    migrations {
        int id PK
    }
    model_has_permissions {
        bigint permission_id PK
        bigint model_id PK
        varchar model_type PK
    }
    model_has_roles {
        bigint role_id PK
        bigint model_id PK
        varchar model_type PK
    }
    news_areas {
        bigint id PK
    }
    news_items {
        bigint id PK
    }
    orders {
        bigint id PK
    }
    order_items {
        bigint id PK
    }
    password_reset_tokens {
        varchar email PK
    }
    payments {
        bigint id PK
    }
    payment_runs {
        bigint id PK
    }
    permissions {
        bigint id PK
    }
    personal_access_tokens {
        bigint id PK
    }
    products {
        bigint id PK
    }
    push_subscriptions {
        bigint id PK
    }
    refunds {
        bigint id PK
    }
    roles {
        bigint id PK
    }
    role_has_permissions {
        bigint permission_id PK
        bigint role_id PK
    }
    sessions {
        varchar id PK
    }
    sport_types {
        bigint id PK
    }
    transactions {
        bigint id PK
    }
    transfers {
        bigint id PK
    }
    users {
        bigint id PK
    }
    vouchers {
        bigint id PK
    }
    wallets {
        bigint id PK
    }
    wallet_purchases {
        bigint id PK
    }
    accounts ||--o{ account_voucher : "account_id"
    vouchers ||--o| account_voucher : "voucher_id"
    members ||--o{ bank_accounts : "member_id"
    accounts o|--o{ cards : "account_id"
    loyalty_accounts o|--o{ cards : "loyalty_account_id"
    members o|--o{ cards : "member_id"
    users o|--o{ coaches : "user_id"
    coaches ||--o{ coach_compensation_tiers : "coach_id"
    coaches ||--o{ coach_monthly_billings : "coach_id"
    coach_monthly_billings ||--o{ coach_monthly_billing_items : "coach_monthly_billing_id"
    course_slots o|--o{ coach_monthly_billing_items : "course_slot_id"
    coaches o|--o{ courses : "coach_id"
    courses o|--o{ course_bookings : "course_id"
    users o|--o{ course_bookings : "user_id"
    course_bookings ||--o{ course_booking_refunds : "course_booking_id"
    course_bookings ||--o{ course_booking_slots : "course_booking_id"
    course_slots ||--o{ course_booking_slots : "course_slot_id"
    courses ||--o{ course_equipment : "course_id"
    equipment_items ||--o{ course_equipment : "equipment_item_id"
    courses ||--o{ course_slots : "course_id"
    course_slots ||--o{ course_slot_reminders : "course_slot_id"
    courses ||--o{ course_sport_type : "course_id"
    sport_types ||--o{ course_sport_type : "sport_type_id"
    departments ||--o{ department_member : "department_id"
    members ||--o{ department_member : "member_id"
    discounts ||--o{ discountables : "discount_id"
    discounts ||--o{ discount_usages : "discount_id"
    users o|--o{ discount_usages : "user_id"
    families ||--o{ family_member : "family_id"
    members ||--o{ family_member : "member_id"
    users o|--o{ journal_entries : "created_by"
    loyalty_accounts ||--o{ loyalty_point_transactions : "loyalty_account_id"
    accounts o|--o{ members : "account_id"
    users o|--o{ members : "managed_by_user_id"
    users o|--o| members : "user_id"
    membership_types ||--o{ memberships : "membership_type_id"
    members ||--o{ memberships : "payer_member_id"
    memberships ||--o{ membership_member : "membership_id"
    members ||--o{ membership_member : "member_id"
    memberships ||--o{ membership_payments : "membership_id"
    member_groups ||--o{ member_group_member : "member_group_id"
    members ||--o{ member_group_member : "member_id"
    members ||--o{ member_status_history : "member_id"
    permissions ||--o{ model_has_permissions : "permission_id"
    roles ||--o{ model_has_roles : "role_id"
    users o|--o{ news_items : "created_by"
    news_areas ||--o{ news_items : "news_area_id"
    accounts o|--o{ orders : "account_id"
    users o|--o{ orders : "user_id"
    orders ||--o{ order_items : "order_id"
    products o|--o{ order_items : "product_id"
    bank_accounts o|--o{ payments : "bank_account_id"
    payment_runs o|--o{ payments : "payment_run_id"
    users o|--o{ payment_runs : "created_by"
    payments ||--o{ refunds : "payment_id"
    permissions ||--o{ role_has_permissions : "permission_id"
    roles ||--o{ role_has_permissions : "role_id"
    wallets ||--o{ transactions : "wallet_id"
    transactions ||--o{ transfers : "deposit_id"
    transactions ||--o{ transfers : "withdraw_id"
    accounts o|--o{ users : "account_id"
    loyalty_accounts o|--o{ users : "loyalty_account_id"
    transfers ||--o| wallet_purchases : "transfer_id"
    users o|..o{ checkin_tokens : "tokenable User"
    cards o|..o{ checkin_tokens : "tokenable Card"
    course_bookings o|..o{ payments : "source CourseBooking"
    membership_payments o|..o{ payments : "source MembershipPayment"
    orders o|..o{ payments : "source Order"
    accounts o|..o{ wallets : "holder Account"
    accounts o|..o{ vouchers : "model Account"
    users o|..o{ personal_access_tokens : "tokenable User"
    users o|..o{ push_subscriptions : "subscribable User"
    users o|..o{ model_has_roles : "model User"
    users o|..o{ model_has_permissions : "model User"
    users o|..o{ sessions : "user_id ohne FK"
    discount_usages o|..o{ course_bookings : "coupon_usage_id ohne FK"
    payment_runs o|..o{ journal_entries : "reference ohne FK"
```

Polymorphe Spaltenpaare wie `loyalty_point_transactions.source_type/source_id`, `discountables.discountable_type/discountable_id`, `transactions.payable_type/payable_id` und die Wallet-/Voucher-Typfelder können weitere Zieltabellen repräsentieren. Ihr konkretes Ziel ist nicht allein durch das Schema bestimmbar; es wird nicht als fester FK behauptet.

## Tabellen

### accounts

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### account_voucher

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `account_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `voucher_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `redeemed_at` | `timestamp` | Nein | `current_timestamp()` | — | `on update current_timestamp()` |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `account_voucher_account_id_voucher_id_unique`: UNIQUE (`account_id`, `voucher_id`), `BTREE`.
- `account_voucher_voucher_id_unique`: UNIQUE (`voucher_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `account_voucher_account_id_foreign`: (`account_id`) → `accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `account_voucher_voucher_id_foreign`: (`voucher_id`) → `vouchers` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### apple_wallet_devices

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `device_library_identifier` | `varchar(255)` | Nein | — | UQ | — |
| `push_token` | `varchar(255)` | Nein | — | — | — |
| `pass_type_identifier` | `varchar(255)` | Nein | — | UQ | — |
| `serial_number` | `varchar(255)` | Nein | — | UQ | — |
| `auth_token` | `varchar(255)` | Nein | — | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `apple_wallet_devices_pass_serial_idx`: INDEX (`pass_type_identifier`, `serial_number`), `BTREE`.
- `apple_wallet_devices_unique_registration`: UNIQUE (`device_library_identifier`, `pass_type_identifier`, `serial_number`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### bank_accounts

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `member_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `iban` | `text` | Nein | — | — | — |
| `bic` | `text` | Ja | `NULL` | — | — |
| `account_holder` | `text` | Nein | — | — | — |
| `mandate_reference` | `varchar(255)` | Ja | `NULL` | — | — |
| `mandate_signed_at` | `date` | Ja | `NULL` | — | — |
| `is_default` | `tinyint(1)` | Nein | `0` | — | — |
| `status` | `enum('active','revoked')` | Nein | `'active'` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `bank_accounts_member_id_foreign`: INDEX (`member_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `bank_accounts_member_id_foreign`: (`member_id`) → `members` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### cache

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `key` | `varchar(255)` | Nein | — | PK | — |
| `value` | `mediumtext` | Nein | — | — | — |
| `expiration` | `int(11)` | Nein | — | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`key`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### cache_locks

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `key` | `varchar(255)` | Nein | — | PK | — |
| `owner` | `varchar(255)` | Nein | — | — | — |
| `expiration` | `int(11)` | Nein | — | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`key`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### cards

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `member_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `loyalty_account_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `active` | `tinyint(1)` | Nein | `1` | — | — |
| `revoked_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `account_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |

**Indizes und Unique-Constraints:**

- `cards_account_id_foreign`: INDEX (`account_id`), `BTREE`.
- `cards_loyalty_account_id_foreign`: INDEX (`loyalty_account_id`), `BTREE`.
- `cards_member_id_foreign`: INDEX (`member_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `cards_account_id_foreign`: (`account_id`) → `accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.
- `cards_loyalty_account_id_foreign`: (`loyalty_account_id`) → `loyalty_accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `RESTRICT`.
- `cards_member_id_foreign`: (`member_id`) → `members` (`id`); ON UPDATE `RESTRICT`, ON DELETE `RESTRICT`.

### checkin_tokens

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `token` | `char(36)` | Nein | — | UQ | — |
| `tokenable_type` | `varchar(255)` | Nein | — | — | — |
| `tokenable_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `revoked_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `checkin_tokens_tokenable_type_tokenable_id_index`: INDEX (`tokenable_type`, `tokenable_id`), `BTREE`.
- `checkin_tokens_token_unique`: UNIQUE (`token`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### coaches

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `user_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `name` | `varchar(255)` | Ja | `NULL` | — | — |
| `active` | `tinyint(1)` | Nein | `1` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `coaches_user_id_foreign`: INDEX (`user_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `coaches_user_id_foreign`: (`user_id`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

### coach_compensation_tiers

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `coach_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `min_participants` | `int(11)` | Nein | — | — | — |
| `max_participants` | `int(11)` | Nein | — | — | — |
| `compensation` | `decimal(10,2)` | Nein | — | — | — |
| `sort_order` | `int(11)` | Nein | `0` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `coach_comp_tiers_idx`: INDEX (`coach_id`, `min_participants`, `max_participants`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `coach_compensation_tiers_coach_id_foreign`: (`coach_id`) → `coaches` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### coach_monthly_billings

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `coach_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `year` | `smallint(5) unsigned` | Nein | — | UQ | — |
| `month` | `tinyint(3) unsigned` | Nein | — | UQ | — |
| `period_start` | `date` | Nein | — | — | — |
| `period_end` | `date` | Nein | — | — | — |
| `total_slots` | `int(10) unsigned` | Nein | `0` | — | — |
| `total_compensation` | `decimal(10,2)` | Nein | `0.00` | — | — |
| `status` | `varchar(255)` | Nein | `'generated'` | — | — |
| `mail_recipient` | `varchar(255)` | Ja | `NULL` | — | — |
| `mail_sent_at` | `timestamp` | Ja | `NULL` | — | — |
| `notes` | `text` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `coach_monthly_billings_coach_id_year_month_unique`: UNIQUE (`coach_id`, `year`, `month`), `BTREE`.
- `coach_monthly_billings_year_month_index`: INDEX (`year`, `month`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `coach_monthly_billings_coach_id_foreign`: (`coach_id`) → `coaches` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### coach_monthly_billing_items

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `coach_monthly_billing_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `course_slot_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `date` | `date` | Nein | — | — | — |
| `course_title` | `varchar(255)` | Nein | — | — | — |
| `start_time` | `time` | Ja | `NULL` | — | — |
| `end_time` | `time` | Ja | `NULL` | — | — |
| `participant_count` | `int(10) unsigned` | Nein | `0` | — | — |
| `compensation` | `decimal(10,2)` | Nein | `0.00` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `coach_monthly_billing_items_coach_monthly_billing_id_foreign`: INDEX (`coach_monthly_billing_id`), `BTREE`.
- `coach_monthly_billing_items_course_slot_id_foreign`: INDEX (`course_slot_id`), `BTREE`.
- `coach_monthly_billing_items_date_index`: INDEX (`date`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `coach_monthly_billing_items_coach_monthly_billing_id_foreign`: (`coach_monthly_billing_id`) → `coach_monthly_billings` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `coach_monthly_billing_items_course_slot_id_foreign`: (`course_slot_id`) → `course_slots` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

### courses

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `title` | `varchar(255)` | Nein | — | — | — |
| `description` | `text` | Ja | `NULL` | — | — |
| `booking_type` | `enum('per_course','per_slot')` | Nein | `'per_slot'` | — | — |
| `price` | `decimal(10,2)` | Ja | `NULL` | — | — |
| `capacity` | `int(11)` | Ja | `NULL` | — | — |
| `coach_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `location` | `varchar(255)` | Ja | `NULL` | — | — |
| `address` | `varchar(500)` | Ja | `NULL` | — | — |
| `member_discount` | `decimal(10,2)` | Ja | `0.00` | — | — |
| `difficulty_level` | `enum('beginner','intermediate','advanced','expert')` | Ja | `NULL` | — | — |
| `allowed_wallet_slugs` | `longtext` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `courses_coach_id_foreign`: INDEX (`coach_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `courses_coach_id_foreign`: (`coach_id`) → `coaches` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

**Checks laut `SHOW CREATE TABLE`:**

- `allowed_wallet_slugs`: `json_valid(allowed_wallet_slugs)`.

### course_bookings

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `user_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `course_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `total_price` | `decimal(10,2)` | Nein | — | — | — |
| `redeemed_points` | `int(11)` | Nein | `0` | — | — |
| `points_restored` | `tinyint(1)` | Nein | `0` | — | — |
| `status` | `enum('pending','paid','partially_refunded','refunded')` | Nein | `'pending'` | — | — |
| `payment_status` | `enum('open','pending','paid','canceled','expired','failed')` | Nein | `'open'` | — | — |
| `payment_transaction_id` | `varchar(255)` | Ja | `NULL` | — | — |
| `course_title` | `varchar(255)` | Ja | `NULL` | — | — |
| `user_name` | `varchar(255)` | Ja | `NULL` | — | — |
| `booking_type` | `enum('per_course','per_slot')` | Nein | `'per_slot'` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `checkout_url` | `varchar(255)` | Ja | `NULL` | — | — |
| `coupon_code` | `varchar(255)` | Ja | `NULL` | — | — |
| `coupon_discount` | `decimal(10,2)` | Ja | `NULL` | — | — |
| `coupon_usage_id` | `bigint(20) unsigned` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `course_bookings_coupon_usage_id_index`: INDEX (`coupon_usage_id`), `BTREE`.
- `course_bookings_course_id_foreign`: INDEX (`course_id`), `BTREE`.
- `course_bookings_user_id_foreign`: INDEX (`user_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `course_bookings_course_id_foreign`: (`course_id`) → `courses` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.
- `course_bookings_user_id_foreign`: (`user_id`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

### course_booking_refunds

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `course_booking_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `amount` | `decimal(10,2)` | Nein | — | — | — |
| `reason` | `varchar(255)` | Ja | `NULL` | — | — |
| `status` | `enum('pending','completed','failed')` | Nein | `'pending'` | — | — |
| `payment_refund_id` | `varchar(255)` | Ja | `NULL` | — | — |
| `refunded_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `course_booking_refunds_course_booking_id_foreign`: INDEX (`course_booking_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `course_booking_refunds_course_booking_id_foreign`: (`course_booking_id`) → `course_bookings` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### course_booking_slots

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `course_booking_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `course_slot_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `price` | `decimal(10,2)` | Nein | `0.00` | — | — |
| `status` | `enum('pending','booked','canceled','refunded','refund_failed')` | Nein | `'pending'` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `checked_in_at` | `timestamp` | Ja | `NULL` | — | — |
| `coupon_refund_price` | `decimal(10,2)` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `course_booking_slots_course_booking_id_course_slot_id_unique`: UNIQUE (`course_booking_id`, `course_slot_id`), `BTREE`.
- `course_booking_slots_course_slot_id_foreign`: INDEX (`course_slot_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `course_booking_slots_course_booking_id_foreign`: (`course_booking_id`) → `course_bookings` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `course_booking_slots_course_slot_id_foreign`: (`course_slot_id`) → `course_slots` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### course_equipment

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `course_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `equipment_item_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `course_equipment_course_id_equipment_item_id_unique`: UNIQUE (`course_id`, `equipment_item_id`), `BTREE`.
- `course_equipment_equipment_item_id_foreign`: INDEX (`equipment_item_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `course_equipment_course_id_foreign`: (`course_id`) → `courses` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `course_equipment_equipment_item_id_foreign`: (`equipment_item_id`) → `equipment_items` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### course_slots

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `course_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `date` | `date` | Nein | — | — | — |
| `start_time` | `time` | Ja | `NULL` | — | — |
| `end_time` | `time` | Ja | `NULL` | — | — |
| `price` | `decimal(10,2)` | Ja | `NULL` | — | — |
| `capacity` | `int(11)` | Ja | `NULL` | — | — |
| `status` | `enum('active','canceled')` | Nein | `'active'` | — | — |
| `rescheduled_at` | `timestamp` | Ja | `NULL` | — | — |
| `min_participants` | `int(10) unsigned` | Nein | `1` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `course_slots_course_id_foreign`: INDEX (`course_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `course_slots_course_id_foreign`: (`course_id`) → `courses` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### course_slot_reminders

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `course_slot_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `minutes_before` | `int(11)` | Nein | — | UQ | — |
| `type` | `enum('info','min_participants_check')` | Nein | `'info'` | UQ | — |
| `sent_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `course_slot_reminders_course_slot_id_minutes_before_type_unique`: UNIQUE (`course_slot_id`, `minutes_before`, `type`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `course_slot_reminders_course_slot_id_foreign`: (`course_slot_id`) → `course_slots` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### course_sport_type

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `course_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `sport_type_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `course_sport_type_course_id_sport_type_id_unique`: UNIQUE (`course_id`, `sport_type_id`), `BTREE`.
- `course_sport_type_sport_type_id_foreign`: INDEX (`sport_type_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `course_sport_type_course_id_foreign`: (`course_id`) → `courses` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `course_sport_type_sport_type_id_foreign`: (`sport_type_id`) → `sport_types` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### departments

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | UQ | — |
| `blsv_id` | `varchar(255)` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `departments_name_unique`: UNIQUE (`name`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### department_member

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `member_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `department_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `department_member_department_id_foreign`: INDEX (`department_id`), `BTREE`.
- `department_member_member_id_department_id_unique`: UNIQUE (`member_id`, `department_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `department_member_department_id_foreign`: (`department_id`) → `departments` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `department_member_member_id_foreign`: (`member_id`) → `members` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### discountables

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `discount_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `discountable_type` | `varchar(255)` | Nein | — | UQ | — |
| `discountable_id` | `bigint(20) unsigned` | Nein | — | UQ | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `discountables_discountable_type_discountable_id_index`: INDEX (`discountable_type`, `discountable_id`), `BTREE`.
- `discountables_unique`: UNIQUE (`discount_id`, `discountable_type`, `discountable_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `discountables_discount_id_foreign`: (`discount_id`) → `discounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### discounts

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Ja | `NULL` | — | — |
| `description` | `text` | Ja | `NULL` | — | — |
| `code` | `varchar(255)` | Ja | `NULL` | UQ | — |
| `type` | `enum('percentage','fixed','buy_x_get_y','tiered','free_shipping')` | Nein | `'percentage'` | — | — |
| `value` | `decimal(10,2)` | Nein | `0.00` | — | — |
| `currency` | `char(3)` | Ja | `NULL` | — | — |
| `max_discount_amount` | `decimal(15,2)` | Ja | `NULL` | — | — |
| `min_order_value` | `decimal(15,2)` | Ja | `NULL` | — | — |
| `conditions` | `longtext` | Ja | `NULL` | — | — |
| `usage_limit` | `int(10) unsigned` | Ja | `NULL` | — | — |
| `usage_limit_per_user` | `int(10) unsigned` | Ja | `NULL` | — | — |
| `used_count` | `int(10) unsigned` | Nein | `0` | — | — |
| `is_stackable` | `tinyint(1)` | Nein | `0` | — | — |
| `is_active` | `tinyint(1)` | Nein | `1` | — | — |
| `starts_at` | `timestamp` | Ja | `NULL` | — | — |
| `expires_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `discounts_code_unique`: UNIQUE (`code`), `BTREE`.
- `discounts_is_active_starts_at_expires_at_index`: INDEX (`is_active`, `starts_at`, `expires_at`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

**Checks laut `SHOW CREATE TABLE`:**

- `conditions`: `json_valid(conditions)`.

### discount_usages

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `discount_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `user_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `session_id` | `varchar(255)` | Ja | `NULL` | — | — |
| `amount` | `decimal(15,2)` | Ja | `NULL` | — | — |
| `used_at` | `timestamp` | Nein | `current_timestamp()` | — | `on update current_timestamp()` |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `discount_usages_discount_id_session_id_index`: INDEX (`discount_id`, `session_id`), `BTREE`.
- `discount_usages_discount_id_user_id_index`: INDEX (`discount_id`, `user_id`), `BTREE`.
- `discount_usages_user_id_foreign`: INDEX (`user_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `discount_usages_discount_id_foreign`: (`discount_id`) → `discounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `discount_usages_user_id_foreign`: (`user_id`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### equipment_items

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | UQ | — |
| `description` | `text` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `equipment_items_name_unique`: UNIQUE (`name`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### failed_jobs

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `uuid` | `varchar(255)` | Nein | — | UQ | — |
| `connection` | `text` | Nein | — | — | — |
| `queue` | `text` | Nein | — | — | — |
| `payload` | `longtext` | Nein | — | — | — |
| `exception` | `longtext` | Nein | — | — | — |
| `failed_at` | `timestamp` | Nein | `current_timestamp()` | — | — |

**Indizes und Unique-Constraints:**

- `failed_jobs_uuid_unique`: UNIQUE (`uuid`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### families

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### family_member

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `family_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `member_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `joined_at` | `date` | Nein | — | — | — |
| `left_at` | `date` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `family_member_family_id_member_id_unique`: UNIQUE (`family_id`, `member_id`), `BTREE`.
- `family_member_member_id_foreign`: INDEX (`member_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `family_member_family_id_foreign`: (`family_id`) → `families` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `family_member_member_id_foreign`: (`member_id`) → `members` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### jobs

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `queue` | `varchar(255)` | Nein | — | — | — |
| `payload` | `longtext` | Nein | — | — | — |
| `attempts` | `tinyint(3) unsigned` | Nein | — | — | — |
| `reserved_at` | `int(10) unsigned` | Ja | `NULL` | — | — |
| `available_at` | `int(10) unsigned` | Nein | — | — | — |
| `created_at` | `int(10) unsigned` | Nein | — | — | — |

**Indizes und Unique-Constraints:**

- `jobs_queue_index`: INDEX (`queue`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### job_batches

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `varchar(255)` | Nein | — | PK | — |
| `name` | `varchar(255)` | Nein | — | — | — |
| `total_jobs` | `int(11)` | Nein | — | — | — |
| `pending_jobs` | `int(11)` | Nein | — | — | — |
| `failed_jobs` | `int(11)` | Nein | — | — | — |
| `failed_job_ids` | `longtext` | Nein | — | — | — |
| `options` | `mediumtext` | Ja | `NULL` | — | — |
| `cancelled_at` | `int(11)` | Ja | `NULL` | — | — |
| `created_at` | `int(11)` | Nein | — | — | — |
| `finished_at` | `int(11)` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### journal_entries

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `entry_date` | `date` | Nein | — | — | — |
| `entry_type` | `varchar(255)` | Nein | — | — | — |
| `reference` | `varchar(255)` | Ja | `NULL` | — | — |
| `description` | `text` | Nein | — | — | — |
| `amount` | `decimal(10,2)` | Nein | — | — | — |
| `debit_account` | `varchar(255)` | Ja | `NULL` | — | — |
| `credit_account` | `varchar(255)` | Ja | `NULL` | — | — |
| `bank_reference` | `varchar(255)` | Ja | `NULL` | — | — |
| `cost_center` | `varchar(255)` | Ja | `NULL` | — | — |
| `line_items` | `longtext` | Ja | `NULL` | — | — |
| `created_by` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `journal_entries_bank_reference_index`: INDEX (`bank_reference`), `BTREE`.
- `journal_entries_created_by_foreign`: INDEX (`created_by`), `BTREE`.
- `journal_entries_entry_date_index`: INDEX (`entry_date`), `BTREE`.
- `journal_entries_entry_type_index`: INDEX (`entry_type`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `journal_entries_created_by_foreign`: (`created_by`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

**Checks laut `SHOW CREATE TABLE`:**

- `line_items`: `json_valid(line_items)`.

### loyalty_accounts

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `type` | `varchar(255)` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### loyalty_point_transactions

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `loyalty_account_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `points` | `int(11)` | Nein | `0` | — | — |
| `type` | `enum('earn','redeem')` | Nein | — | — | — |
| `origin` | `enum('sport','event','ticket','work','other')` | Nein | — | — | — |
| `source_type` | `varchar(255)` | Ja | `NULL` | — | — |
| `source_id` | `bigint(20) unsigned` | Ja | `NULL` | — | — |
| `description` | `varchar(255)` | Ja | `NULL` | — | — |
| `balance_after` | `int(11)` | Nein | `0` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `loyalty_point_transactions_loyalty_account_id_foreign`: INDEX (`loyalty_account_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `loyalty_point_transactions_loyalty_account_id_foreign`: (`loyalty_account_id`) → `loyalty_accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `RESTRICT`.

### members

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `user_id` | `bigint(20) unsigned` | Ja | `NULL` | UQ, FK | — |
| `managed_by_user_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `first_name` | `varchar(255)` | Nein | — | — | — |
| `last_name` | `varchar(255)` | Nein | — | — | — |
| `birth_date` | `date` | Nein | — | — | — |
| `entry_date` | `date` | Ja | `NULL` | — | — |
| `left_at` | `date` | Ja | `NULL` | — | — |
| `deceased_at` | `date` | Ja | `NULL` | — | — |
| `external_id` | `varchar(255)` | Nein | — | UQ | — |
| `city` | `varchar(255)` | Nein | — | — | — |
| `zip_code` | `varchar(255)` | Nein | — | — | — |
| `street` | `varchar(255)` | Nein | — | — | — |
| `gender` | `enum('female','male','diverse')` | Nein | — | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `account_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |

**Indizes und Unique-Constraints:**

- `members_account_id_foreign`: INDEX (`account_id`), `BTREE`.
- `members_external_id_unique`: UNIQUE (`external_id`), `BTREE`.
- `members_managed_by_user_id_foreign`: INDEX (`managed_by_user_id`), `BTREE`.
- `members_user_id_foreign`: INDEX (`user_id`), `BTREE`.
- `members_user_id_unique`: UNIQUE (`user_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `members_account_id_foreign`: (`account_id`) → `accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.
- `members_managed_by_user_id_foreign`: (`managed_by_user_id`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.
- `members_user_id_foreign`: (`user_id`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

### memberships

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `membership_type_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `started_at` | `date` | Nein | — | — | — |
| `ended_at` | `date` | Ja | `NULL` | — | — |
| `status` | `enum('active','ended','cancelled')` | Nein | `'active'` | — | — |
| `payer_member_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `calculated_amount` | `decimal(10,2)` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `memberships_membership_type_id_foreign`: INDEX (`membership_type_id`), `BTREE`.
- `memberships_payer_member_id_foreign`: INDEX (`payer_member_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `memberships_membership_type_id_foreign`: (`membership_type_id`) → `membership_types` (`id`); ON UPDATE `RESTRICT`, ON DELETE `RESTRICT`.
- `memberships_payer_member_id_foreign`: (`payer_member_id`) → `members` (`id`); ON UPDATE `RESTRICT`, ON DELETE `RESTRICT`.

### membership_member

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `membership_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `member_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `role` | `enum('participant','payer')` | Nein | `'participant'` | — | — |
| `amount_override` | `decimal(10,2)` | Ja | `NULL` | — | — |
| `joined_at` | `date` | Nein | — | — | — |
| `left_at` | `date` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `membership_member_membership_id_member_id_unique`: UNIQUE (`membership_id`, `member_id`), `BTREE`.
- `membership_member_member_id_foreign`: INDEX (`member_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `membership_member_membership_id_foreign`: (`membership_id`) → `memberships` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `membership_member_member_id_foreign`: (`member_id`) → `members` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### membership_payments

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `membership_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `due_date` | `date` | Nein | — | — | — |
| `period_start` | `date` | Ja | `NULL` | — | — |
| `period_end` | `date` | Ja | `NULL` | — | — |
| `amount` | `decimal(10,2)` | Nein | — | — | — |
| `status` | `enum('pending','collected','failed','cancelled')` | Nein | `'pending'` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `membership_payments_membership_id_foreign`: INDEX (`membership_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `membership_payments_membership_id_foreign`: (`membership_id`) → `memberships` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### membership_types

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | — | — |
| `slug` | `varchar(255)` | Nein | — | UQ | — |
| `base_amount` | `decimal(10,2)` | Nein | — | — | — |
| `billing_mode` | `enum('recurring','one_time')` | Nein | — | — | — |
| `billing_interval` | `enum('monthly','quarterly','semi_annual','annual')` | Ja | `'monthly'` | — | — |
| `conditions` | `longtext` | Ja | `NULL` | — | — |
| `active` | `tinyint(1)` | Nein | `1` | — | — |
| `is_club_membership` | `tinyint(1)` | Nein | `0` | — | — |
| `sort_order` | `int(10) unsigned` | Nein | `0` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `membership_types_slug_unique`: UNIQUE (`slug`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

**Checks laut `SHOW CREATE TABLE`:**

- `conditions`: `json_valid(conditions)`.

### member_groups

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | UQ | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `member_groups_name_unique`: UNIQUE (`name`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### member_group_member

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `member_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `member_group_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `member_group_member_member_group_id_foreign`: INDEX (`member_group_id`), `BTREE`.
- `member_group_member_member_id_member_group_id_unique`: UNIQUE (`member_id`, `member_group_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `member_group_member_member_group_id_foreign`: (`member_group_id`) → `member_groups` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `member_group_member_member_id_foreign`: (`member_id`) → `members` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### member_status_history

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `member_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `action` | `enum('joined','exited','reactivated','deceased')` | Nein | — | — | — |
| `action_date` | `date` | Nein | — | — | — |
| `note` | `text` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `member_status_history_member_id_foreign`: INDEX (`member_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `member_status_history_member_id_foreign`: (`member_id`) → `members` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### migrations

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `int(10) unsigned` | Nein | — | PK | `auto_increment` |
| `migration` | `varchar(255)` | Nein | — | — | — |
| `batch` | `int(11)` | Nein | — | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### model_has_permissions

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `permission_id` | `bigint(20) unsigned` | Nein | — | PK, FK | — |
| `model_type` | `varchar(255)` | Nein | — | PK | — |
| `model_id` | `bigint(20) unsigned` | Nein | — | PK | — |

**Indizes und Unique-Constraints:**

- `model_has_permissions_model_id_model_type_index`: INDEX (`model_id`, `model_type`), `BTREE`.
- `PRIMARY`: PK (`permission_id`, `model_id`, `model_type`), `BTREE`.

**Fremdschlüssel:**

- `model_has_permissions_permission_id_foreign`: (`permission_id`) → `permissions` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### model_has_roles

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `role_id` | `bigint(20) unsigned` | Nein | — | PK, FK | — |
| `model_type` | `varchar(255)` | Nein | — | PK | — |
| `model_id` | `bigint(20) unsigned` | Nein | — | PK | — |

**Indizes und Unique-Constraints:**

- `model_has_roles_model_id_model_type_index`: INDEX (`model_id`, `model_type`), `BTREE`.
- `PRIMARY`: PK (`role_id`, `model_id`, `model_type`), `BTREE`.

**Fremdschlüssel:**

- `model_has_roles_role_id_foreign`: (`role_id`) → `roles` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### news_areas

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `key` | `varchar(255)` | Nein | — | UQ | — |
| `name` | `varchar(255)` | Nein | — | UQ | — |
| `is_active` | `tinyint(1)` | Nein | `1` | — | — |
| `sort_order` | `int(10) unsigned` | Nein | `0` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `news_areas_key_unique`: UNIQUE (`key`), `BTREE`.
- `news_areas_name_unique`: UNIQUE (`name`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### news_items

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `news_area_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `created_by` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `title` | `varchar(255)` | Nein | — | — | — |
| `message` | `text` | Nein | — | — | — |
| `is_important` | `tinyint(1)` | Nein | `0` | — | — |
| `published_at` | `timestamp` | Nein | `current_timestamp()` | — | `on update current_timestamp()` |
| `sent_at` | `timestamp` | Ja | `NULL` | — | — |
| `show_in_blog` | `tinyint(1)` | Nein | `1` | — | — |
| `send_mail` | `tinyint(1)` | Nein | `1` | — | — |
| `tags` | `longtext` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `news_items_created_by_foreign`: INDEX (`created_by`), `BTREE`.
- `news_items_news_area_id_published_at_index`: INDEX (`news_area_id`, `published_at`), `BTREE`.
- `news_items_published_at_index`: INDEX (`published_at`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `news_items_created_by_foreign`: (`created_by`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.
- `news_items_news_area_id_foreign`: (`news_area_id`) → `news_areas` (`id`); ON UPDATE `CASCADE`, ON DELETE `RESTRICT`.

**Checks laut `SHOW CREATE TABLE`:**

- `tags`: `json_valid(tags)`.

### orders

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `account_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `user_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `status` | `varchar(255)` | Nein | `'draft'` | — | — |
| `customer_name` | `varchar(255)` | Ja | `NULL` | — | — |
| `customer_email` | `varchar(255)` | Nein | — | — | — |
| `currency` | `char(3)` | Nein | `'EUR'` | — | — |
| `subtotal_amount` | `decimal(10,2)` | Nein | `0.00` | — | — |
| `total_amount` | `decimal(10,2)` | Nein | `0.00` | — | — |
| `paid_at` | `timestamp` | Ja | `NULL` | — | — |
| `canceled_at` | `timestamp` | Ja | `NULL` | — | — |
| `meta` | `longtext` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `orders_account_id_foreign`: INDEX (`account_id`), `BTREE`.
- `orders_customer_email_index`: INDEX (`customer_email`), `BTREE`.
- `orders_status_index`: INDEX (`status`), `BTREE`.
- `orders_user_id_foreign`: INDEX (`user_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `orders_account_id_foreign`: (`account_id`) → `accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.
- `orders_user_id_foreign`: (`user_id`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

**Checks laut `SHOW CREATE TABLE`:**

- `meta`: `json_valid(meta)`.

### order_items

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `order_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `product_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `product_type` | `varchar(255)` | Nein | — | — | — |
| `product_name` | `varchar(255)` | Nein | — | — | — |
| `quantity` | `int(10) unsigned` | Nein | `1` | — | — |
| `unit_price` | `decimal(10,2)` | Nein | — | — | — |
| `total_price` | `decimal(10,2)` | Nein | — | — | — |
| `meta` | `longtext` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `order_items_order_id_foreign`: INDEX (`order_id`), `BTREE`.
- `order_items_product_id_foreign`: INDEX (`product_id`), `BTREE`.
- `order_items_product_type_index`: INDEX (`product_type`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `order_items_order_id_foreign`: (`order_id`) → `orders` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `order_items_product_id_foreign`: (`product_id`) → `products` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

**Checks laut `SHOW CREATE TABLE`:**

- `meta`: `json_valid(meta)`.

### password_reset_tokens

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `email` | `varchar(255)` | Nein | — | PK | — |
| `token` | `varchar(255)` | Nein | — | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`email`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### payments

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `amount` | `decimal(10,2)` | Nein | — | — | — |
| `currency` | `char(3)` | Nein | `'EUR'` | — | — |
| `method` | `varchar(255)` | Nein | — | — | — |
| `provider` | `varchar(255)` | Ja | `NULL` | — | — |
| `provider_payment_id` | `varchar(255)` | Ja | `NULL` | UQ | — |
| `checkout_url` | `varchar(255)` | Ja | `NULL` | — | — |
| `status` | `enum('open','pending','paid','canceled','expired','failed')` | Nein | `'open'` | — | — |
| `paid_at` | `timestamp` | Ja | `NULL` | — | — |
| `failed_at` | `timestamp` | Ja | `NULL` | — | — |
| `canceled_at` | `timestamp` | Ja | `NULL` | — | — |
| `source_type` | `varchar(255)` | Nein | — | — | — |
| `source_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `payment_run_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `bank_account_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `reference` | `varchar(255)` | Ja | `NULL` | — | — |
| `meta` | `longtext` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `payments_bank_account_id_foreign`: INDEX (`bank_account_id`), `BTREE`.
- `payments_payment_run_id_foreign`: INDEX (`payment_run_id`), `BTREE`.
- `payments_provider_payment_id_unique`: UNIQUE (`provider_payment_id`), `BTREE`.
- `payments_source_type_source_id_index`: INDEX (`source_type`, `source_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `payments_bank_account_id_foreign`: (`bank_account_id`) → `bank_accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.
- `payments_payment_run_id_foreign`: (`payment_run_id`) → `payment_runs` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

**Checks laut `SHOW CREATE TABLE`:**

- `meta`: `json_valid(meta)`.

### payment_runs

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `reference` | `varchar(255)` | Nein | — | UQ | — |
| `execution_date` | `date` | Nein | — | — | — |
| `status` | `enum('draft','submitted','completed','cancelled')` | Nein | `'draft'` | — | — |
| `total_amount` | `decimal(10,2)` | Nein | `0.00` | — | — |
| `payment_count` | `int(11)` | Nein | `0` | — | — |
| `notes` | `text` | Ja | `NULL` | — | — |
| `created_by` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `submitted_at` | `timestamp` | Ja | `NULL` | — | — |
| `completed_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `payment_runs_created_by_foreign`: INDEX (`created_by`), `BTREE`.
- `payment_runs_execution_date_index`: INDEX (`execution_date`), `BTREE`.
- `payment_runs_reference_unique`: UNIQUE (`reference`), `BTREE`.
- `payment_runs_status_index`: INDEX (`status`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- `payment_runs_created_by_foreign`: (`created_by`) → `users` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.

### permissions

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | UQ | — |
| `guard_name` | `varchar(255)` | Nein | — | UQ | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `permissions_name_guard_name_unique`: UNIQUE (`name`, `guard_name`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### personal_access_tokens

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `tokenable_type` | `varchar(255)` | Nein | — | — | — |
| `tokenable_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `name` | `text` | Nein | — | — | — |
| `token` | `varchar(64)` | Nein | — | UQ | — |
| `abilities` | `text` | Ja | `NULL` | — | — |
| `last_used_at` | `timestamp` | Ja | `NULL` | — | — |
| `expires_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `personal_access_tokens_expires_at_index`: INDEX (`expires_at`), `BTREE`.
- `personal_access_tokens_tokenable_type_tokenable_id_index`: INDEX (`tokenable_type`, `tokenable_id`), `BTREE`.
- `personal_access_tokens_token_unique`: UNIQUE (`token`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### products

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `type` | `varchar(255)` | Nein | — | — | — |
| `sku` | `varchar(255)` | Nein | — | UQ | — |
| `name` | `varchar(255)` | Nein | — | — | — |
| `description` | `text` | Ja | `NULL` | — | — |
| `price` | `decimal(10,2)` | Nein | — | — | — |
| `currency` | `char(3)` | Nein | `'EUR'` | — | — |
| `is_active` | `tinyint(1)` | Nein | `1` | — | — |
| `meta` | `longtext` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `products_sku_unique`: UNIQUE (`sku`), `BTREE`.
- `products_type_is_active_index`: INDEX (`type`, `is_active`), `BTREE`.

**Fremdschlüssel:**

- Keine.

**Checks laut `SHOW CREATE TABLE`:**

- `meta`: `json_valid(meta)`.

### push_subscriptions

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `subscribable_type` | `varchar(255)` | Nein | — | — | — |
| `subscribable_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `endpoint` | `varchar(500)` | Nein | — | UQ | — |
| `public_key` | `varchar(255)` | Ja | `NULL` | — | — |
| `auth_token` | `varchar(255)` | Ja | `NULL` | — | — |
| `content_encoding` | `varchar(255)` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `push_subscriptions_endpoint_unique`: UNIQUE (`endpoint`), `BTREE`.
- `push_subscriptions_subscribable_morph_idx`: INDEX (`subscribable_type`, `subscribable_id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### refunds

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `payment_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `amount` | `decimal(10,2)` | Nein | — | — | — |
| `currency` | `varchar(3)` | Nein | `'EUR'` | — | — |
| `status` | `enum('queued','pending','processing','refunded','failed','canceled')` | Nein | `'queued'` | — | — |
| `provider_refund_id` | `varchar(255)` | Ja | `NULL` | UQ | — |
| `completed_at` | `timestamp` | Ja | `NULL` | — | — |
| `failed_at` | `timestamp` | Ja | `NULL` | — | — |
| `canceled_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `refunds_payment_id_index`: INDEX (`payment_id`), `BTREE`.
- `refunds_provider_refund_id_unique`: UNIQUE (`provider_refund_id`), `BTREE`.
- `refunds_status_index`: INDEX (`status`), `BTREE`.

**Fremdschlüssel:**

- `refunds_payment_id_foreign`: (`payment_id`) → `payments` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### roles

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | UQ | — |
| `guard_name` | `varchar(255)` | Nein | — | UQ | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `roles_name_guard_name_unique`: UNIQUE (`name`, `guard_name`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### role_has_permissions

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `permission_id` | `bigint(20) unsigned` | Nein | — | PK, FK | — |
| `role_id` | `bigint(20) unsigned` | Nein | — | PK, FK | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`permission_id`, `role_id`), `BTREE`.
- `role_has_permissions_role_id_foreign`: INDEX (`role_id`), `BTREE`.

**Fremdschlüssel:**

- `role_has_permissions_permission_id_foreign`: (`permission_id`) → `permissions` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `role_has_permissions_role_id_foreign`: (`role_id`) → `roles` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

### sessions

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `varchar(255)` | Nein | — | PK | — |
| `user_id` | `bigint(20) unsigned` | Ja | `NULL` | — | — |
| `ip_address` | `varchar(45)` | Ja | `NULL` | — | — |
| `user_agent` | `text` | Ja | `NULL` | — | — |
| `payload` | `longtext` | Nein | — | — | — |
| `last_activity` | `int(11)` | Nein | — | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `sessions_last_activity_index`: INDEX (`last_activity`), `BTREE`.
- `sessions_user_id_index`: INDEX (`user_id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### sport_types

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | UQ | — |
| `description` | `text` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `sport_types_name_unique`: UNIQUE (`name`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### transactions

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `payable_type` | `varchar(255)` | Nein | — | — | — |
| `payable_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `wallet_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `type` | `enum('deposit','withdraw')` | Nein | — | — | — |
| `amount` | `decimal(64,0)` | Nein | — | — | — |
| `confirmed` | `tinyint(1)` | Nein | — | — | — |
| `meta` | `longtext` | Ja | `NULL` | — | — |
| `uuid` | `char(36)` | Nein | — | UQ | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `deleted_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `payable_confirmed_ind`: INDEX (`payable_type`, `payable_id`, `confirmed`), `BTREE`.
- `payable_type_confirmed_ind`: INDEX (`payable_type`, `payable_id`, `type`, `confirmed`), `BTREE`.
- `payable_type_ind`: INDEX (`payable_type`, `payable_id`, `type`), `BTREE`.
- `payable_type_payable_id_ind`: INDEX (`payable_type`, `payable_id`), `BTREE`.
- `PRIMARY`: PK (`id`), `BTREE`.
- `transactions_payable_type_payable_id_index`: INDEX (`payable_type`, `payable_id`), `BTREE`.
- `transactions_type_index`: INDEX (`type`), `BTREE`.
- `transactions_uuid_unique`: UNIQUE (`uuid`), `BTREE`.
- `transactions_wallet_id_foreign`: INDEX (`wallet_id`), `BTREE`.

**Fremdschlüssel:**

- `transactions_wallet_id_foreign`: (`wallet_id`) → `wallets` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

**Checks laut `SHOW CREATE TABLE`:**

- `meta`: `json_valid(meta)`.

### transfers

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `from_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `to_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `status` | `enum('exchange','transfer','paid','refund','gift')` | Nein | `'transfer'` | — | — |
| `status_last` | `enum('exchange','transfer','paid','refund','gift')` | Ja | `NULL` | — | — |
| `deposit_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `withdraw_id` | `bigint(20) unsigned` | Nein | — | FK | — |
| `discount` | `decimal(64,0)` | Nein | `0` | — | — |
| `fee` | `decimal(64,0)` | Nein | `0` | — | — |
| `extra` | `longtext` | Ja | `NULL` | — | — |
| `uuid` | `char(36)` | Nein | — | UQ | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `deleted_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `transfers_deposit_id_foreign`: INDEX (`deposit_id`), `BTREE`.
- `transfers_from_id_index`: INDEX (`from_id`), `BTREE`.
- `transfers_to_id_index`: INDEX (`to_id`), `BTREE`.
- `transfers_uuid_unique`: UNIQUE (`uuid`), `BTREE`.
- `transfers_withdraw_id_foreign`: INDEX (`withdraw_id`), `BTREE`.

**Fremdschlüssel:**

- `transfers_deposit_id_foreign`: (`deposit_id`) → `transactions` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.
- `transfers_withdraw_id_foreign`: (`withdraw_id`) → `transactions` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

**Checks laut `SHOW CREATE TABLE`:**

- `extra`: `json_valid(extra)`.

### users

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `name` | `varchar(255)` | Nein | — | — | — |
| `email` | `varchar(255)` | Nein | — | UQ | — |
| `email_verified_at` | `timestamp` | Ja | `NULL` | — | — |
| `receives_news` | `tinyint(1)` | Nein | `0` | — | — |
| `receives_push` | `tinyint(1)` | Nein | `1` | — | — |
| `password` | `varchar(255)` | Nein | — | — | — |
| `two_factor_secret` | `text` | Ja | `NULL` | — | — |
| `two_factor_recovery_codes` | `text` | Ja | `NULL` | — | — |
| `two_factor_confirmed_at` | `timestamp` | Ja | `NULL` | — | — |
| `remember_token` | `varchar(100)` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `member_requested` | `tinyint(1)` | Nein | `0` | — | — |
| `loyalty_points` | `int(10) unsigned` | Nein | `0` | — | — |
| `loyalty_account_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |
| `account_id` | `bigint(20) unsigned` | Ja | `NULL` | FK | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `users_account_id_foreign`: INDEX (`account_id`), `BTREE`.
- `users_email_unique`: UNIQUE (`email`), `BTREE`.
- `users_loyalty_account_id_foreign`: INDEX (`loyalty_account_id`), `BTREE`.

**Fremdschlüssel:**

- `users_account_id_foreign`: (`account_id`) → `accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `SET NULL`.
- `users_loyalty_account_id_foreign`: (`loyalty_account_id`) → `loyalty_accounts` (`id`); ON UPDATE `RESTRICT`, ON DELETE `RESTRICT`.

### vouchers

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `code` | `varchar(64)` | Nein | — | UQ | — |
| `model_type` | `varchar(255)` | Nein | — | — | — |
| `model_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `data` | `text` | Ja | `NULL` | — | — |
| `expires_at` | `timestamp` | Ja | `NULL` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `vouchers_code_unique`: UNIQUE (`code`), `BTREE`.
- `vouchers_model_type_model_id_index`: INDEX (`model_type`, `model_id`), `BTREE`.

**Fremdschlüssel:**

- Keine.

### wallets

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `holder_type` | `varchar(255)` | Nein | — | UQ | — |
| `holder_id` | `bigint(20) unsigned` | Nein | — | UQ | — |
| `name` | `varchar(255)` | Nein | — | — | — |
| `slug` | `varchar(255)` | Nein | — | UQ | — |
| `uuid` | `char(36)` | Nein | — | UQ | — |
| `description` | `varchar(255)` | Ja | `NULL` | — | — |
| `meta` | `longtext` | Ja | `NULL` | — | — |
| `balance` | `decimal(64,0)` | Nein | `0` | — | — |
| `decimal_places` | `smallint(5) unsigned` | Nein | `2` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |
| `deleted_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `wallets_holder_type_holder_id_index`: INDEX (`holder_type`, `holder_id`), `BTREE`.
- `wallets_holder_type_holder_id_slug_unique`: UNIQUE (`holder_type`, `holder_id`, `slug`), `BTREE`.
- `wallets_slug_index`: INDEX (`slug`), `BTREE`.
- `wallets_uuid_unique`: UNIQUE (`uuid`), `BTREE`.

**Fremdschlüssel:**

- Keine.

**Checks laut `SHOW CREATE TABLE`:**

- `meta`: `json_valid(meta)`.

### wallet_purchases

Engine: `InnoDB`; Tabellen-Collation: `utf8mb4_unicode_ci`.

| Spalte | Typ | Nullable | Default | Schlüssel | Extra |
|---|---|---|---|---|---|
| `id` | `bigint(20) unsigned` | Nein | — | PK | `auto_increment` |
| `transfer_id` | `bigint(20) unsigned` | Nein | — | UQ, FK | — |
| `from_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `to_id` | `bigint(20) unsigned` | Nein | — | — | — |
| `status` | `enum('exchange','transfer','paid','refund','gift')` | Nein | `'transfer'` | — | — |
| `created_at` | `timestamp` | Ja | `NULL` | — | — |
| `updated_at` | `timestamp` | Ja | `NULL` | — | — |

**Indizes und Unique-Constraints:**

- `PRIMARY`: PK (`id`), `BTREE`.
- `wallet_purchases_from_to_status_id`: INDEX (`from_id`, `to_id`, `status`, `id`), `BTREE`.
- `wallet_purchases_to_status_id`: INDEX (`to_id`, `status`, `id`), `BTREE`.
- `wallet_purchases_transfer_id_unique`: UNIQUE (`transfer_id`), `BTREE`.

**Fremdschlüssel:**

- `wallet_purchases_transfer_id_foreign`: (`transfer_id`) → `transfers` (`id`); ON UPDATE `RESTRICT`, ON DELETE `CASCADE`.

## Eloquent-Models

Die Liste enthält die zur Laufzeit ermittelten `$fillable`, `$casts` und die in Projekt-Models oder ihren Traits erkannten Beziehungen. Ein leeres `$fillable` bedeutet keine explizit freigegebenen Felder, nicht „alle Felder freigegeben“; `$guarded` ist deshalb mit aufgeführt. `id: int` kann von Eloquent ergänzt sein. Traits können weitere Beziehungen bereitstellen.

### [Account](../app/Models/Accounting/Account.php) → `accounts`

- Fillable: keine.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model:
  - `users()`: `HasMany` → `App\Models\User` / `users`.
  - `members()`: `HasMany` → `App\Models\Member\Member` / `members`.
  - `cards()`: `HasMany` → `App\Models\Member\Card` / `cards`.
  - `orders()`: `HasMany` → `App\Models\Shop\Order` / `orders`.
  - `redeemedVouchers()`: `BelongsToMany` → `BeyondCode\Vouchers\Models\Voucher` / `vouchers`; Pivot `account_voucher`.
  - `vouchers()`: `MorphMany` → `BeyondCode\Vouchers\Models\Voucher` / `vouchers`.

### [AppleWalletDevice](../app/Models/AppleWalletDevice.php) → `apple_wallet_devices`

- Fillable: `device_library_identifier`, `push_token`, `pass_type_identifier`, `serial_number`, `auth_token`.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model: keine.

### [CheckinToken](../app/Models/CheckinToken.php) → `checkin_tokens`

- Fillable: `token`, `revoked_at`.
- Guarded: `*`.
- Casts: `id`: `int`, `revoked_at`: `datetime`.
- Beziehungen im Model:
  - `tokenable()`: `MorphTo` → Ziel abhängig vom gespeicherten Typ.

### [Coach](../app/Models/Coach/Coach.php) → `coaches`

- Fillable: `user_id`, `name`, `active`.
- Guarded: `*`.
- Casts: `id`: `int`, `active`: `boolean`.
- Beziehungen im Model:
  - `user()`: `BelongsTo` → `App\Models\User` / `users`.
  - `courses()`: kann nicht aufgelöst werden (`Error: Class "App\Models\Coach\Course" not found`).
  - `compensationTiers()`: `HasMany` → `App\Models\Coach\CoachCompensationTier` / `coach_compensation_tiers`.
  - `monthlyBillings()`: `HasMany` → `App\Models\Coach\CoachMonthlyBilling` / `coach_monthly_billings`.

### [CoachCompensationTier](../app/Models/Coach/CoachCompensationTier.php) → `coach_compensation_tiers`

- Fillable: `coach_id`, `min_participants`, `max_participants`, `compensation`, `sort_order`.
- Guarded: `*`.
- Casts: `id`: `int`, `compensation`: `decimal:2`, `min_participants`: `integer`, `max_participants`: `integer`, `sort_order`: `integer`.
- Beziehungen im Model:
  - `coach()`: `BelongsTo` → `App\Models\Coach\Coach` / `coaches`.

### [CoachMonthlyBilling](../app/Models/Coach/CoachMonthlyBilling.php) → `coach_monthly_billings`

- Fillable: `coach_id`, `year`, `month`, `period_start`, `period_end`, `total_slots`, `total_compensation`, `status`, `mail_recipient`, `mail_sent_at`, `notes`.
- Guarded: `*`.
- Casts: `id`: `int`, `period_start`: `date`, `period_end`: `date`, `mail_sent_at`: `datetime`, `total_compensation`: `decimal:2`.
- Beziehungen im Model:
  - `coach()`: `BelongsTo` → `App\Models\Coach\Coach` / `coaches`.
  - `items()`: `HasMany` → `App\Models\Coach\CoachMonthlyBillingItem` / `coach_monthly_billing_items`.

### [CoachMonthlyBillingItem](../app/Models/Coach/CoachMonthlyBillingItem.php) → `coach_monthly_billing_items`

- Fillable: `coach_monthly_billing_id`, `course_slot_id`, `date`, `course_title`, `start_time`, `end_time`, `participant_count`, `compensation`.
- Guarded: `*`.
- Casts: `id`: `int`, `date`: `date`, `start_time`: `datetime:H:i`, `end_time`: `datetime:H:i`, `compensation`: `decimal:2`.
- Beziehungen im Model:
  - `billing()`: `BelongsTo` → `App\Models\Coach\CoachMonthlyBilling` / `coach_monthly_billings`.
  - `slot()`: `BelongsTo` → `App\Models\Course\CourseSlot` / `course_slots`.

### [Course](../app/Models/Course/Course.php) → `courses`

- Fillable: `title`, `description`, `booking_type`, `price`, `capacity`, `coach_id`, `location`, `address`, `member_discount`, `difficulty_level`, `allowed_wallet_slugs`.
- Guarded: `*`.
- Casts: `id`: `int`, `member_discount`: `decimal:2`, `allowed_wallet_slugs`: `array`.
- Beziehungen im Model:
  - `sportTypes()`: `BelongsToMany` → `App\Models\Course\SportType` / `sport_types`; Pivot `course_sport_type`.
  - `equipmentItems()`: `BelongsToMany` → `App\Models\Course\EquipmentItem` / `equipment_items`; Pivot `course_equipment`.
  - `slots()`: `HasMany` → `App\Models\Course\CourseSlot` / `course_slots`.
  - `bookings()`: `HasMany` → `App\Models\Course\CourseBooking` / `course_bookings`.
  - `coach()`: `BelongsTo` → `App\Models\Coach\Coach` / `coaches`.

### [CourseBooking](../app/Models/Course/CourseBooking.php) → `course_bookings`

- Fillable: `user_id`, `course_id`, `total_price`, `status`, `payment_status`, `payment_transaction_id`, `booking_type`, `checkout_url`, `redeemed_points`, `points_restored`, `coupon_code`, `coupon_discount`, `coupon_usage_id`.
- Guarded: `*`.
- Casts: `id`: `int`, `total_price`: `decimal:2`, `coupon_discount`: `decimal:2`.
- Beziehungen im Model:
  - `user()`: `BelongsTo` → `App\Models\User` / `users`.
  - `course()`: `BelongsTo` → `App\Models\Course\Course` / `courses`.
  - `bookingSlots()`: `HasMany` → `App\Models\Course\CourseBookingSlot` / `course_booking_slots`.
  - `refunds()`: `HasMany` → `App\Models\Course\CourseBookingRefund` / `course_booking_refunds`.
  - `payments()`: `MorphMany` → `App\Models\Payment\Payment` / `payments`.

### [CourseBookingRefund](../app/Models/Course/CourseBookingRefund.php) → `course_booking_refunds`

- Fillable: `course_booking_id`, `amount`, `reason`, `status`, `payment_refund_id`, `refunded_at`.
- Guarded: `*`.
- Casts: `id`: `int`, `refunded_at`: `datetime`.
- Beziehungen im Model:
  - `booking()`: `BelongsTo` → `App\Models\Course\CourseBooking` / `course_bookings`.

### [CourseBookingSlot](../app/Models/Course/CourseBookingSlot.php) → `course_booking_slots`

- Fillable: `course_booking_id`, `course_slot_id`, `price`, `coupon_refund_price`, `status`, `checked_in_at`.
- Guarded: `*`.
- Casts: `id`: `int`, `price`: `decimal:2`, `coupon_refund_price`: `decimal:2`, `checked_in_at`: `datetime`.
- Beziehungen im Model:
  - `booking()`: `BelongsTo` → `App\Models\Course\CourseBooking` / `course_bookings`.
  - `slot()`: `BelongsTo` → `App\Models\Course\CourseSlot` / `course_slots`.

### [CourseSlot](../app/Models/Course/CourseSlot.php) → `course_slots`

- Fillable: `course_id`, `date`, `start_time`, `end_time`, `price`, `capacity`, `min_participants`, `status`, `rescheduled_at`.
- Guarded: `*`.
- Casts: `id`: `int`, `date`: `date`, `start_time`: `datetime:H:i`, `end_time`: `datetime:H:i`, `rescheduled_at`: `datetime`, `price`: `decimal:2`.
- Beziehungen im Model:
  - `course()`: `BelongsTo` → `App\Models\Course\Course` / `courses`.
  - `bookingSlots()`: `HasMany` → `App\Models\Course\CourseBookingSlot` / `course_booking_slots`.
  - `billingItem()`: `HasOne` → `App\Models\Coach\CoachMonthlyBillingItem` / `coach_monthly_billing_items`.
  - `reminders()`: `HasMany` → `App\Models\Course\CourseSlotReminder` / `course_slot_reminders`.

### [CourseSlotReminder](../app/Models/Course/CourseSlotReminder.php) → `course_slot_reminders`

- Fillable: `course_slot_id`, `minutes_before`, `type`, `sent_at`.
- Guarded: `*`.
- Casts: `id`: `int`, `sent_at`: `datetime`.
- Beziehungen im Model:
  - `slot()`: `BelongsTo` → `App\Models\Course\CourseSlot` / `course_slots`.

### [EquipmentItem](../app/Models/Course/EquipmentItem.php) → `equipment_items`

- Fillable: `name`, `description`.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model:
  - `courses()`: `BelongsToMany` → `App\Models\Course\Course` / `courses`; Pivot `course_equipment`.

### [SportType](../app/Models/Course/SportType.php) → `sport_types`

- Fillable: `name`, `description`.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model:
  - `courses()`: `BelongsToMany` → `App\Models\Course\Course` / `courses`; Pivot `course_sport_type`.

### [LoyaltyAccount](../app/Models/Loyalty/LoyaltyAccount.php) → `loyalty_accounts`

- Fillable: `type`.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model:
  - `transactions()`: `HasMany` → `App\Models\Loyalty\LoyaltyPointTransaction` / `loyalty_point_transactions`.
  - `user()`: `HasOne` → `App\Models\User` / `users`.
  - `cards()`: `HasMany` → `App\Models\Member\Card` / `cards`.

### [LoyaltyPointTransaction](../app/Models/Loyalty/LoyaltyPointTransaction.php) → `loyalty_point_transactions`

- Fillable: `loyalty_account_id`, `points`, `type`, `origin`, `source_type`, `source_id`, `description`, `balance_after`.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model:
  - `account()`: `BelongsTo` → `App\Models\Loyalty\LoyaltyAccount` / `loyalty_accounts`.

### [BankAccount](../app/Models/Member/BankAccount.php) → `bank_accounts`

- Fillable: `member_id`, `iban`, `bic`, `account_holder`, `mandate_reference`, `mandate_signed_at`, `is_default`, `status`.
- Guarded: `*`.
- Casts: `id`: `int`, `iban`: `encrypted`, `bic`: `encrypted`, `account_holder`: `encrypted`, `mandate_signed_at`: `date`, `is_default`: `boolean`.
- Beziehungen im Model:
  - `member()`: `BelongsTo` → `App\Models\Member\Member` / `members`.
  - `payments()`: `HasMany` → `App\Models\Payment\Payment` / `payments`.

### [Card](../app/Models/Member/Card.php) → `cards`

- Fillable: `member_id`, `account_id`, `active`, `revoked_at`, `loyalty_account_id`.
- Guarded: `*`.
- Casts: `id`: `int`, `active`: `boolean`, `revoked_at`: `datetime`.
- Beziehungen im Model:
  - `loyaltyAccount()`: `BelongsTo` → `App\Models\Loyalty\LoyaltyAccount` / `loyalty_accounts`.
  - `member()`: `BelongsTo` → `App\Models\Member\Member` / `members`.
  - `account()`: `BelongsTo` → `App\Models\Accounting\Account` / `accounts`.
  - `checkinToken()`: `MorphOne` → `App\Models\CheckinToken` / `checkin_tokens`.

### [Department](../app/Models/Member/Department.php) → `departments`

- Fillable: `name`, `blsv_id`.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model:
  - `members()`: `BelongsToMany` → `App\Models\Member\Member` / `members`; Pivot `department_member`.

### [Family](../app/Models/Member/Family.php) → `families`

- Fillable: `name`.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model:
  - `members()`: `BelongsToMany` → `App\Models\Member\Member` / `members`; Pivot `family_member`.
  - `allMembers()`: `BelongsToMany` → `App\Models\Member\Member` / `members`; Pivot `family_member`.

### [Member](../app/Models/Member/Member.php) → `members`

- Fillable: `user_id`, `managed_by_user_id`, `account_id`, `first_name`, `last_name`, `entry_date`, `left_at`, `deceased_at`, `external_id`, `city`, `zip_code`, `street`, `gender`, `birth_date`.
- Guarded: `*`.
- Casts: `id`: `int`, `entry_date`: `date`, `left_at`: `date`, `deceased_at`: `date`, `birth_date`: `date`.
- Beziehungen im Model:
  - `account()`: `BelongsTo` → `App\Models\Accounting\Account` / `accounts`.
  - `user()`: `BelongsTo` → `App\Models\User` / `users`.
  - `manager()`: `BelongsTo` → `App\Models\User` / `users`.
  - `cards()`: `HasMany` → `App\Models\Member\Card` / `cards`.
  - `groups()`: `BelongsToMany` → `App\Models\Member\MemberGroup` / `member_groups`; Pivot `member_group_member`.
  - `departments()`: `BelongsToMany` → `App\Models\Member\Department` / `departments`; Pivot `department_member`.
  - `statusHistory()`: `HasMany` → `App\Models\Member\MemberStatusHistory` / `member_status_history`.
  - `families()`: `BelongsToMany` → `App\Models\Member\Family` / `families`; Pivot `family_member`.
  - `memberships()`: `BelongsToMany` → `App\Models\Member\Membership` / `memberships`; Pivot `membership_member`.
  - `payingMemberships()`: `HasMany` → `App\Models\Member\Membership` / `memberships`.
  - `bankAccounts()`: `HasMany` → `App\Models\Member\BankAccount` / `bank_accounts`.

### [MemberGroup](../app/Models/Member/MemberGroup.php) → `member_groups`

- Fillable: `name`.
- Guarded: `*`.
- Casts: `id`: `int`.
- Beziehungen im Model:
  - `members()`: `BelongsToMany` → `App\Models\Member\Member` / `members`; Pivot `member_group_member`.

### [Membership](../app/Models/Member/Membership.php) → `memberships`

- Fillable: `membership_type_id`, `started_at`, `ended_at`, `status`, `payer_member_id`, `calculated_amount`.
- Guarded: `*`.
- Casts: `id`: `int`, `started_at`: `date`, `ended_at`: `date`, `calculated_amount`: `decimal:2`.
- Beziehungen im Model:
  - `type()`: `BelongsTo` → `App\Models\Member\MembershipType` / `membership_types`.
  - `members()`: `BelongsToMany` → `App\Models\Member\Member` / `members`; Pivot `membership_member`.
  - `payer()`: `BelongsTo` → `App\Models\Member\Member` / `members`.
  - `payments()`: `HasMany` → `App\Models\Payment\MembershipPayment` / `membership_payments`.

### [MembershipType](../app/Models/Member/MembershipType.php) → `membership_types`

- Fillable: `name`, `slug`, `base_amount`, `billing_mode`, `billing_interval`, `conditions`, `active`, `is_club_membership`, `sort_order`.
- Guarded: `*`.
- Casts: `id`: `int`, `base_amount`: `decimal:2`, `conditions`: `array`, `active`: `boolean`, `is_club_membership`: `boolean`.
- Beziehungen im Model:
  - `memberships()`: `HasMany` → `App\Models\Member\Membership` / `memberships`.

### [MemberStatusHistory](../app/Models/Member/MemberStatusHistory.php) → `member_status_history`

- Fillable: `member_id`, `action`, `action_date`, `note`.
- Guarded: `*`.
- Casts: `id`: `int`, `action_date`: `date`.
- Beziehungen im Model:
  - `member()`: `BelongsTo` → `App\Models\Member\Member` / `members`.

### [NewsArea](../app/Models/News/NewsArea.php) → `news_areas`

- Fillable: `key`, `name`, `is_active`, `sort_order`.
- Guarded: `*`.
- Casts: `id`: `int`, `is_active`: `boolean`.
- Beziehungen im Model:
  - `newsItems()`: `HasMany` → `App\Models\News\NewsItem` / `news_items`.

### [NewsItem](../app/Models/News/NewsItem.php) → `news_items`

- Fillable: `news_area_id`, `created_by`, `title`, `message`, `is_important`, `published_at`, `sent_at`, `tags`, `show_in_blog`, `send_mail`.
- Guarded: `*`.
- Casts: `id`: `int`, `is_important`: `boolean`, `published_at`: `datetime`, `sent_at`: `datetime`, `tags`: `array`, `show_in_blog`: `boolean`, `send_mail`: `boolean`.
- Beziehungen im Model:
  - `area()`: `BelongsTo` → `App\Models\News\NewsArea` / `news_areas`.
  - `creator()`: `BelongsTo` → `App\Models\User` / `users`.

### [JournalEntry](../app/Models/Payment/JournalEntry.php) → `journal_entries`

- Fillable: `entry_date`, `entry_type`, `reference`, `description`, `amount`, `debit_account`, `credit_account`, `bank_reference`, `cost_center`, `line_items`, `created_by`.
- Guarded: `*`.
- Casts: `id`: `int`, `entry_date`: `date`, `amount`: `decimal:2`, `line_items`: `array`.
- Beziehungen im Model:
  - `creator()`: `BelongsTo` → `App\Models\User` / `users`.

### [MembershipPayment](../app/Models/Payment/MembershipPayment.php) → `membership_payments`

- Fillable: `membership_id`, `period_start`, `period_end`, `due_date`, `amount`, `status`.
- Guarded: `*`.
- Casts: `id`: `int`, `period_start`: `date`, `period_end`: `date`, `due_date`: `date`, `amount`: `decimal:2`.
- Beziehungen im Model:
  - `membership()`: `BelongsTo` → `App\Models\Member\Membership` / `memberships`.
  - `payments()`: `MorphMany` → `App\Models\Payment\Payment` / `payments`.

### [Payment](../app/Models/Payment/Payment.php) → `payments`

- Fillable: `amount`, `currency`, `method`, `provider`, `provider_payment_id`, `checkout_url`, `status`, `paid_at`, `failed_at`, `canceled_at`, `source_type`, `source_id`, `payment_run_id`, `bank_account_id`, `reference`, `meta`.
- Guarded: `*`.
- Casts: `id`: `int`, `amount`: `decimal:2`, `paid_at`: `datetime`, `failed_at`: `datetime`, `canceled_at`: `datetime`, `meta`: `array`.
- Beziehungen im Model:
  - `source()`: `MorphTo` → Ziel abhängig vom gespeicherten Typ.
  - `paymentRun()`: `BelongsTo` → `App\Models\Payment\PaymentRun` / `payment_runs`.
  - `bankAccount()`: `BelongsTo` → `App\Models\Member\BankAccount` / `bank_accounts`.
  - `refunds()`: `HasMany` → `App\Models\Payment\Refund` / `refunds`.

### [PaymentRun](../app/Models/Payment/PaymentRun.php) → `payment_runs`

- Fillable: `reference`, `execution_date`, `status`, `total_amount`, `payment_count`, `notes`, `created_by`, `submitted_at`, `completed_at`.
- Guarded: `*`.
- Casts: `id`: `int`, `execution_date`: `date`, `total_amount`: `decimal:2`, `submitted_at`: `datetime`, `completed_at`: `datetime`.
- Beziehungen im Model:
  - `payments()`: `HasMany` → `App\Models\Payment\Payment` / `payments`.
  - `journalEntry()`: `HasOne` → `App\Models\Payment\JournalEntry` / `journal_entries`.
  - `creator()`: `BelongsTo` → `App\Models\User` / `users`.

### [Refund](../app/Models/Payment/Refund.php) → `refunds`

- Fillable: `payment_id`, `amount`, `currency`, `status`, `provider_refund_id`, `completed_at`, `failed_at`, `canceled_at`.
- Guarded: `*`.
- Casts: `id`: `int`, `amount`: `decimal:2`, `completed_at`: `datetime`, `failed_at`: `datetime`, `canceled_at`: `datetime`.
- Beziehungen im Model:
  - `payment()`: `BelongsTo` → `App\Models\Payment\Payment` / `payments`.

### [Order](../app/Models/Shop/Order.php) → `orders`

- Fillable: `account_id`, `user_id`, `status`, `customer_name`, `customer_email`, `currency`, `subtotal_amount`, `total_amount`, `paid_at`, `canceled_at`, `meta`.
- Guarded: `*`.
- Casts: `id`: `int`, `subtotal_amount`: `decimal:2`, `total_amount`: `decimal:2`, `paid_at`: `datetime`, `canceled_at`: `datetime`, `meta`: `array`.
- Beziehungen im Model:
  - `account()`: `BelongsTo` → `App\Models\Accounting\Account` / `accounts`.
  - `user()`: `BelongsTo` → `App\Models\User` / `users`.
  - `items()`: `HasMany` → `App\Models\Shop\OrderItem` / `order_items`.
  - `payments()`: `MorphMany` → `App\Models\Payment\Payment` / `payments`.

### [OrderItem](../app/Models/Shop/OrderItem.php) → `order_items`

- Fillable: `order_id`, `product_id`, `product_type`, `product_name`, `quantity`, `unit_price`, `total_price`, `meta`.
- Guarded: `*`.
- Casts: `id`: `int`, `quantity`: `integer`, `unit_price`: `decimal:2`, `total_price`: `decimal:2`, `meta`: `array`.
- Beziehungen im Model:
  - `order()`: `BelongsTo` → `App\Models\Shop\Order` / `orders`.
  - `product()`: `BelongsTo` → `App\Models\Shop\Product` / `products`.

### [Product](../app/Models/Shop/Product.php) → `products`

- Fillable: `type`, `sku`, `name`, `description`, `price`, `currency`, `is_active`, `meta`.
- Guarded: `*`.
- Casts: `id`: `int`, `price`: `decimal:2`, `is_active`: `boolean`, `meta`: `array`.
- Beziehungen im Model:
  - `orderItems()`: `HasMany` → `App\Models\Shop\OrderItem` / `order_items`.

### [User](../app/Models/User.php) → `users`

- Fillable: `name`, `email`, `account_id`, `receives_news`, `password`, `member_requested`, `loyalty_account_id`.
- Guarded: `*`.
- Casts: `id`: `int`, `email_verified_at`: `datetime`, `receives_news`: `boolean`, `password`: `hashed`.
- Beziehungen im Model:
  - `coach()`: `HasOne` → `App\Models\Coach\Coach` / `coaches`.
  - `member()`: `HasOne` → `App\Models\Member\Member` / `members`.
  - `managedMembers()`: `HasMany` → `App\Models\Member\Member` / `members`.
  - `loyaltyAccount()`: `BelongsTo` → `App\Models\Loyalty\LoyaltyAccount` / `loyalty_accounts`.
  - `account()`: `BelongsTo` → `App\Models\Accounting\Account` / `accounts`.
  - `orders()`: `HasMany` → `App\Models\Shop\Order` / `orders`.
  - `checkinTokens()`: `MorphMany` → `App\Models\CheckinToken` / `checkin_tokens`.
  - `checkinToken()`: `MorphOne` → `App\Models\CheckinToken` / `checkin_tokens`.
  - `notifications()`: `MorphMany` → `Illuminate\Notifications\DatabaseNotification` / `notifications`.
  - `tokens()`: `MorphMany` → `Laravel\Sanctum\PersonalAccessToken` / `personal_access_tokens`.
  - `pushSubscriptions()`: `MorphMany` → `NotificationChannels\WebPush\PushSubscription` / `push_subscriptions`.
  - `roles()`: `MorphToMany` → `Spatie\Permission\Models\Role` / `roles`; Pivot `model_has_roles`.
  - `permissions()`: `MorphToMany` → `Spatie\Permission\Models\Permission` / `permissions`; Pivot `model_has_permissions`.

## Auffälligkeiten und Abweichungen

- **Fehlender Coupon-FK:** `course_bookings.coupon_usage_id` ist indiziert, aber nicht als Fremdschlüssel definiert. Die [Migration](../database/migrations/2026_11_23_000001_add_coupon_usage_id_to_course_bookings.php) legt nur einen Index an; der [CourseCouponService](../app/Services/Course/CourseCouponService.php) behandelt den Wert als ID von `discount_usages`. Die Datenbank prüft diese Referenz nicht.
- **Polymorphe und weitere ungesicherte Referenzen:** `checkin_tokens.tokenable_*`, `payments.source_*` und weitere oben genannte Typ-/ID-Paare besitzen keine Fremdschlüssel auf ihre möglichen Ziele. `sessions.user_id` hat einen Index, aber keinen FK. Das entspricht den jeweiligen Migrationsdefinitionen und ist nicht automatisch ein Implementierungsfehler.
- **Trainer-Kurs-Beziehung:** [`Coach::courses()`](../app/Models/Coach/Coach.php) referenziert `Course::class` ohne Import; PHP löst dies als nicht vorhandenes `App\Models\Coach\Course` auf. Zudem verwendet die Methode `belongsToMany`, während `courses.coach_id` tatsächlich auf `coaches.id` zeigt und keine Tabelle `coach_course` existiert. [`Course::coach()`](../app/Models/Course/Course.php) verwendet dagegen den vorhandenen FK.
- **Trainer-Benutzer-Kardinalität:** [`User::coach()`](../app/Models/User.php) ist als `hasOne` definiert, `coaches.user_id` ist in der Datenbank jedoch nicht eindeutig. Mehrere Trainerzeilen pro Benutzer werden durch das Schema nicht ausgeschlossen.
- **Journal-Zuordnung:** [`PaymentRun::journalEntry()`](../app/Models/Payment/PaymentRun.php) verknüpft `payment_runs.reference` mit `journal_entries.reference` und filtert auf `entry_type = payment_run`. Dafür gibt es keinen Fremdschlüssel; `journal_entries.reference` ist nicht eindeutig, obwohl die Model-Beziehung `hasOne` verwendet.
- **Benachrichtigungstabelle:** Das `Notifiable`-Trait von [`User`](../app/Models/User.php) stellt `notifications()` bereit, das auf `notifications` verweist; diese Tabelle ist im untersuchten Schema nicht vorhanden. Die untersuchte [`RefundFailedNotification`](../app/Notifications/RefundFailedNotification.php) verwendet den Mail-Kanal. Ob ein Datenbankkanal benötigt wird, wurde nicht festgestellt.
- **Check-in-Eindeutigkeit:** [`CheckinToken`](../app/Models/CheckinToken.php) prüft beim Erstellen die Eindeutigkeit aktiver Benutzer- bzw. Karten-Tokens in der Anwendung. Die Datenbank erzwingt nur die Eindeutigkeit von `token`, nicht die entsprechende Eindeutigkeit des Token-Besitzers; der Typ-/ID-Index ist nicht eindeutig.
- **Redundanter Index:** `transactions_payable_type_payable_id_index` und `payable_type_payable_id_ind` sind beide nicht eindeutige BTREE-Indizes über dieselben Spalten `(payable_type, payable_id)`.
- **Automatische Zeitstempel:** `account_voucher.redeemed_at`, `discount_usages.used_at` und `news_items.published_at` besitzen tatsächlich `DEFAULT current_timestamp()` und `ON UPDATE current_timestamp()`. Die jeweiligen [Projektmigrationen](../database/migrations/2026_05_04_100100_create_vouchers_tables_for_accounts.php), die [News-Migration](../database/migrations/2026_03_26_120001_create_news_items_table.php) und die installierte [Rabattmigration](../vendor/binafy/laravel-discount/database/migrations/2026_07_04_000002_create_discount_usages_table.php) deklarieren diese Optionen nicht ausdrücklich. Die Ursache des Unterschieds wurde nicht ermittelt.
- **Migrationsherkunft:** Der Migrationsstatus enthält zwölf ausgeführte Namen ohne entsprechende Datei in `database/migrations`: sieben Wallet-Migrationen von 2018–2024, `2026_03_13_000003_create_wallet_purchases_table` und vier Rabattmigrationen von 2026. Die [Wallet-Purchase-Migration](../vendor/bavix/laravel-wallet/database/2026_03_13_000003_create_wallet_purchases_table.php) und die [Discount-Usage-Migration](../vendor/binafy/laravel-discount/database/migrations/2026_07_04_000002_create_discount_usages_table.php) liegen im installierten `vendor`-Verzeichnis. Das Fehlen einer Projektmigrationsdatei allein belegt keinen Fehler.
- **Historische Spalten:** Frühere Migrationen definieren unter anderem `cards.uuid`, `memberships.billing_cycle`, `membership_types.interval`, mehrere alte Zahlungsfelder und `payments.refunded_at`. Spätere Migrationen entfernen diese Spalten oder benennen sie um; ihr Fehlen im Ist-Schema ist daher nicht bereits ein Fehler.
- **JSON-Darstellung:** Die Migrationen verwenden teilweise `json()`, während MariaDB die betroffenen Spalten als `longtext` mit `json_valid`-Check ausweist. Das ist eine Serverdarstellung und keine pauschale Abweichung der fachlichen Inhalte.
- **Model-Felder:** Beim maschinellen Vergleich der expliziten `$fillable` und Cast-Namen aller 37 Models mit den jeweiligen Tabellen wurden keine fehlenden Spalten festgestellt. Dies beweist weder, dass alle Spalten massenzuweisbar sind, noch dass alle Model- oder UI-Operationen funktionieren.

Diese Liste beschreibt Struktur und Code; bestehende Datensätze, verwaiste Referenzen und Laufzeitverhalten wurden nicht geprüft.
