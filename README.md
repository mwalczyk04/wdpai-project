# VocabHub

Aplikacja webowa do nauki słownictwa języków obcych napisana obiektowo w **PHP 8.3** (własne MVC, router, DAO i serwisy, zero zewnętrznych frameworków) w kontenerach Docker (**Nginx**, **PHP-FPM**, **PostgreSQL 17**, **Mailpit**, **CRON**).

## Główne funkcje

- **Pulpit (`/`)** — szybki powrót do talii z fiszkami do powtórki, skrót do minigry i podgląd ostatnich wątków z forum.
- **Katalog talii (`/decks`)** — wyszukiwanie, filtrowanie (język, poziom CEFR `A1–C2`) i sortowanie przez Fetch API (`/api/decks`).
- **Kreator i edycja talii (`/decks/create`, `/decks/{id}/edit`)** — dynamiczne dodawanie fiszek w JS, statusy (`published`, `draft`, `archived`), opcjonalny upload okładki (PNG/JPG/WebP do 2 MB).
- **Nauka fiszek SRS (`/decks/{id}`)** — algorytm SM-2, obsługa myszą i klawiaturą (`Spacja`, `1–4`), asynchroniczny zapis postępów (`/api/cards/{id}/review`).
- **Minigra „Dopasowywanie” (`/decks/{id}?mode=match`)** — tryb na czas (`2:00`) i bez limitu, fale po maks. 6 par, statystyki celności i lista błędów.
- **Forum społecznościowe (`/forum`)** — wątki, odpowiedzi, filtrowanie, głosowanie asynchroniczne (`/api/forum/.../vote`) oraz moderacja dla `ADMIN` (przypinanie/zamykanie).
- **Panel administratora (`/admin/users`)** — zarządzanie kontami (blokowanie i usuwanie) przez Fetch API (`GET`, `PATCH`, `DELETE /api/users`).
- **Poczta i CRON** — e-mail powitalny po rejestracji (`MailService` przez czyste `fsockopen()` SMTP) oraz codzienne przypomnienia SRS o `09:00` (`Europe/Warsaw`).
- **Dwujęzyczność `PL | EN` i motyw `light` / `dark`** — przełącznik języka `POST /locale` (sesja + ciasteczko, 458 kluczy PHP + JS), motyw z `localStorage` i ochroną przed FOUC.
- **Dostępność WCAG 2.1 AA** — kontrast >= 4.5:1 w obu motywach, `skip-link`, `:focus-visible`, `prefers-reduced-motion`, semantyka ARIA i `aria-live`.

## Struktura projektu

- `public/index.php` — front controller, konfiguracja sesji, DI, rejestracja tras i obsługa błędów `500`/`404`.
- `public/views/` — wspólny layout, komponenty (`header`, `locale-switcher`) i widoki podstron.
- `public/css/`, `public/js/` — modularne arkusze stylów ze zmiennymi CSS i skrypty frontendowe (`defer`).
- `src/Routing.php` — obiektowy router (`GET`, `POST`, `PATCH`, `DELETE`, parametry `{id}`).
- `src/controllers/`, `src/models/`, `src/repositories/`, `src/services/`, `src/valueobjects/`, `src/dto/`, `src/exceptions/` — warstwy aplikacji OOP.
- `src/lang/pl.php`, `src/lang/en.php` — słowniki tłumaczeń interfejsu.
- `docker/db/01-schema.sql` — czysty schemat DDL (9 tabel, bez danych testowych).
- `compose.production.yaml`, `Caddyfile`, `docker/php/conf.d/xdebug-prod.ini` — konfiguracja produkcyjna z Caddy i automatycznym HTTPS.
- `bin/daily-cron.php` — zadanie CLI codziennych przypomnień SRS.
- `tests/` — testy jednostkowe OOP w czystym PHP (bez zależności zewnętrznych).

## Szybki start lokalny (czysta baza)

1. Skopiuj przykładową konfigurację środowiska:
   ```bash
   cp .env.example .env
   ```
2. Uruchom kontenery:
   ```bash
   docker compose up -d --build
   ```
   Przy pierwszym uruchomieniu PostgreSQL automatycznie wczyta `docker/db/01-schema.sql` i utworzy 9 pustych tabel (`users`, `decks`, `cards`, `forum_threads`, `forum_replies`, `forum_thread_votes`, `forum_reply_votes`, `card_progress`, `login_attempts`).

3. Dostępne usługi lokalne:
   - Aplikacja: `http://localhost:8080`
   - Mailpit (podgląd e-maili): `http://localhost:8025`
   - pgAdmin: `http://localhost:5050`

4. Nadanie roli `ADMIN` pierwszemu zarejestrowanemu kontu:
   ```bash
   docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "UPDATE users SET role = '\''ADMIN'\'' WHERE LOWER(email) = LOWER('\''twoj@email.pl'\'');"'
   ```

## Testy i weryfikacja

- Zestaw testów jednostkowych OOP (nie dotyka bazy danych ani SMTP):
  ```bash
  docker compose exec -T php php tests/run.php
  ```
- Sprawdzenie składni PHP:
  ```bash
  docker compose exec -T php php -l public/index.php
  ```
- Odświeżenie autoloadera PSR-4:
  ```bash
  docker compose exec -T php composer dump-autoload
  ```
- Ręczny test zadania CRON (e-maile trafiają do Mailpit):
  ```bash
  docker compose exec -T php php bin/daily-cron.php --force
  ```

## Bezpieczeństwo

- Zapytania SQL wyłącznie przez *prepared statements* PDO (`ATTR_EMULATE_PREPARES => false`).
- Hasła zapisywane przez `password_hash(..., PASSWORD_DEFAULT)`, weryfikowane przez `password_verify()`, polityka `8–72` znaków (litera + cyfra).
- Sesje z `session_regenerate_id(true)`, `use_strict_mode=1`, ciasteczkiem `HttpOnly`, `SameSite=Lax` oraz `Secure` po HTTPS (także za reverse proxy `X-Forwarded-Proto: https`).
- Tokeny CSRF per formularz oraz nagłówek `X-CSRF-Token` w API (`POST`, `PATCH`, `DELETE`).
- Rate limiting logowania (`login_attempts`, odpowiedź `429 Too Many Requests` + `Retry-After`).
- Weryfikacja uprawnień po stronie serwera (`401`/`403`) oraz ochrona przed XSS (`htmlspecialchars()` w widokach, DOM API `textContent` w JS).
- Bezpieczny upload okładek (`finfo` MIME + `getimagesize()`, limit 2 MB, losowe nazwy plików, blokada `.php` w `/uploads/` przez Nginx).
- Nagłówki bezpieczeństwa Nginx (`server_tokens off`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`) oraz `display_errors=Off` z globalną stroną błędu `500`.

## Wdrożenie produkcyjne (VPS)

Konfiguracja produkcyjna znajduje się w `compose.production.yaml` i `Caddyfile`:

```text
Internet → Caddy (:80/:443, automatyczny HTTPS) → Nginx (:80) → PHP-FPM (:9000)
                                                               ↘ PostgreSQL (tylko sieć wewnętrzna)
```

W produkcji kod projektu jest montowany w trybie tylko do odczytu (`:ro`), Xdebug jest wyłączony (`xdebug-prod.ini`), port bazy danych `5432` nie jest publikowany do Internetu, a przesłane okładki zapisywane są w nazwanym wolumenie `covers-data`. Usługi `mailpit` i `pgadmin` nie są uruchamiane na produkcji.

### Wymagania
- VPS z Ubuntu 24.04 LTS (zalecane min. 2 vCPU, 2–4 GB RAM, 25–40 GB SSD), publiczny IPv4 i otwarte porty TCP `22`, `80`, `443` (oraz UDP `443` dla HTTP/3).
- Rekord DNS `A` (i opcjonalnie `AAAA`) kierujący domenę na IP serwera.

### Kroki wdrożenia

1. **Użytkownik i firewall:**
   ```bash
   adduser deploy && usermod -aG sudo deploy
   mkdir -p /home/deploy/.ssh && cp ~/.ssh/authorized_keys /home/deploy/.ssh/authorized_keys
   chown -R deploy:deploy /home/deploy/.ssh && chmod 700 /home/deploy/.ssh && chmod 600 /home/deploy/.ssh/authorized_keys
   sudo ufw allow OpenSSH && sudo ufw allow 80/tcp && sudo ufw allow 443/tcp && sudo ufw enable
   ```
2. **Instalacja Docker Engine i Compose** zgodnie z oficjalną dokumentacją Dockera dla Ubuntu.
3. **Pobranie projektu i konfiguracja `.env`:**
   ```bash
   sudo mkdir -p /srv/apps && sudo chown deploy:deploy /srv/apps
   cd /srv/apps && git clone <URL_REPOZYTORIUM> app && cd app
   cp .env.example .env && nano .env
   ```
   Ustaw prawdziwe wartości `DOMAIN`, silne hasło `DB_PASSWORD` oraz produkcyjne dane SMTP (`MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM`). Upewnij się, że `.env` jest ignorowany przez Git (`git check-ignore -v .env`).
4. **Walidacja i uruchomienie:**
   ```bash
   docker compose -f compose.production.yaml config --quiet
   docker compose -f compose.production.yaml build
   docker compose -f compose.production.yaml up -d
   docker compose -f compose.production.yaml ps
   ```
5. **Weryfikacja:**
   ```bash
   curl -I https://twoja-domena.pl
   docker compose -f compose.production.yaml logs --tail=100 proxy server php
   ```
6. **Backup bazy i aktualizacja:**
   ```bash
   docker compose -f compose.production.yaml exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' > backup_$(date +%F).sql
   git pull --ff-only
   docker compose -f compose.production.yaml config --quiet
   docker compose -f compose.production.yaml build
   docker compose -f compose.production.yaml up -d
   docker compose -f compose.production.yaml ps
   ```
