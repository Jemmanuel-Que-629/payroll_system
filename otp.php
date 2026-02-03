<?php
session_start();
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($conn)) {
    die('DB connection missing');
}

$message = "";
$messageClass = "";
$passwordResetSuccess = false;

// Session context for reset
$resetEmail = $_SESSION['reset_email'] ?? null;
$resetUserId = $_SESSION['reset_user_id'] ?? null;
$resetVerified = $_SESSION['reset_verified'] ?? false;

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Step 1: Verify OTP
    if (isset($_POST['full_otp'])) {
        $user_otp = $_POST['full_otp'];

        if ($resetEmail) {
            $stmt = $conn->prepare("SELECT id, user_id, email, expires_at FROM password_reset_otps WHERE email = ? AND otp_code = ? AND used = 0 ORDER BY created_at DESC LIMIT 1");
            $stmt->bind_param("ss", $resetEmail, $user_otp);
        } else {
            // Fallback: search by OTP only
            $stmt = $conn->prepare("SELECT id, user_id, email, expires_at FROM password_reset_otps WHERE otp_code = ? AND used = 0 ORDER BY created_at DESC LIMIT 1");
            $stmt->bind_param("s", $user_otp);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $now = new DateTime();
            $expires = new DateTime($row['expires_at']);

            if ($now < $expires) {
                // SUCCESS: Mark as used and allow password reset
                $update = $conn->prepare("UPDATE password_reset_otps SET used = 1 WHERE id = ?");
                $update->bind_param("i", $row['id']);
                $update->execute();

                $_SESSION['reset_verified'] = true;
                $_SESSION['reset_user_id'] = $row['user_id'];
                $_SESSION['reset_email'] = $row['email'];

                $resetVerified = true;
                $resetUserId = $row['user_id'];
                $resetEmail = $row['email'];

                $message = "OTP Verified! You may now reset your password.";
                $messageClass = "alert-success";
            } else {
                $message = "This OTP has expired. Please request a new one.";
                $messageClass = "alert-danger";
            }
        } else {
            $message = "Invalid code. Please check and try again.";
            $messageClass = "alert-danger";
        }
    }

    // Step 2: Handle password reset
    if (isset($_POST['new_password'], $_POST['confirm_password'])) {
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];

        if (!$resetVerified || !$resetUserId) {
            $message = "Session expired or invalid. Please request a new OTP.";
            $messageClass = "alert-danger";
        } elseif ($newPassword === '' || $confirmPassword === '') {
            $message = "Please enter and confirm your new password.";
            $messageClass = "alert-danger";
        } elseif ($newPassword !== $confirmPassword) {
            $message = "Passwords do not match. Please try again.";
            $messageClass = "alert-danger";
        } elseif (strlen($newPassword) < 8) {
            $message = "Password must be at least 8 characters long.";
            $messageClass = "alert-danger";
        } else {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

            $updateUser = $conn->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE user_id = ?");
            $updateUser->bind_param("si", $passwordHash, $resetUserId);

            if ($updateUser->execute()) {
                $message = "Your password has been reset successfully.";
                $messageClass = "alert-success";
                $passwordResetSuccess = true;

                // Send confirmation email
                if ($resetEmail) {
                    try {
                        $envPath = __DIR__ . '/.env';
                        if (file_exists($envPath)) {
                            $env = parse_ini_file($envPath);
                            $smtpHost = $env['SMTP_HOST'] ?? '';
                            $smtpUser = $env['SMTP_USER'] ?? '';
                            $smtpPass = $env['SMTP_PASS'] ?? '';
                            $smtpPort = (int)($env['SMTP_PORT'] ?? 587);
                            $smtpFrom = $env['SMTP_FROM'] ?? $smtpUser;
                            $smtpName = $env['SMTP_FROM_NAME'] ?? 'Payroll System';

                            if ($smtpHost && $smtpUser && $smtpPass) {
                                $mail = new PHPMailer(true);
                                $mail->isSMTP();
                                $mail->Host = $smtpHost;
                                $mail->SMTPAuth = true;
                                $mail->Username = $smtpUser;
                                $mail->Password = $smtpPass;
                                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                                $mail->Port = $smtpPort;

                                $mail->setFrom($smtpUser, $smtpName);
                                $mail->addAddress($resetEmail);
                                $mail->isHTML(true);
                                $mail->Subject = 'Your password has been reset';
                                $mail->Body = '<p>Hello,</p><p>Your account password has been reset successfully.</p><p>If you did not perform this change, please contact support immediately.</p>';

                                $mail->send();
                            }
                        }
                    } catch (Exception $e) {
                        error_log('Password reset email error: ' . $e->getMessage());
                    }
                }

                // Clear reset session data (keep local flags so UI stays on password form)
                unset($_SESSION['reset_verified'], $_SESSION['reset_user_id'], $_SESSION['reset_email']);
            } else {
                $message = "Failed to update password. Please try again.";
                $messageClass = "alert-danger";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background-color: #f4f7f6; height: 100vh; display: flex; align-items: center; }
        .otp-card { border: none; border-radius: 1rem; box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1); }
        .otp-input {
            width: 45px;
            height: 55px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0 4px;
            border: 2px solid #dee2e6;
            border-radius: 0.5rem;
        }
        .otp-input:focus { border-color: #0d6efd; outline: none; box-shadow: 0 0 8px rgba(13, 110, 253, 0.25); }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card otp-card p-4">
                <div class="text-center mb-4">
                    <h4 class="fw-bold">Security Verification</h4>
                    <p class="text-muted small">
                        <?php echo $resetVerified ? 'Create a new password for your account.' : 'Enter the 6-digit code sent to your inbox.'; ?>
                    </p>
                </div>

                <?php if ($message): ?>
                    <div class="alert <?php echo $messageClass; ?> py-2 text-center" role="alert">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <?php if (!$resetVerified): ?>
                    <form method="POST" id="otpForm">
                        <div class="d-flex justify-content-center mb-4">
                            <input type="text" class="form-control otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                            <input type="text" class="form-control otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                            <input type="text" class="form-control otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                            <input type="text" class="form-control otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                            <input type="text" class="form-control otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                            <input type="text" class="form-control otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                        </div>

                        <input type="hidden" name="full_otp" id="full_otp">

                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2">Verify Code</button>
                        
                        <div class="text-center mt-3">
                            <span class="text-muted small">Didn't get the code?</span> 
                            <a href="?" class="small text-decoration-none fw-bold">Resend</a>
                        </div>
                    </form>
                <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="new_password" class="form-label small text-muted text-uppercase fw-semibold">New Password</label>
                            <div class="input-group">
                                <input type="password" name="new_password" id="new_password" class="form-control" required>
                                <button type="button" class="btn btn-outline-secondary" id="toggleNewPassword" aria-label="Toggle password visibility">
                                    <span class="material-symbols-outlined">visibility_off</span>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label small text-muted text-uppercase fw-semibold">Confirm Password</label>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                                <button type="button" class="btn btn-outline-secondary" id="toggleConfirmPassword" aria-label="Toggle password visibility">
                                    <span class="material-symbols-outlined">visibility_off</span>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success w-100 fw-bold py-2">Reset Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    const inputs = document.querySelectorAll('.otp-input');
    const hiddenField = document.getElementById('full_otp');
    const form = document.getElementById('otpForm');

    inputs.forEach((input, index) => {
        // Auto-focus next input
        input.addEventListener('input', (e) => {
            if (e.target.value.length === 1 && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }
            combineOtp();
        });

        // Handle backspace
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !e.target.value && index > 0) {
                inputs[index - 1].focus();
            }
        });

        // Support pasting the whole code
        input.addEventListener('paste', (e) => {
            const data = e.clipboardData.getData('text').split('');
            if (data.length === inputs.length) {
                inputs.forEach((input, i) => input.value = data[i]);
                combineOtp();
            }
        });
    });

    function combineOtp() {
        let otp = "";
        inputs.forEach(input => otp += input.value);
        hiddenField.value = otp;
    }

    // Toggle password visibility for password fields
    const toggleNewPassword = document.getElementById('toggleNewPassword');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');

    function setupToggle(button, inputId) {
        if (!button) return;
        const input = document.getElementById(inputId);
        const icon = button.querySelector('.material-symbols-outlined');
        if (!input || !icon) return;

        button.addEventListener('click', () => {
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.textContent = isPassword ? 'visibility' : 'visibility_off';
        });
    }

    setupToggle(toggleNewPassword, 'new_password');
    setupToggle(toggleConfirmPassword, 'confirm_password');

    // Show SweetAlert on successful password reset
    const passwordResetSuccess = <?php echo $passwordResetSuccess ? 'true' : 'false'; ?>;
    if (passwordResetSuccess) {
        Swal.fire({
            icon: 'success',
            title: 'Password reset successful',
            text: 'Your password has been reset successfully.',
            confirmButtonText: 'OK'
        });
    }
</script>

</body>
</html>
