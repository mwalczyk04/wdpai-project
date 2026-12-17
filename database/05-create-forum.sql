BEGIN;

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

COMMIT;
