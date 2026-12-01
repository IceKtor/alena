-- Обновление существующей БД: импортировать один раз через phpMyAdmin.
-- Повторный импорт безопасен; существующие записи не удаляются.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS profile_images (
    photographer_id INT UNSIGNED NOT NULL,
    kind ENUM('avatar','banner') NOT NULL,
    mime ENUM('image/jpeg','image/png') NOT NULL,
    width INT UNSIGNED NOT NULL,
    height INT UNSIGNED NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    version CHAR(32) NOT NULL,
    PRIMARY KEY (photographer_id, kind),
    FOREIGN KEY (photographer_id) REFERENCES photographer_profiles(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booked_dates (
    photographer_id INT UNSIGNED NOT NULL,
    booked_on DATE NOT NULL,
    PRIMARY KEY (photographer_id, booked_on),
    FOREIGN KEY (photographer_id) REFERENCES photographer_profiles(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    photographer_id INT UNSIGNED NOT NULL,
    author_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    body VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_review (photographer_id, author_id),
    INDEX profile_reviews (photographer_id, created_at, id),
    FOREIGN KEY (photographer_id) REFERENCES photographer_profiles(user_id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
