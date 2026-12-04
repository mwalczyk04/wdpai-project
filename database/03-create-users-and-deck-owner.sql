BEGIN;

CREATE TABLE users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'USER',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_name_not_blank_check CHECK (btrim(name) <> ''),
    CONSTRAINT users_role_check CHECK (role IN ('USER', 'ADMIN'))
);

CREATE UNIQUE INDEX users_email_unique ON users (LOWER(email));

INSERT INTO users (name, email, password_hash, role)
VALUES
    (
        'Michał',
        'michal@vocabhub.pl',
        '$2y$10$YRexw/hiSgntDwIpKsFzfeAo580VGod9Z9uKAE8Berji9X0K87CX6',
        'USER'
    ),
    (
        'Administrator',
        'admin@vocabhub.pl',
        '$2y$10$Bhrtve18NDjkAfcDO1GVxORKDnjDh7SQXW/ssThsvwS1x2F2UnH9O',
        'ADMIN'
    );

ALTER TABLE decks
    ADD COLUMN user_id BIGINT;

UPDATE decks
SET user_id = (SELECT id FROM users WHERE LOWER(email) = LOWER('michal@vocabhub.pl'));

ALTER TABLE decks
    ALTER COLUMN user_id SET NOT NULL,
    ADD CONSTRAINT decks_user_id_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

CREATE INDEX decks_user_id_idx ON decks (user_id);

COMMIT;
