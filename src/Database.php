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

        $dbPath = Env::get('DB_PATH', APP_ROOT . '/database/database.sqlite');
        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA synchronous = NORMAL;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');
        $pdo->exec('PRAGMA foreign_keys = ON;');

        self::$pdo = $pdo;
        self::ensureSchema($pdo);

        return self::$pdo;
    }

    private static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                telegram_id INTEGER NOT NULL UNIQUE,
                username TEXT DEFAULT NULL,
                first_name TEXT NOT NULL DEFAULT '',
                last_name TEXT NOT NULL DEFAULT '',
                referred_by INTEGER DEFAULT NULL,
                best_score INTEGER NOT NULL DEFAULT 0,
                plays_count INTEGER NOT NULL DEFAULT 0,
                last_prediction_date TEXT DEFAULT NULL,
                last_prediction_text TEXT DEFAULT NULL,
                last_prediction_word TEXT DEFAULT NULL,
                is_blocked INTEGER NOT NULL DEFAULT 0,
                can_message INTEGER NOT NULL DEFAULT 0,
                last_seen_at TEXT NOT NULL,
                created_at TEXT NOT NULL
            );

            CREATE INDEX IF NOT EXISTS idx_users_best_score ON users(best_score DESC);
            CREATE INDEX IF NOT EXISTS idx_users_created_at ON users(created_at);
            CREATE INDEX IF NOT EXISTS idx_users_referred_by ON users(referred_by);

            CREATE TABLE IF NOT EXISTS ornaments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                owner_telegram_id INTEGER NOT NULL,
                author_telegram_id INTEGER NOT NULL,
                author_name TEXT NOT NULL,
                is_anonymous INTEGER NOT NULL DEFAULT 0,
                ornament_type TEXT NOT NULL,
                pos_x REAL NOT NULL,
                pos_y REAL NOT NULL,
                message TEXT NOT NULL,
                created_at TEXT NOT NULL
            );

            CREATE INDEX IF NOT EXISTS idx_ornaments_owner ON ornaments(owner_telegram_id, created_at DESC);
            CREATE INDEX IF NOT EXISTS idx_ornaments_author_owner ON ornaments(owner_telegram_id, author_telegram_id);

            CREATE TABLE IF NOT EXISTS game_scores (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                telegram_id INTEGER NOT NULL,
                score INTEGER NOT NULL,
                played_at TEXT NOT NULL
            );

            CREATE INDEX IF NOT EXISTS idx_game_scores_user ON game_scores(telegram_id, played_at DESC);

            CREATE TABLE IF NOT EXISTS predictions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                telegram_id INTEGER NOT NULL,
                prediction_text TEXT NOT NULL,
                lucky_word TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS sponsor_channels (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                chat_id TEXT NOT NULL UNIQUE,
                title TEXT NOT NULL,
                invite_url TEXT NOT NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS banners (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                subtitle TEXT NOT NULL DEFAULT '',
                image_url TEXT DEFAULT NULL,
                target_url TEXT NOT NULL,
                button_text TEXT NOT NULL DEFAULT 'Batafsil',
                clicks INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS broadcasts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                admin_telegram_id INTEGER NOT NULL,
                message_text TEXT NOT NULL,
                media_type TEXT NOT NULL DEFAULT 'none',
                media_path TEXT DEFAULT NULL,
                button_text TEXT DEFAULT NULL,
                button_url TEXT DEFAULT NULL,
                status TEXT NOT NULL DEFAULT 'pending',
                total_users INTEGER NOT NULL DEFAULT 0,
                sent_count INTEGER NOT NULL DEFAULT 0,
                blocked_count INTEGER NOT NULL DEFAULT 0,
                failed_count INTEGER NOT NULL DEFAULT 0,
                last_user_id INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                finished_at TEXT DEFAULT NULL
            );
        ");
    }
}
