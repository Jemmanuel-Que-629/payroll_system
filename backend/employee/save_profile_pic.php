<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../../app/config.php';

if (!isset($_SESSION['user_id'])) {
	echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
	exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['profile_pic'])) {
	echo json_encode(['success' => false, 'message' => 'No file uploaded.']);
	exit();
}

if ($_FILES['profile_pic']['error'] !== UPLOAD_ERR_OK) {
	echo json_encode(['success' => false, 'message' => 'Upload error.']);
	exit();
}

$tmpName = $_FILES['profile_pic']['tmp_name'];
$originalName = $_FILES['profile_pic']['name'];
$fileSize = $_FILES['profile_pic']['size'];

// Validate file type and size
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$detectedType = mime_content_type($tmpName);

if (!in_array($detectedType, $allowedTypes, true)) {
	echo json_encode(['success' => false, 'message' => 'Invalid image type.']);
	exit();
}

if ($fileSize > 2 * 1024 * 1024) { // 2MB
	echo json_encode(['success' => false, 'message' => 'Image too large (max 2MB).']);
	exit();
}

// Determine file extension and upload path
$ext = pathinfo($originalName, PATHINFO_EXTENSION);
$safeExt = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ext));
if ($safeExt === '') {
	$safeExt = 'jpg';
}

$uploadDir = __DIR__ . '/../../uploads/profile_pics/';
if (!is_dir($uploadDir)) {
	mkdir($uploadDir, 0755, true);
}

// Get existing profile picture name for this user (to delete after successful update)
$oldProfilePic = null;
$stmt = $conn->prepare('SELECT profile_pic FROM users WHERE user_id = ?');
if ($stmt) {
	$stmt->bind_param('i', $user_id);
	$stmt->execute();
	$result = $stmt->get_result();
	if ($row = $result->fetch_assoc()) {
		$oldProfilePic = $row['profile_pic'] ?? null;
	}
	$stmt->close();
}

$newFileName = 'user_' . $user_id . '_' . time() . '.' . $safeExt;
$destPath = $uploadDir . $newFileName;

if (!move_uploaded_file($tmpName, $destPath)) {
	echo json_encode(['success' => false, 'message' => 'Failed to save image.']);
	exit();
}

// Save new file name in DB
$update = $conn->prepare('UPDATE users SET profile_pic = ? WHERE user_id = ?');
if (!$update) {
	echo json_encode(['success' => false, 'message' => 'Failed to update database.']);
	exit();
}

$update->bind_param('si', $newFileName, $user_id);
$update->execute();
$update->close();

// After successfully updating the DB, remove the user's previous profile picture file if it exists
if (!empty($oldProfilePic) && $oldProfilePic !== $newFileName) {
	$oldPath = $uploadDir . $oldProfilePic;
	if (is_file($oldPath)) {
		@unlink($oldPath);
	}
}

$publicUrl = '/payroll_system/uploads/profile_pics/' . $newFileName;

echo json_encode([
	'success'   => true,
	'image_url' => $publicUrl
]);
exit();

