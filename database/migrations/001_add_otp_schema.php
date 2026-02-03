<?php
// Simple migration script to create an OTP table for password resets.
// You can run this once in the browser or via CLI to create the table.

require_once __DIR__ . '/../../app/config.php';

// SQL for OTP storage
$sql = "CREATE TABLE IF NOT EXISTS password_reset_otps (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
	user_id INT(10) UNSIGNED NULL,
	email VARCHAR(255) NOT NULL,
	otp_code VARCHAR(10) NOT NULL,
	expires_at DATETIME NOT NULL,
	used TINYINT(1) NOT NULL DEFAULT 0,
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_email_expires (email, expires_at),
	INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

if ($conn->query($sql) === TRUE) {
	echo "OTP schema created or already exists.";
} else {
	echo "Error creating OTP schema: " . $conn->error;
}

// Close connection if desired (optional since script ends)
$conn->close();

