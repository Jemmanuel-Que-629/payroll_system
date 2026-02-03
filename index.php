<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Secure Access</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #28a745;
            --bg-light: #f8f9fa;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        .main-wrapper {
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            max-width: 900px;
            width: 100%;
            display: flex;
            min-height: 550px;
        }

        /* Branding Side */
        .brand-side {
            background: linear-gradient(135deg, #1e7e34 0%, #28a745 100%);
            width: 40%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            padding: 40px;
            text-align: center;
        }

        .brand-logo { width: 100px; margin-bottom: 20px; }

        /* Form Side */
        .form-side { width: 60%; padding: 50px; }

        /* Floating Label Logic */
        .input-group-custom {
            position: relative;
            margin-bottom: 25px;
        }

        .input-group-custom i.main-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
            z-index: 5;
            transition: var(--transition);
        }

        .form-input {
            width: 100%;
            padding: 22px 15px 10px 45px; /* Extra top padding for the label */
            border: 1.5px solid #dee2e6;
            border-radius: 12px;
            background: var(--bg-light);
            outline: none;
            font-size: 15px;
            transition: var(--transition);
        }

        .form-label {
            position: absolute;
            left: 45px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            pointer-events: none;
            transition: var(--transition);
            font-size: 15px;
        }

        /* The Animation: When focused or has content */
        .form-input:focus ~ .form-label,
        .form-input:not(:placeholder-shown) ~ .form-label {
            top: 10px;
            left: 45px;
            font-size: 11px;
            font-weight: 700;
            color: var(--primary-color);
            transform: translateY(0);
        }

        .form-input:focus {
            border-color: var(--primary-color);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.1);
        }

        .form-input:focus ~ i.main-icon {
            color: var(--primary-color);
        }

        #togglePassword {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #adb5bd;
            z-index: 10;
        }

        .btn-login {
            height: 55px;
            border-radius: 12px;
            font-weight: 600;
            background: var(--primary-color);
            border: none;
            transition: var(--transition);
        }

        .btn-login:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }

        @media (max-width: 768px) {
            .main-wrapper { flex-direction: column; margin: 20px; }
            .brand-side, .form-side { width: 100%; }
        }
    </style>
</head>
<body>

<div class="main-wrapper">
    <div class="brand-side">
        <img src="images/logo.png" alt="Logo" class="brand-logo">
        <h3 class="fw-bold">Payroll System</h3>
        <p class="small opacity-75">Your journey starts here.</p>
    </div>

    <div class="form-side">
        <div class="mb-4">
            <h2 class="fw-bold">Welcome Back!</h2>
            <p class="text-secondary">Please login to continue</p>
        </div>

        <form action="login.php" method="POST">
            <div class="input-group-custom">
                <i class="fa-solid fa-envelope main-icon"></i>
                <input type="email" name="email" class="form-input" placeholder=" " required>
                <label class="form-label">Email Address</label>
            </div>

            <div class="input-group-custom">
                <i class="fa-solid fa-lock main-icon"></i>
                <input type="password" id="passwordInput" name="password" class="form-input" placeholder=" " required>
                <label class="form-label">Password</label>
                <i class="fa-solid fa-eye" id="togglePassword"></i>
            </div>

            <button type="submit" class="btn btn-success w-100 btn-login mb-4">Login</button>
            
            <div class="text-center">
                <a href="forgot_password.php" class="text-decoration-none small text-muted">Forgot Password?</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Toggle Password Visibility
    const togglePassword = document.querySelector('#togglePassword');
    const passwordField = document.querySelector('#passwordInput');

    togglePassword.addEventListener('click', function () {
        const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordField.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });

    // Show login error as SweetAlert toast (top-right)
    document.addEventListener('DOMContentLoaded', function () {
        const params = new URLSearchParams(window.location.search);
        const status = params.get('status');

        if (status === 'error') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Invalid email or password.',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
        }
    });
</script>

</body>
</html>