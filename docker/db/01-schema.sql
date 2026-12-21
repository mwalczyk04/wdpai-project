BEGIN;

CREATE TABLE users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'USER',
    is_blocked BOOLEAN NOT NULL DEFAULT FALSE,
    last_reminder_sent_on DATE NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_name_not_blank_check CHECK (btrim(name) <> ''),
    CONSTRAINT users_role_check CHECK (role IN ('USER', 'ADMIN'))
);

CREATE UNIQUE INDEX users_email_unique ON users (LOWER(email));

CREATE TABLE decks (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    language VARCHAR(10) NOT NULL,
    cefr_level VARCHAR(2) NOT NULL DEFAULT 'A1',
    status VARCHAR(20) NOT NULL DEFAULT 'published',
    cover_path VARCHAR(255) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT decks_user_id_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT decks_language_check CHECK (language IN ('en', 'es', 'de', 'it', 'fr')),
    CONSTRAINT decks_cefr_level_check CHECK (cefr_level IN ('A1', 'A2', 'B1', 'B2', 'C1', 'C2')),
    CONSTRAINT decks_status_check CHECK (status IN ('draft', 'published', 'archived'))
);

CREATE INDEX decks_user_id_idx ON decks (user_id);
CREATE INDEX decks_status_idx ON decks (status);
CREATE INDEX decks_language_cefr_idx ON decks (language, cefr_level);
CREATE INDEX decks_created_at_idx ON decks (created_at DESC);

CREATE TABLE cards (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    deck_id BIGINT NOT NULL,
    front VARCHAR(200) NOT NULL,
    back VARCHAR(200) NOT NULL,
    example TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT cards_deck_id_fk
        FOREIGN KEY (deck_id) REFERENCES decks (id) ON DELETE CASCADE,
    CONSTRAINT cards_front_not_blank_check CHECK (btrim(front) <> ''),
    CONSTRAINT cards_back_not_blank_check CHECK (btrim(back) <> '')
);

CREATE INDEX cards_deck_id_created_at_idx
    ON cards (deck_id, created_at ASC, id ASC);

CREATE TABLE forum_threads (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL,
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    language VARCHAR(10) NOT NULL DEFAULT 'general',
    category VARCHAR(20) NOT NULL DEFAULT 'general',
    is_pinned BOOLEAN NOT NULL DEFAULT FALSE,
    is_locked BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT forum_threads_user_id_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT forum_threads_title_not_blank_check CHECK (btrim(title) <> ''),
    CONSTRAINT forum_threads_body_not_blank_check CHECK (btrim(body) <> ''),
    CONSTRAINT forum_threads_language_check
        CHECK (language IN ('general', 'en', 'es', 'de', 'it', 'fr')),
    CONSTRAINT forum_threads_category_check
        CHECK (category IN ('grammar', 'vocabulary', 'pronunciation', 'resources', 'general'))
);

CREATE INDEX forum_threads_pinned_created_idx
    ON forum_threads (is_pinned DESC, created_at DESC, id DESC);

CREATE INDEX forum_threads_lang_cat_idx
    ON forum_threads (language, category);

CREATE INDEX forum_threads_user_id_idx
    ON forum_threads (user_id);

CREATE TABLE forum_replies (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    thread_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT forum_replies_thread_id_fk
        FOREIGN KEY (thread_id) REFERENCES forum_threads (id) ON DELETE CASCADE,
    CONSTRAINT forum_replies_user_id_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT forum_replies_body_not_blank_check CHECK (btrim(body) <> '')
);

CREATE INDEX forum_replies_thread_created_idx
    ON forum_replies (thread_id, created_at ASC, id ASC);

CREATE INDEX forum_replies_user_id_idx
    ON forum_replies (user_id);

CREATE TABLE forum_thread_votes (
    thread_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (thread_id, user_id),
    CONSTRAINT forum_thread_votes_thread_id_fk
        FOREIGN KEY (thread_id) REFERENCES forum_threads (id) ON DELETE CASCADE,
    CONSTRAINT forum_thread_votes_user_id_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE forum_reply_votes (
    reply_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reply_id, user_id),
    CONSTRAINT forum_reply_votes_reply_id_fk
        FOREIGN KEY (reply_id) REFERENCES forum_replies (id) ON DELETE CASCADE,
    CONSTRAINT forum_reply_votes_user_id_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE card_progress (
    user_id BIGINT NOT NULL,
    card_id BIGINT NOT NULL,
    repetitions INT NOT NULL DEFAULT 0,
    interval_days INT NOT NULL DEFAULT 0,
    ease_factor NUMERIC(4,2) NOT NULL DEFAULT 2.50,
    last_rating VARCHAR(10) NOT NULL,
    last_reviewed_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    next_review_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, card_id),
    CONSTRAINT card_progress_user_id_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT card_progress_card_id_fk
        FOREIGN KEY (card_id) REFERENCES cards (id) ON DELETE CASCADE,
    CONSTRAINT card_progress_repetitions_check CHECK (repetitions >= 0),
    CONSTRAINT card_progress_interval_days_check CHECK (interval_days >= 0),
    CONSTRAINT card_progress_ease_factor_check CHECK (ease_factor >= 1.30 AND ease_factor <= 4.00),
    CONSTRAINT card_progress_last_rating_check
        CHECK (last_rating IN ('again', 'hard', 'good', 'easy'))
);

CREATE INDEX card_progress_user_due_idx
    ON card_progress (user_id, next_review_at);

CREATE TABLE login_attempts (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX login_attempts_email_ip_time_idx
    ON login_attempts (LOWER(email), ip_address, attempted_at DESC);

CREATE INDEX login_attempts_ip_time_idx
    ON login_attempts (ip_address, attempted_at DESC);

COMMIT;
