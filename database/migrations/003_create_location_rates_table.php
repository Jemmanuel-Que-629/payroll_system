<?php
// Migration: create_location_rates_table_03.php
// Creates a table for location-based daily rates and seeds initial data.

require_once __DIR__ . '/../../app/config.php';

// 1. Create table for location rates
$sql = "
CREATE TABLE IF NOT EXISTS location_rates (
    location_rate_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    location_name VARCHAR(100) NOT NULL UNIQUE,
    daily_rate DECIMAL(10,2) NOT NULL,
    last_updated_by INT UNSIGNED NULL,
    last_update_reason TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_location_rates_user
        FOREIGN KEY (last_updated_by) REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;
";

if ($conn->query($sql) !== TRUE) {
    die("Error creating location_rates table: " . $conn->error . PHP_EOL);
}

echo "location_rates table ready." . PHP_EOL;

// 2. Seed initial data if table is empty
$result = $conn->query("SELECT COUNT(*) AS cnt FROM location_rates");
if (!$result) {
    die("Error checking location_rates count: " . $conn->error . PHP_EOL);
}

$row = $result->fetch_assoc();
if ((int)$row['cnt'] === 0) {

    $seedSql = "
    INSERT INTO location_rates (location_name, daily_rate) VALUES
        ('Naga', 415.00),
        ('Pangasinan', 435.00),
        ('Bulacan', 525.00),
        ('Pampanga', 540.00),
        ('Laguna', 540.00),
        ('Cavite', 540.00),
        ('Biñan', 540.00),
        ('Batangas', 540.00),
        ('San Pedro', 560.00),
        ('Manila', 645.00);
    ";

    if ($conn->query($seedSql) !== TRUE) {
        die("Error inserting seed data: " . $conn->error . PHP_EOL);
    }

    echo "location_rates seed data inserted." . PHP_EOL;
} else {
    echo "location_rates already has data. Skipping seed." . PHP_EOL;
}

$conn->close();
