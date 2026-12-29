<?php
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            getenv('MYSQLHOST'), getenv('MYSQLPORT') ?: '3306', getenv('MYSQLDATABASE'));
        $pdo = new PDO($dsn, getenv('MYSQLUSER'), getenv('MYSQLPASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
