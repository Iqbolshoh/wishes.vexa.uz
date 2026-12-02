<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $name = Env::get('DB_NAME', 'tilakcha_vexa_db');
        $user = Env::get('DB_USER', 'tilakcha_user');
        $pass = Env::get('DB_PASS', '');

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+05:00'",
        ]);

        self::$pdo = $pdo;
        self::ensureSchema($pdo);

        return self::$pdo;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        if (Cache::get('schema_ready_v1') === '1') {
            return;
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                telegram_id BIGINT UNSIGNED NOT NULL,
                username VARCHAR(64) NULL DEFAULT NULL,
                first_name VARCHAR(128) NOT NULL DEFAULT '',
                last_name VARCHAR(128) NOT NULL DEFAULT '',
                referred_by BIGINT UNSIGNED NULL DEFAULT NULL,
                best_score INT UNSIGNED NOT NULL DEFAULT 0,
                plays_count INT UNSIGNED NOT NULL DEFAULT 0,
                last_prediction_date DATE NULL DEFAULT NULL,
                last_prediction_text VARCHAR(512) NULL DEFAULT NULL,
                last_prediction_word VARCHAR(64) NULL DEFAULT NULL,
                is_blocked TINYINT(1) NOT NULL DEFAULT 0,
                can_message TINYINT(1) NOT NULL DEFAULT 0,
                last_seen_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_users_telegram_id (telegram_id),
                KEY idx_users_best_score (best_score DESC, id ASC),
                KEY idx_users_created_at (created_at),
                KEY idx_users_referred_by (referred_by),
                KEY idx_users_broadcast (can_message, is_blocked, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS ornaments (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                owner_telegram_id BIGINT UNSIGNED NOT NULL,
                author_telegram_id BIGINT UNSIGNED NOT NULL,
                author_name VARCHAR(128) NOT NULL,
                is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
                ornament_type VARCHAR(32) NOT NULL,
                pos_x DECIMAL(5,2) NOT NULL,
                pos_y DECIMAL(5,2) NOT NULL,
                message VARCHAR(300) NOT NULL,
                created_at DATETIME NOT NULL,
                KEY idx_ornaments_owner (owner_telegram_id, id DESC),
                KEY idx_ornaments_pair (owner_telegram_id, author_telegram_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS game_scores (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                telegram_id BIGINT UNSIGNED NOT NULL,
                score INT UNSIGNED NOT NULL,
                played_at DATETIME NOT NULL,
                KEY idx_game_scores_user (telegram_id, played_at DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS predictions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                telegram_id BIGINT UNSIGNED NOT NULL,
                prediction_text VARCHAR(512) NOT NULL,
                lucky_word VARCHAR(64) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                KEY idx_predictions_user (telegram_id, created_at DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sponsor_channels (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                chat_id VARCHAR(128) NOT NULL,
                title VARCHAR(160) NOT NULL,
                invite_url VARCHAR(512) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_sponsor_chat_id (chat_id),
                KEY idx_sponsor_active (is_active, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS banners (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(160) NOT NULL,
                subtitle VARCHAR(255) NOT NULL DEFAULT '',
                image_url VARCHAR(512) NULL DEFAULT NULL,
                target_url VARCHAR(512) NOT NULL,
                button_text VARCHAR(64) NOT NULL DEFAULT 'Ochish',
                clicks INT UNSIGNED NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                KEY idx_banners_active (is_active, id DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS broadcasts (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                admin_telegram_id BIGINT UNSIGNED NOT NULL,
                message_text TEXT NOT NULL,
                media_type VARCHAR(16) NOT NULL DEFAULT 'none',
                media_path VARCHAR(512) NULL DEFAULT NULL,
                button_text VARCHAR(128) NULL DEFAULT NULL,
                button_url VARCHAR(512) NULL DEFAULT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'pending',
                total_users INT UNSIGNED NOT NULL DEFAULT 0,
                sent_count INT UNSIGNED NOT NULL DEFAULT 0,
                blocked_count INT UNSIGNED NOT NULL DEFAULT 0,
                failed_count INT UNSIGNED NOT NULL DEFAULT 0,
                last_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                finished_at DATETIME NULL DEFAULT NULL,
                KEY idx_broadcasts_status (status, id DESC)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        Cache::set('schema_ready_v1', '1', 86400);
    }
}
