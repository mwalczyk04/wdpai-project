# Model relacyjny i diagram ERD: VocabHub (SRS + Forum)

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
| `last_reminder_sent_on` | `DATE` | `NULL` | Data ostatniego wysłanego przypomnienia SRS (maks. 1/dzień) |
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
| `cover_path` | `VARCHAR(255)` | `NULL` | Opcjonalna względna ścieżka do okładki (`/uploads/covers/...`) |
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

## 4. Model relacyjny: moduł forum (`forum_threads`, `forum_replies`, `forum_thread_votes`, `forum_reply_votes`)

### Tabela `forum_threads` (`1:N` z `users`)

| Atrybut | Typ PostgreSQL | Reguła / Ograniczenie | Znaczenie |
| --- | --- | --- | --- |
| `id` | `BIGINT` | `GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Unikalny identyfikator wątku |
| `user_id` | `BIGINT` | `NOT NULL`, `FOREIGN KEY REFERENCES users(id) ON DELETE CASCADE` | Autor wątku |
| `title` | `VARCHAR(180)` | `NOT NULL`, `CHECK (btrim(title) <> '')` | Tytuł wątku dyskusyjnego |
| `body` | `TEXT` | `NOT NULL`, `CHECK (btrim(body) <> '')` | Treść pytania lub dyskusji |
| `language` | `VARCHAR(10)` | `NOT NULL DEFAULT 'general'`, `CHECK (language IN ('general', 'en', 'es', 'de', 'it', 'fr'))` | Język, którego dotyczy wątek |
| `category` | `VARCHAR(20)` | `NOT NULL DEFAULT 'general'`, `CHECK (category IN ('grammar', 'vocabulary', 'pronunciation', 'resources', 'general'))` | Kategoria dyskusji |
| `is_pinned` | `BOOLEAN` | `NOT NULL DEFAULT FALSE` | Wyróżnienie i przypięcie wątku na górze listy |
| `is_locked` | `BOOLEAN` | `NOT NULL DEFAULT FALSE` | Blokada dodawania nowych odpowiedzi dla `USER` |
| `created_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment utworzenia wątku |
| `updated_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment ostatniej edycji wątku |

Indeksy `forum_threads`:
- `forum_threads_pinned_created_idx` (`is_pinned DESC, created_at DESC, id DESC`): sortowanie przypiętych i najnowszych wątków.
- `forum_threads_lang_cat_idx` (`language, category`): filtrowanie po języku i kategorii.
- `forum_threads_user_id_idx` (`user_id`): wyszukiwanie wątków autora i kaskadowe usuwanie.

### Tabela `forum_replies` (`1:N` z `forum_threads` i `users`)

| Atrybut | Typ PostgreSQL | Reguła / Ograniczenie | Znaczenie |
| --- | --- | --- | --- |
| `id` | `BIGINT` | `GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Unikalny identyfikator odpowiedzi |
| `thread_id` | `BIGINT` | `NOT NULL`, `FOREIGN KEY REFERENCES forum_threads(id) ON DELETE CASCADE` | Wątek nadrzędny |
| `user_id` | `BIGINT` | `NOT NULL`, `FOREIGN KEY REFERENCES users(id) ON DELETE CASCADE` | Autor odpowiedzi |
| `body` | `TEXT` | `NOT NULL`, `CHECK (btrim(body) <> '')` | Treść odpowiedzi |
| `created_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment utworzenia odpowiedzi |
| `updated_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment ostatniej edycji odpowiedzi |

Indeksy `forum_replies`:
- `forum_replies_thread_created_idx` (`thread_id, created_at ASC, id ASC`): chronologiczne ładowanie odpowiedzi wątku.
- `forum_replies_user_id_idx` (`user_id`): wyszukiwanie odpowiedzi autora.

### Tabele głosów: `forum_thread_votes` oraz `forum_reply_votes` (`N:M`)

- `forum_thread_votes`: `thread_id` (`FK -> forum_threads ON DELETE CASCADE`), `user_id` (`FK -> users ON DELETE CASCADE`), `created_at`, klucz główny `PRIMARY KEY (thread_id, user_id)` gwarantuje maksymalnie 1 głos użytkownika na wątek.
- `forum_reply_votes`: `reply_id` (`FK -> forum_replies ON DELETE CASCADE`), `user_id` (`FK -> users ON DELETE CASCADE`), `created_at`, klucz główny `PRIMARY KEY (reply_id, user_id)` gwarantuje maksymalnie 1 głos użytkownika na odpowiedź.

## 5. Model relacyjny: tabela `card_progress` (SRS `N:M` między `users` a `cards`)

Encja `card_progress` przechowuje indywidualny stan powtórek interwałowych (algorytm SM-2) dla pary użytkownik–fiszka.

| Atrybut | Typ PostgreSQL | Reguła / Ograniczenie | Znaczenie |
| --- | --- | --- | --- |
| `user_id` | `BIGINT` | `PRIMARY KEY (user_id, card_id)`, `FK -> users(id) ON DELETE CASCADE` | Uczący się użytkownik |
| `card_id` | `BIGINT` | `PRIMARY KEY (user_id, card_id)`, `FK -> cards(id) ON DELETE CASCADE` | Oceniana fiszka |
| `repetitions` | `INT` | `NOT NULL DEFAULT 0`, `CHECK (repetitions >= 0)` | Liczba kolejnych poprawnych powtórek |
| `interval_days` | `INT` | `NOT NULL DEFAULT 0`, `CHECK (interval_days >= 0)` | Bieżący odstęp między powtórkami (w dniach) |
| `ease_factor` | `NUMERIC(4,2)` | `NOT NULL DEFAULT 2.50`, `CHECK (ease_factor BETWEEN 1.30 AND 4.00)` | Współczynnik łatwości SM-2 |
| `last_rating` | `VARCHAR(10)` | `NOT NULL`, `CHECK (last_rating IN ('again', 'hard', 'good', 'easy'))` | Ostatnio wybrana ocena trudności |
| `last_reviewed_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Czas ostatniej powtórki |
| `next_review_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Planowany termin kolejnej powtórki |

### Indeksy `card_progress`
- Klucz złożony `(user_id, card_id)` tworzy indeks automatycznie i obsługuje szybki `ON CONFLICT (user_id, card_id) DO UPDATE`.
- `card_progress_user_due_idx` (`user_id, next_review_at`): przyspiesza zliczanie zaległych fiszek dla użytkownika na Pulpicie i ekranie nauki.

## 6. Model relacyjny: tabela audytu `login_attempts` (bezpieczeństwo / rate limiting)

Encja `login_attempts` rejestruje nieudane próby logowania (bez haseł) do audytu i tymczasowej blokady po przekroczeniu limitu prób.

| Atrybut | Typ PostgreSQL | Reguła / Ograniczenie | Znaczenie |
| --- | --- | --- | --- |
| `id` | `BIGINT` | `GENERATED ALWAYS AS IDENTITY PRIMARY KEY` | Identyfikator wpisu |
| `email` | `VARCHAR(255)` | `NOT NULL` | Znormalizowany adres e-mail podany przy próbie logowania |
| `ip_address` | `VARCHAR(45)` | `NOT NULL` | Adres IP klienta (IPv4/IPv6) |
| `attempted_at` | `TIMESTAMPTZ` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` | Moment nieudanej próby |

### Indeksy `login_attempts`
- `login_attempts_email_ip_time_idx` (`LOWER(email), ip_address, attempted_at DESC`): zliczanie prób dla pary konto + IP w oknie czasowym.
- `login_attempts_ip_time_idx` (`ip_address, attempted_at DESC`): ochrona przed masowym testowaniem wielu kont z jednego IP.

## 7. Diagram ERD (`users`, `decks`, `cards`, `card_progress`, `forum_*`, `login_attempts`)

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
│     last_reminder_sent_on DATE   NULL                  │
│     created_at     TIMESTAMPTZ   NOT NULL              │
│     updated_at     TIMESTAMPTZ   NOT NULL              │
└──────────┬──────────────────────────────┬──────────────┘
           │ 1                            │ 1
           │ N (CASCADE)                  │ N (CASCADE)
┌──────────▼───────────────┐    ┌─────────▼────────────────────────┐
│          DECKS           │    │          FORUM_THREADS           │
├──────────────────────────┤    ├──────────────────────────────────┤
│ PK id         BIGINT     │    │ PK id         BIGINT             │
│ FK user_id    BIGINT     │    │ FK user_id    BIGINT             │
│    title      VARCHAR    │    │    title      VARCHAR(180)       │
│    status     VARCHAR    │    │    body       TEXT               │
│    language   VARCHAR    │    │    language   VARCHAR(10)        │
│    cefr_level VARCHAR(2) │    │    category   VARCHAR(20)        │
│    cover_path VARCHAR    │    │    is_pinned  BOOLEAN            │
└──────────┬───────────────┘    │    is_locked  BOOLEAN            │
           │ 1                  └─────────┬────────────────────────┘
           │ N (CASCADE)        └─────────┬────────────────────────┘
┌──────────▼───────────────┐              │ 1
│          CARDS           │              │ N (CASCADE)
├──────────────────────────┤    ┌─────────▼────────────────────────┐
│ PK id         BIGINT     │    │          FORUM_REPLIES           │
│ FK deck_id    BIGINT     │    ├──────────────────────────────────┤
│    front      VARCHAR    │    │ PK id         BIGINT             │
│    back       VARCHAR    │    │ FK thread_id  BIGINT             │
│    example    TEXT       │    │ FK user_id    BIGINT             │
└──────────────────────────┘    │    body       TEXT               │
                                └──────────────────────────────────┘

Głosy i postęp SRS N:M (PRIMARY KEY na parze ID):
- CARD_PROGRESS      (PK/FK user_id, PK/FK card_id, repetitions, interval_days, ease_factor, last_rating, next_review_at)
- FORUM_THREAD_VOTES (PK/FK thread_id, PK/FK user_id, created_at)
- FORUM_REPLY_VOTES  (PK/FK reply_id,  PK/FK user_id, created_at)
```

### Wersja Mermaid

```mermaid
erDiagram
    USERS ||--o{ DECKS : owns
    DECKS ||--o{ CARDS : contains
    USERS ||--o{ CARD_PROGRESS : tracks
    CARDS ||--o{ CARD_PROGRESS : scheduled_in
    USERS ||--o{ FORUM_THREADS : authors
    USERS ||--o{ FORUM_REPLIES : writes
    FORUM_THREADS ||--o{ FORUM_REPLIES : has
    FORUM_THREADS ||--o{ FORUM_THREAD_VOTES : receives
    USERS ||--o{ FORUM_THREAD_VOTES : casts
    FORUM_REPLIES ||--o{ FORUM_REPLY_VOTES : receives
    USERS ||--o{ FORUM_REPLY_VOTES : casts
    USERS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        varchar_100 name "NOT NULL, CHECK (not blank)"
        varchar_255 email "NOT NULL, UNIQUE (LOWER)"
        varchar_255 password_hash "NOT NULL"
        varchar_20 role "NOT NULL, DEFAULT 'USER', CHECK (USER|ADMIN)"
        boolean is_blocked "NOT NULL, DEFAULT FALSE"
        date last_reminder_sent_on "NULL"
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
        varchar_255 cover_path "NULL"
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
    FORUM_THREADS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        bigint user_id FK "NOT NULL, REFERENCES users(id) ON DELETE CASCADE"
        varchar_180 title "NOT NULL, CHECK (not blank)"
        text body "NOT NULL, CHECK (not blank)"
        varchar_10 language "NOT NULL, DEFAULT 'general'"
        varchar_20 category "NOT NULL, DEFAULT 'general'"
        boolean is_pinned "NOT NULL, DEFAULT FALSE"
        boolean is_locked "NOT NULL, DEFAULT FALSE"
        timestamptz created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
        timestamptz updated_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
    FORUM_REPLIES {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        bigint thread_id FK "NOT NULL, REFERENCES forum_threads(id) ON DELETE CASCADE"
        bigint user_id FK "NOT NULL, REFERENCES users(id) ON DELETE CASCADE"
        text body "NOT NULL, CHECK (not blank)"
        timestamptz created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
        timestamptz updated_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
    FORUM_THREAD_VOTES {
        bigint thread_id PK "FK -> forum_threads(id) ON DELETE CASCADE"
        bigint user_id PK "FK -> users(id) ON DELETE CASCADE"
        timestamptz created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
    FORUM_REPLY_VOTES {
        bigint reply_id PK "FK -> forum_replies(id) ON DELETE CASCADE"
        bigint user_id PK "FK -> users(id) ON DELETE CASCADE"
        timestamptz created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
    CARD_PROGRESS {
        bigint user_id PK "FK -> users(id) ON DELETE CASCADE"
        bigint card_id PK "FK -> cards(id) ON DELETE CASCADE"
        int repetitions "NOT NULL DEFAULT 0"
        int interval_days "NOT NULL DEFAULT 0"
        numeric ease_factor "NOT NULL DEFAULT 2.50"
        varchar_10 last_rating "NOT NULL (again|hard|good|easy)"
        timestamptz last_reviewed_at "NOT NULL"
        timestamptz next_review_at "NOT NULL"
    }
    LOGIN_ATTEMPTS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        varchar_255 email "NOT NULL"
        varchar_45 ip_address "NOT NULL"
        timestamptz attempted_at "NOT NULL DEFAULT CURRENT_TIMESTAMP"
    }
```
