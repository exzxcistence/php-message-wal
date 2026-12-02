CREATE DATABASE IF NOT EXISTS message_wall CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE message_wall;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    display_name VARCHAR(80) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME DEFAULT NULL,
    INDEX messages_created_idx (created_at, id),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
