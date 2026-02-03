<?php
// Migration: alter_user_table_02.php
// Adds an `is_archived` flag to users for soft deletes / archiving.

require_once __DIR__ . '/../../app/config.php';

$sql = "ALTER TABLE users ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER role_id";

if ($conn->query($sql) === TRUE) {
    echo "Migration alter_user_table_02 applied successfully" . PHP_EOL;
} else {
    echo "Error applying migration alter_user_table_02: " . $conn->error . PHP_EOL;
}
