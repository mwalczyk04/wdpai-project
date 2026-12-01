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
    CONSTRAINT cards_front_not_blank_check
        CHECK (btrim(front) <> ''),
    CONSTRAINT cards_back_not_blank_check
        CHECK (btrim(back) <> '')
);

CREATE INDEX cards_deck_id_created_at_idx ON cards (deck_id, created_at ASC, id ASC);
