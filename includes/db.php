<?php
define('DB_FILE', __DIR__ . '/../data/tabungan.db');
define('AVATAR_DIR', __DIR__ . '/../data/avatars/');

function getDB() {
    $dbDir = dirname(DB_FILE);
    if (!is_dir($dbDir)) mkdir($dbDir, 0755, true);
    if (!is_dir(AVATAR_DIR)) mkdir(AVATAR_DIR, 0755, true);

    $db = new PDO('sqlite:' . DB_FILE);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Base tables
    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS goals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            description TEXT,
            target_amount REAL NOT NULL,
            current_amount REAL DEFAULT 0,
            emoji TEXT DEFAULT '🎯',
            color TEXT DEFAULT '#6366f1',
            deadline DATE,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        );
        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            goal_id INTEGER,
            type TEXT NOT NULL,
            amount REAL NOT NULL,
            note TEXT,
            date DATE NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (goal_id) REFERENCES goals(id)
        );
    ");

    // Migrations — safe to run repeatedly (ALTER TABLE IF NOT EXISTS not supported by SQLite,
    // so we catch exceptions instead)
    $cols = array_column($db->query("PRAGMA table_info(users)")->fetchAll(), 'name');
    if (!in_array('display_name', $cols)) {
        $db->exec("ALTER TABLE users ADD COLUMN display_name TEXT");
    }
    if (!in_array('avatar', $cols)) {
        $db->exec("ALTER TABLE users ADD COLUMN avatar TEXT");
    }

    return $db;
}
?>
