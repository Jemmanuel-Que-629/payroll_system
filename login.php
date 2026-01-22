<?php
session_start();
require_once 'app/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL));
    $password = $_POST['password'];

    // SQL fix: Ensure you are selecting the correct columns
    $sql = "SELECT user_id, password_hash, role_id FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // password_verify returns true or false
        if (password_verify($password, $user['password_hash'])) {
            
            // 1. Set Sessions
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['login_success'] = true;

            // 2. Redirect based on role
            if ($user['role_id'] == 1) {
                header("Location: views/hr/dashboard.php");
            } else {
                header("Location: views/accounting/dashboard.php");
            }
            exit(); // ALWAYS exit after header to stop script execution
        }
    }

    // 3. If it reaches this point, login FAILED
    header("Location: index.php?status=error");
    exit();
}