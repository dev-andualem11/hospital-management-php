CREATE TABLE IF NOT EXISTS login_attempts (
    username VARCHAR(50) PRIMARY KEY,
    attempts INT NOT NULL DEFAULT 0,
    locked_until DATETIME NULL
);