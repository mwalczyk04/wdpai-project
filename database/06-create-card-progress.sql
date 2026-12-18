BEGIN;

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

COMMIT;
