<?php
session_start();
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/* ============================
   ENVIRONMENT DETECTION
============================ */
$isLocal = ($_SERVER['SERVER_NAME'] === 'localhost');

/* ============================
   INPUT CLEANING
============================ */
$emailInput = isset($_POST['email']) ? trim($_POST['email']) : '';
$emailInput = str_replace(["\r", "\n"], '', $emailInput);

if ($emailInput === '' || !filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
    header("Location: forgot_password.php?status=invalid_email");
    exit;
}

/* ============================
   CHECK USER EXISTS
============================ */
$stmt = $conn->prepare("SELECT user_id, email, first_name, last_name FROM users WHERE TRIM(email) = ? LIMIT 1");
if (!$stmt) die("Prepare failed: " . $conn->error);

$stmt->bind_param("s", $emailInput);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

/* SECURITY: always pretend success if user not found */
if (!$user) {
   // Redirect to OTP entry page even if user is not found
   header("Location: forgot_password.php?status=otp_sent");
   exit;
}

$userId = (int)$user['user_id'];
$userEmail = str_replace(["\r", "\n"], '', $user['email']); // CLEAN DB email
$userFirstName = trim($user['first_name'] ?? '');
$userLastName = trim($user['last_name'] ?? '');
$userFullName = trim($userFirstName . ' ' . $userLastName);

// Store context for OTP verification & password reset
$_SESSION['reset_user_id'] = $userId;
$_SESSION['reset_email'] = $userEmail;
unset($_SESSION['reset_verified']);

/* ============================
   LOAD SMTP FROM .env
============================ */
$envPath = __DIR__ . '/.env';
if (!file_exists($envPath)) die("Env file missing");

$env = parse_ini_file($envPath);
$smtpHost = $env['SMTP_HOST'] ?? '';
$smtpUser = $env['SMTP_USER'] ?? '';
$smtpPass = $env['SMTP_PASS'] ?? '';
$smtpPort = (int)($env['SMTP_PORT'] ?? 587);
$smtpFrom = $env['SMTP_FROM'] ?? $smtpUser;
$smtpName = $env['SMTP_FROM_NAME'] ?? 'Payroll System';

if (!$smtpHost || !$smtpUser || !$smtpPass) {
    die("SMTP configuration missing");
}

/* ============================
   GENERATE OTP
============================ */
$otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$expires = (new DateTime('+10 minutes'))->format('Y-m-d H:i:s');

// Build a versatile OTP link (localhost vs production)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
if ($isLocal) {
   // Adjust path if your local project folder name is different
   $baseUrl = $scheme . '://localhost/payroll_system';
} else {
   $host = $_SERVER['HTTP_HOST'] ?? 'your-production-domain.com';
   $baseUrl = $scheme . '://' . $host;
}
$otpLink = $baseUrl . '/otp.php';

/* ============================
   SEND EMAIL (WITH DEBUG)
============================ */
try {
    $mail = new PHPMailer(true);

    // Debug: always prints in browser if local
    $mail->SMTPDebug = $isLocal ? 2 : 0;
    $mail->Debugoutput = $isLocal ? 'echo' : 'error_log';

    $mail->isSMTP();
    $mail->Host = $smtpHost;
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUser;
    $mail->Password = $smtpPass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $smtpPort;

    $mail->setFrom($smtpUser, $smtpName); // MUST MATCH SMTP_USER
    $mail->addAddress($userEmail);

   $mail->isHTML(true);
   $mail->Subject = 'Your Password Reset OTP';
   $mail->Body = "
      <p>Hello " . htmlspecialchars($userFullName !== '' ? $userFullName : $userEmail, ENT_QUOTES, 'UTF-8') . ",</p>
        <p>Your OTP is:</p>
        <h2>$otp</h2>
        <p>Expires in 10 minutes.</p>
      <p>You can also reset via this link:<br>
         <a href='$otpLink'>$otpLink</a>
      </p>
        <p>If you didn't request this, ignore this email.</p>
    ";

    $mail->send(); // If this fails, it will go to catch

} catch (Exception $e) {
    error_log("SMTP ERROR: " . $mail->ErrorInfo);
    die("Email could not be sent. SMTP ERROR: " . $mail->ErrorInfo);
}

/* ============================
   MARK OLD OTPs AS USED
============================ */
$updateOld = $conn->prepare("UPDATE password_reset_otps SET used = 1 WHERE email = ? AND used = 0");
if (!$updateOld) die("Prepare failed: " . $conn->error);
$updateOld->bind_param("s", $userEmail);
$updateOld->execute();
$updateOld->close();

/* ============================
   INSERT NEW OTP
============================ */
$insert = $conn->prepare("
    INSERT INTO password_reset_otps (user_id, email, otp_code, expires_at, used)
    VALUES (?, ?, ?, ?, 0)
");
if (!$insert) die("Prepare failed: " . $conn->error);

$insert->bind_param("isss", $userId, $userEmail, $otp, $expires);
if (!$insert->execute()) die("Execute failed: " . $insert->error);
$insert->close();

/* ============================
   REDIRECT BACK TO FORGOT PASSWORD (SweetAlert)
============================ */
header("Location: forgot_password.php?status=otp_sent");
exit;
