<?php
// Unified backend for employee (user) operations (HR only)

require_once __DIR__ . '/../../app/config.php';
protect_page(1); // function loaded via config/middleware

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['success' => false, 'message' => 'Method not allowed']);
	exit;
}

$action = $_POST['action'] ?? '';

function json_error($message, $code = 400) {
	http_response_code($code);
	echo json_encode(['success' => false, 'message' => $message]);
	exit;
}

// CREATE employee
if ($action === 'create') {
	$email       = trim($_POST['email'] ?? '');
	$firstName   = trim($_POST['first_name'] ?? '');
	$middleName  = trim($_POST['middle_name'] ?? '');
	$lastName    = trim($_POST['last_name'] ?? '');
	$phone       = trim($_POST['phone_number'] ?? '');
	$roleId      = filter_input(INPUT_POST, 'role_id', FILTER_VALIDATE_INT);
	$password    = $_POST['password'] ?? '';

	if (!$email || !$firstName || !$lastName || !$roleId || !$password) {
		json_error('Email, first name, last name, role, and password are required');
	}

	$hashed = password_hash($password, PASSWORD_DEFAULT);

	$stmt = $conn->prepare('INSERT INTO users (email, password_hash, first_name, middle_name, last_name, phone_number, role_id, is_archived) VALUES (?, ?, ?, ?, ?, ?, ?, 0)');
	if (!$stmt) json_error('Database error: prepare failed');

	$stmt->bind_param('ssssssi', $email, $hashed, $firstName, $middleName, $lastName, $phone, $roleId);
	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed');
	}
	$newId = $stmt->insert_id;
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'Employee created', 'user_id' => $newId]);
	exit;
}

// UPDATE employee (basic fields)
if ($action === 'update') {
	$userId     = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
	$email      = trim($_POST['email'] ?? '');
	$firstName  = trim($_POST['first_name'] ?? '');
	$middleName = trim($_POST['middle_name'] ?? '');
	$lastName   = trim($_POST['last_name'] ?? '');
	$phone      = trim($_POST['phone_number'] ?? '');
	$roleId     = filter_input(INPUT_POST, 'role_id', FILTER_VALIDATE_INT);

	if (!$userId || !$email || !$firstName || !$lastName || !$roleId) {
		json_error('User ID, email, first name, last name, and role are required');
	}

	$stmt = $conn->prepare('UPDATE users SET email = ?, first_name = ?, middle_name = ?, last_name = ?, phone_number = ?, role_id = ? WHERE user_id = ?');
	if (!$stmt) json_error('Database error: prepare failed');

	$stmt->bind_param('sssssii', $email, $firstName, $middleName, $lastName, $phone, $roleId, $userId);
	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed');
	}
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'Employee updated']);
	exit;
}

// ARCHIVE employee (soft delete)
if ($action === 'archive') {
	$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
	if (!$userId) json_error('Invalid user ID');

	$stmt = $conn->prepare('UPDATE users SET is_archived = 1 WHERE user_id = ?');
	if (!$stmt) json_error('Database error: prepare failed');
	$stmt->bind_param('i', $userId);
	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed');
	}
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'Employee archived']);
	exit;
}

// DELETE employee (hard delete)
if ($action === 'delete') {
	$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
	if (!$userId) json_error('Invalid user ID');

	$stmt = $conn->prepare('DELETE FROM users WHERE user_id = ?');
	if (!$stmt) json_error('Database error: prepare failed');
	$stmt->bind_param('i', $userId);
	if (!$stmt->execute()) {
		$stmt->close();
		json_error('Database error: execute failed');
	}
	$stmt->close();

	echo json_encode(['success' => true, 'message' => 'Employee deleted']);
	exit;
}

json_error('Unknown action');

