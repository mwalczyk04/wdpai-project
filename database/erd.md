# Model relacyjny i diagram ERD: VocabHub (Lab 11)

## 1. Model relacyjny: tabela `users`

Encja `users` przechowuje konta użytkowników i administratorów aplikacji VocabHub.

| Atrybut | Typ PostgreSQL | Reguła / Ograniczenie | Znaczenie |
| --- | --- | --- | --- |
| `id` | `BIGINT` | `GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Unikalny identyfikator użytkownika |
| `name` | `VARCHAR(100)` | `NOT NULL`, `CHECK (btrim(name) <> '')` | Imię lub nick wyświetlany w aplikacji |
| `email` | `VARCHAR(255)` | `NOT NULL`, `UNIQUE (LOWER(email))` | Adres e-mail używany do logowania |
| `password_hash` | `VARCHAR(255)` | `NOT NULL` | Skrót hasła utworzony przez `password_hash()` |
| `role` | `VARCHAR(20)` | `NOT NULL DEFAULT 'USER'`, `CHECK (role IN ('USER', 'ADMIN'))` | Rola określająca uprawnienia w systemie |
| `is_blocked` | `BOOLEAN` | `NOT NULL DEFAULT FALSE` | Flaga blokady logowania i aktywnej sesji konta |
| `created_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment utworzenia konta |
| `updated_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment ostatniej modyfikacji konta |

### Indeksy `users`
- Klucz główny `id` tworzy indeks automatycznie.
- `users_email_unique` (`UNIQUE ON LOWER(email)`): blokuje rejestrację duplikatów niezależnie od wielkości liter i przyspiesza wyszukiwanie przy logowaniu.

## 2. Model relacyjny: tabela `decks` (relacja `1:N` z `users`)

Encja `decks` reprezentuje pojedynczą talię fiszek należącą do konkretnego użytkownika (`user_id`).

| Atrybut | Typ PostgreSQL | Reguła / Ograniczenie | Znaczenie |
| --- | --- | --- | --- |
| `id` | `BIGINT` | `GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Unikalny identyfikator talii nadawany automatycznie przez bazę |
| `user_id` | `BIGINT` | `NOT NULL`, `FOREIGN KEY REFERENCES users(id) ON DELETE CASCADE` | Identyfikator właściciela talii |
| `title` | `VARCHAR(150)` | `NOT NULL` | Nazwa talii fiszek |
| `description` | `TEXT` | `NULL` | Opcjonalny dłuższy opis talii |
| `language` | `VARCHAR(10)` | `NOT NULL`, `CHECK (language IN ('en', 'es', 'de', 'it', 'fr'))` | Kod nauczanego języka |
| `cefr_level` | `VARCHAR(2)` | `NOT NULL DEFAULT 'A1'`, `CHECK (cefr_level IN ('A1', 'A2', 'B1', 'B2', 'C1', 'C2'))` | Poziom zaawansowania CEFR |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'published'`, `CHECK (status IN ('draft', 'published', 'archived'))` | Etap publikacji talii |
| `created_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment utworzenia rekordu |
| `updated_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment ostatniej modyfikacji |

### Indeksy `decks`
- Klucz główny `id` tworzy indeks automatycznie.
- `decks_user_id_idx` (`user_id`): przyspiesza pobieranie talii właściciela na Pulpit.
- `decks_status_idx` (`status`): przyspiesza filtrowanie po statusie.
- `decks_language_cefr_idx` (`language, cefr_level`): przyspiesza filtrowanie katalogu po języku i poziomie CEFR.
- `decks_created_at_idx` (`created_at DESC`): przyspiesza sortowanie od najnowszych talii.

## 3. Model relacyjny: tabela `cards` (relacja `1:N` z `decks`)

Encja `cards` przechowuje pojedynczą fiszkę należącą do konkretnej talii (`deck_id`). Usunięcie talii automatycznie usuwa powiązane fiszki (`ON DELETE CASCADE`).

| Atrybut | Typ PostgreSQL | Reguła / Ograniczenie | Znaczenie |
| --- | --- | --- | --- |
| `id` | `BIGINT` | `GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Unikalny identyfikator fiszki |
| `deck_id` | `BIGINT` | `NOT NULL`, `FOREIGN KEY REFERENCES decks(id) ON DELETE CASCADE` | Identyfikator talii nadrzędnej |
| `front` | `VARCHAR(200)` | `NOT NULL`, `CHECK (btrim(front) <> '')` | Pojęcie (przód fiszki) |
| `back` | `VARCHAR(200)` | `NOT NULL`, `CHECK (btrim(back) <> '')` | Tłumaczenie (tył fiszki) |
| `example` | `TEXT` | `NULL` | Opcjonalne zdanie przykładowe |
| `created_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment utworzenia rekordu |
| `updated_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment ostatniej modyfikacji |

### Indeksy `cards`
- Klucz główny `id` tworzy indeks automatycznie.
- `cards_deck_id_created_at_idx` (`deck_id, created_at ASC, id ASC`): wiodąca kolumna `deck_id` obsługuje wyszukiwanie i grupowanie po talii, a `created_at ASC, id ASC` zapewnia deterministyczną kolejność fiszek.

## 4. Diagram ERD (Lab 9: `users` 1:N `decks` 1:N `cards`)

### Wersja ASCII

```text
┌────────────────────────────────────────────────────────┐
│                         USERS                          │
├────────────────────────────────────────────────────────┤
│ PK  id             BIGINT        NOT NULL (IDENTITY)   │
│     name           VARCHAR(100)  NOT NULL CHECK        │
│ UQ  email          VARCHAR(255)  NOT NULL (LOWER UQ)   │
│     password_hash  VARCHAR(255)  NOT NULL              │
│     role           VARCHAR(20)   NOT NULL DEFAULT USER │
│     is_blocked     BOOLEAN       NOT NULL DEFAULT FALSE│
│     created_at     TIMESTAMPTZ   NOT NULL              │
│     updated_at     TIMESTAMPTZ   NOT NULL              │
└───────────────────────────┬────────────────────────────┘
                            │ 1
                            │
                            │ N (ON DELETE CASCADE)
┌───────────────────────────▼────────────────────────────┐
│                         DECKS                          │
├────────────────────────────────────────────────────────┤
│ PK  id           BIGINT        NOT NULL (IDENTITY)     │
│ FK  user_id      BIGINT        NOT NULL                │
│     title        VARCHAR(150)  NOT NULL                │
│     description  TEXT          NULL                    │
│     language     VARCHAR(10)   NOT NULL CHECK          │
│     cefr_level   VARCHAR(2)    NOT NULL DEFAULT 'A1'   │
│     status       VARCHAR(20)   NOT NULL DEFAULT 'pub.' │
│     created_at   TIMESTAMPTZ   NOT NULL                │
│     updated_at   TIMESTAMPTZ   NOT NULL                │
└───────────────────────────┬────────────────────────────┘
                            │ 1
                            │
                            │ N (ON DELETE CASCADE)
┌───────────────────────────▼────────────────────────────┐
│                         CARDS                          │
├────────────────────────────────────────────────────────┤
│ PK  id           BIGINT        NOT NULL (IDENTITY)     │
│ FK  deck_id      BIGINT        NOT NULL                │
│     front        VARCHAR(200)  NOT NULL CHECK          │
│     back         VARCHAR(200)  NOT NULL CHECK          │
│     example      TEXT          NULL                    │
│     created_at   TIMESTAMPTZ   NOT NULL                │
│     updated_at   TIMESTAMPTZ   NOT NULL                │
└────────────────────────────────────────────────────────┘
```

### Wersja Mermaid

```mermaid
erDiagram
    USERS ||--o{ DECKS : owns
    DECKS ||--o{ CARDS : contains
    USERS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        varchar_100 name "NOT NULL, CHECK (not blank)"
        varchar_255 email "NOT NULL, UNIQUE (LOWER)"
        varchar_255 password_hash "NOT NULL"
        varchar_20 role "NOT NULL, DEFAULT 'USER', CHECK (USER|ADMIN)"
        boolean is_blocked "NOT NULL, DEFAULT FALSE"
        timestamptz created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
        timestamptz updated_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
    DECKS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        bigint user_id FK "NOT NULL, REFERENCES users(id) ON DELETE CASCADE"
        varchar_150 title "NOT NULL"
        text description "NULL"
        varchar_10 language "NOT NULL, CHECK (en|es|de|it|fr)"
        varchar_2 cefr_level "NOT NULL, DEFAULT 'A1', CHECK (A1..C2)"
        varchar_20 status "NOT NULL, DEFAULT 'published', CHECK (draft|published|archived)"
        timestamptz created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
        timestamptz updated_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
    CARDS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        bigint deck_id FK "NOT NULL, REFERENCES decks(id) ON DELETE CASCADE"
        varchar_200 front "NOT NULL, CHECK (not blank)"
        varchar_200 back "NOT NULL, CHECK (not blank)"
        text example "NULL"
        timestamptz created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
        timestamptz updated_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
```

## 5. Kierunek dalszej rozbudowy

- **`users` / `cards` → `card_progress` (`1:N`):** na etapie powtórek interwałowych SRS dojdzie tabela harmonogramu powtórek dla pary użytkownik–fiszka.
- **`users` → `forum_threads` / `forum_posts` (`1:N`):** na etapie forum społecznościowego dojdą tabele wątków, odpowiedzi i głosów powiązane z kontem autora.
