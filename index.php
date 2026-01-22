<?php

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Page</title>
    <link rel="stylesheet" href="styles.css">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
     <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<style>
        body{
            font-family: 'Poppins', sans-serif;
        }

        .login-container{
            width: 500px;
        }

        input[type="text"], input[type="password"]{
            height: 45px;
            border-radius: 8px;
            width: 400px;
        }

        #loginButton{
            transform: translateY(-2px);
        }
</style>
<body>
    <div class="container d-flex justify-content-center align-items-center border rounded p-4 shadow login-container mt-5 mb-4">
        <form action="login.php" method="POST" class="login-form">
            <h1>Welcome Back!</h1>
            <p class="text-secondary">Please login to access your account.</p>
            <div class="form-group position-relative mb-3">
                <i class="fa-solid fa-envelope position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" 
                style="z-index: 10;"></i>
                
                <input type="text" name="email" class="form-control ps-5 pe-5" placeholder="Email" required>

            </div>

            <div class="form-group position-relative mb-3">
                <i class="fa-solid fa-lock position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary"
                style="z-index: 10;"></i>

                <input type="password" id="passwordInput" name="password" class="form-control ps-5 pe-5" placeholder="Password" required>
               <i class="fa-solid fa-eye position-absolute top-50 end-0 translate-middle-y me-3 text-secondary mb-3"
                id="togglePassword" style="cursor:pointer; z-index: 10;"></i>
            </div>
            <button type="submit" id="loginButton" class="form-control pe-5 btn btn-success text-center btn-login mb-3">Login</button>
            <p class="text-center" ><a href="forgot_password.php">Forgot Password?</a></p>
        </form>
    </div>
</body>

<!-- jQuery first, then Popper.js, then Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.4.1.slim.min.js" integrity="sha384-J6qa4849blE2+poT4WnyKhv5vZF5SrPo0iEjwBvKU7imGFAV0wwj1yYfoRSJoZ+n" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js" integrity="sha384-Q6E9RHvbIyZFJoft+2mJbHaEWldlvI9IOYy5n3zV9zzTtmI3UksdQRVvoxMfooAo" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const togglePassword = document.querySelector('#togglePassword');
    const passwordField = document.querySelector('#passwordInput');

    togglePassword.addEventListener('click', function () {
        const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordField.setAttribute('type', type);
        
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
</script>

<?php if (isset($_GET['status'])): ?>
<script>
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end', // Options: 'top', 'top-start', 'top-end', 'center', etc.
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    const status = "<?= htmlspecialchars($_GET['status']) ?>";

    if (status === "error") {
        Toast.fire({
            icon: 'error',
            title: 'Invalid Email or Password'
        });
    } else if (status === "logout") {
        Toast.fire({
            icon: 'success',
            title: 'Logged out successfully'
        });
    } else if (status === "success") {
        Toast.fire({
            icon: 'success',
            title: 'Welcome back!'
        });
    }
</script>
<?php endif; ?>

</html>