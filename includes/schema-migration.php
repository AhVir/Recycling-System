<?php
require_once __DIR__ . '/db.php';

function ensureProfileSchema(mysqli $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    // Add phone column
    if (!columnExists($db, 'users', 'phone')) {
        $db->query("ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL AFTER password");
    }

    // Add address column
    if (!columnExists($db, 'users', 'address')) {
        $db->query("ALTER TABLE users ADD COLUMN address TEXT NULL AFTER phone");
    }

    // Add profile_image column
    if (!columnExists($db, 'users', 'profile_image')) {
        $db->query("ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) NULL AFTER address");
    }

    // Add updated_at column for tracking last profile update
    if (!columnExists($db, 'users', 'updated_at')) {
        $db->query("ALTER TABLE users ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
    }

    $done = true;
}

function columnExists(mysqli $db, string $table, string $column): bool
{
    $result = $db->query(
        "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS 
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table' AND COLUMN_NAME = '$column'"
    );
    
    if ($result === false) {
        return false;
    }
    
    $row = $result->fetch_assoc();
    return (int)($row['count'] ?? 0) > 0;
}
