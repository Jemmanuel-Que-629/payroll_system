<?php
// 1. Include the middleware and protect the page
// Adjust the path to where your auth.php is located
require_once '../../app/middleware/auth.php';

// This ensures ONLY Accounting (Role 2) can access this page
protect_page(2); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounting Dashboard | Faculty Load</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; }
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
    </style>
</head>
<body>

<?php include '../../global/header.php'; ?>

<?php include '../../global/sidebar.php'; ?>

<div id="main-content">
        <div class="container-fluid">
             <h1>Welcome to the Dashboard</h1>
        </div>
</div>

<?php if (isset($_SESSION['login_success'])): ?>
    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        Toast.fire({
            icon: 'success',
            title: 'Welcome back Accounting!',
            text: 'Signed in successfully.'
        });
    </script>
    <?php unset($_SESSION['login_success']); ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>