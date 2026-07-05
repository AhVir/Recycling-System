<?php
function getDbConnection(): mysqli
{
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';
    $name = getenv('DB_NAME') ?: 'smart_waste';
    $port = (int) (getenv('DB_PORT') ?: 3306);

    $db = new mysqli($host, $user, $pass, $name, $port);
    if ($db->connect_errno) {
        die('Database connection failed: ' . $db->connect_error);
    }

    $db->set_charset('utf8mb4');
    return $db;
}
