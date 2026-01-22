<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Payroll System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            /* Using min-height ensures it centers even if content grows */
            min-height: 100vh;
            display: flex;
            align-items: center; /* Vertical Center */
            justify-content: center; /* Horizontal Center */
            margin: 0;
            padding: 20px; /* Prevents card from touching edges on small screens */
        }

        .forgot-card {
            background: #fff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            max-width: 900px;
            width: 100%;
            min-height: 500px;
            /* Ensures card stays centered in the flex container */
            margin: auto; 
        }

        .image-section {
            background: url('images/forgot_password.avif');
            background-size: cover;
            background-position: center;
            height: 100%;
            width: 100%;
        }

        .form-section {
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* Buttons and Inputs */
        .btn-success {
            background-color: #198754;
            border: none;
            padding: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            background-color: #146c43;
            transform: translateY(-2px);
        }

        .form-control:focus {
            border-color: #198754;
            box-shadow: 0 0 0 0.25rem rgba(25, 135, 84, 0.25);
        }

        .back-to-login {
            text-decoration: none;
            color: #6c757d;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            transition: color 0.2s;
        }

        .back-to-login:hover {
            color: #198754;
        }

        /* Responsive Fix for small screens */
        @media (max-width: 768px) {
            .image-section {
                display: none;
            }
            .form-section {
                padding: 30px;
            }
        }
    </style>
</head>
<body>

<div class="forgot-card row g-0">
    <div class="col-md-6 d-none d-md-block">
        <div class="image-section"></div>
    </div>

    <div class="col-md-6 form-section">
        <div class="mb-4 text-center text-md-start">
            <a href="index.php" class="back-to-login mb-3">
                <span class="material-symbols-outlined me-1 fs-6">arrow_back</span>
                Back to Login
            </a>
            <h3 class="fw-bold text-dark mt-2">Forgot Password?</h3>
            <p class="text-muted">No worries! Enter your registered email below and we will send you an OTP to reset your password.</p>
        </div>

        <form action="send_otp.php" method="POST">
            <div class="mb-4">
                <label for="email" class="form-label text-secondary small fw-semibold text-uppercase">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <span class="material-symbols-outlined text-secondary fs-5">mail</span>
                    </span>
                    <input type="email" name="email" id="email" class="form-control bg-light border-start-0 ps-0" placeholder="example@company.com" required>
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-success shadow-sm rounded-3">
                    Send OTP
                </button>
            </div>
        </form>

        <div class="mt-5 text-center">
            <p class="small text-secondary">If you don't receive an email within 60 seconds, check your spam folder or contact HR Support.</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const params = new URLSearchParams(window.location.search);
        const status = params.get('status');

        if (!status) return;

        let title = '';
        let icon = '';

        if (status === 'otp_sent') {
            title = 'OTP sent to your email';
            icon = 'success';
        } else if (status === 'email_failed') {
            title = 'Failed to send OTP. Please try again.';
            icon = 'error';
        } else if (status === 'email_required') {
            title = 'Please enter your email address.';
            icon = 'warning';
        } else if (status === 'invalid_email') {
            title = 'Please enter a valid email address.';
            icon = 'warning';
        } else if (status === 'server_error') {
            title = 'Server error. Please try again later.';
            icon = 'error';
        }

        if (!title || !icon) return;

        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });

        Toast.fire({
            icon: icon,
            title: title,
        });
    });
</script>
</body>
</html>