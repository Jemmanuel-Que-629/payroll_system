<?php
// Always start the session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Middleware to protect routes based on login status and Role ID
 * @param int $required_role The ID of the role allowed (1 for HR, 2 for Accounting)
 */
function protect_page($required_role) {
    
    // Check if user_id session exists (Are they logged in?)
    if (!isset($_SESSION['user_id'])) {
        // Not logged in: Redirect to login with a warning
        header("Location: ../../index.php?status=please_login");
        exit();
    }

    // Check if the user's role matches the page requirement. Role 1 = HR, Role 2 = Accounting
    if ($_SESSION['role_id'] != $required_role) {
        
        // If they are logged in but in the wrong place, redirect them to their correct dashboard instead of kicking them out.
        if ($_SESSION['role_id'] == 1) {
            header("Location: ../../views/hr/dashboard.php?status=unauthorized");
        } elseif ($_SESSION['role_id'] == 2) {
            header("Location: ../../views/accounting/dashboard.php?status=unauthorized");
        } else {
            // If the role is unknown, send to login
            header("Location: ../../index.php?status=unauthorized");
        }
        exit();
    }
}