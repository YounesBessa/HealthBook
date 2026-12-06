-- HealthBook database schema (MariaDB 10.6+ / MySQL 8).
-- Loaded automatically by the database container (compose.demo.yaml), or:
--   mysql -u root -p sante_connecte < database/01_schema.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS rate_limits, password_resets, user_vaccin, vaccins, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(50)  NOT NULL,               -- last name
  surname     VARCHAR(50)  NOT NULL,               -- first name
  email       VARCHAR(200) NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  role        VARCHAR(15)  NOT NULL DEFAULT 'user', -- 'user' or 'admin'
  password    VARCHAR(255) NOT NULL,                -- password_hash()
  status      VARCHAR(15)  NOT NULL DEFAULT 'actif',-- 'actif' or 'desactive'
  PRIMARY KEY (id),
  UNIQUE KEY users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vaccins (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(50)  NOT NULL,
  description TEXT         NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  delay       INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Booster interval in months, 0 = no booster',
  updated_at  DATETIME     NULL,
  status      VARCHAR(15)  NOT NULL DEFAULT 'actif', -- 'actif' or 'desactive'
  PRIMARY KEY (id),
  UNIQUE KEY vaccins_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_vaccin (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_vaccin   INT UNSIGNED NOT NULL,
  id_user     INT UNSIGNED NOT NULL,
  date_vaccin DATE NULL COMMENT 'Date of the last injection',
  PRIMARY KEY (id),
  UNIQUE KEY user_vaccin_unique (id_user, id_vaccin),
  KEY user_vaccin_vaccin (id_vaccin),
  CONSTRAINT user_vaccin_user_fk   FOREIGN KEY (id_user)   REFERENCES users (id)   ON DELETE CASCADE,
  CONSTRAINT user_vaccin_vaccin_fk FOREIGN KEY (id_vaccin) REFERENCES vaccins (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password reset links: only the SHA-256 hash of the token is stored; single use, expiring.
CREATE TABLE password_resets (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64)     NOT NULL,
  expires_at  DATETIME     NOT NULL,
  used_at     DATETIME     NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY password_resets_token (token_hash),
  CONSTRAINT password_resets_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate limiting counter (login, sign-up, password reset). rl_key is a SHA-256 hash.
CREATE TABLE rate_limits (
  id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rl_key  CHAR(64) NOT NULL,
  hit_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY rate_limits_key_time (rl_key, hit_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
