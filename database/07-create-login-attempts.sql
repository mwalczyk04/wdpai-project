BEGIN;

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
