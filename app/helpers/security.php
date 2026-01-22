<?php
/* ==========================================
   SECURITY BOOTSTRAP (LOAD ON EVERY REQUEST)
========================================== */

/* ---- SESSION HARDENING ---- */
// These ini settings must be applied BEFORE a session is started.
// If a session is already active (e.g. session_start() was called earlier),
// skip changing them to avoid PHP warnings.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    ini_set('session.gc_maxlifetime', 3600);
}

/* ---- SECURITY HEADERS ---- */
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Permissions-Policy: geolocation=(), camera=()");

// CSP: lock things down but allow required CDNs used by the app
// - Bootstrap CSS/JS:      cdn.jsdelivr.net
// - Google Fonts:          fonts.googleapis.com, fonts.gstatic.com
// - Icons & SweetAlert2:   cdnjs.cloudflare.com, cdn.jsdelivr.net
// - jQuery/Popper:         code.jquery.com, cdn.jsdelivr.net
// - Avatars:               ui-avatars.com
header(
    "Content-Security-Policy: " .
    "default-src 'self'; " .
    "img-src 'self' data: https://ui-avatars.com; " .
    "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.datatables.net; " .
    "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://code.jquery.com https://cdnjs.cloudflare.com https://cdn.datatables.net; " .
    "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.datatables.net;"
);

/* ==========================================
   HELPERS (USE EVERYWHERE)
========================================== */

/* XSS PROTECTION (OUTPUT) */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/* INPUT SANITIZATION */
function clean_input($value) {
    if (!is_string($value)) return $value;
    $value = trim($value);
    return str_replace(["\r", "\n"], '', $value);
}

/* EMAIL SANITIZATION */
function clean_email($email) {
    $email = clean_input($email);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ?: false;
}

/* PASSWORD HASHING */
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/* ==========================================
   CSRF PROTECTION
========================================== */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/* ==========================================
   RATE LIMITING (LOGIN / OTP)
========================================== */
function rate_limit($key, $limit = 5, $seconds = 60) {
    $now = time();
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 1, 'time' => $now];
        return true;
    }
    if ($now - $_SESSION[$key]['time'] > $seconds) {
        $_SESSION[$key] = ['count' => 1, 'time' => $now];
        return true;
    }
    if ($_SESSION[$key]['count'] >= $limit) return false;
    $_SESSION[$key]['count']++;
    return true;
}

/* ==========================================
   FILE UPLOAD SECURITY (SAFE)
========================================== */
function safe_upload($file) {

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Max 10MB
    if ($file['size'] > 10 * 1024 * 1024) {
        return false;
    }

    $allowedMime = [
        // Images
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/avif' => 'avif',

        // Documents
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',

        // Excel
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    // REAL mime check
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!array_key_exists($mime, $allowedMime)) {
        return false;
    }

    return $allowedMime[$mime]; // return extension if valid
}


/* ==========================================
   SAFE REDIRECT
========================================== */
function safe_redirect($path) {
    if (!preg_match('/^[a-zA-Z0-9_\-\/\.]+$/', $path)) {
        die('Invalid redirect');
    }
    header("Location: $path");
    exit;
}

/* ==========================================
   FORCE HTTPS (PRODUCTION)
========================================== */
function force_https() {
    if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
        header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
        exit;
    }
}
