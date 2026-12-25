<?php
// SQLite stores its data next to the project, outside the web root.
require_once __DIR__ . '/sqlite-local/adapter.php';

if (!extension_loaded('pdo_sqlite')) {
    http_response_code(500);
    exit('PDO SQLite is not enabled in PHP. See sqlite-kit/README.md.');
}
$directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . basename(__DIR__) . '-sqlite-data';
if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
    throw new RuntimeException('Cannot create SQLite data directory: ' . $directory);
}
$pdo = new PDO('sqlite:' . $directory . DIRECTORY_SEPARATOR . 'tutor-board.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec('PRAGMA busy_timeout = 5000');
$schema = file_get_contents(__DIR__ . '/sqlite-local/schema.sql');
if ($schema === false || $pdo->exec($schema) === false) {
    throw new RuntimeException('Cannot initialize SQLite schema: ' . ($pdo->errorInfo()[2] ?? 'schema missing'));
}
$link = new TutorSqliteConnection($pdo);
