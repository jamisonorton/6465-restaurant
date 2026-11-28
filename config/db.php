<?php

// Load with require_once; call openDatabase() to get the shared connection.
function openDatabase(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $path = dirname(__DIR__) . '/database/craving-index.db';

    // Prevent SQLite from silently creating an empty database at a wrong path.
    if (!is_file($path)) {
        throw new RuntimeException('Database not found. Run the database setup first.');
    }

    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    return $pdo;
}
