<?php
// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Store the logout message in a temporary session variable
$_SESSION['logout_message'] = "You have been successfully logged out!";

// Unset all other session variables
foreach ($_SESSION as $key => $value) {
    if ($key !== 'logout_message') {
        unset($_SESSION[$key]);
    }
}

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirect to the original login page with success message
header('Location: ../staff/login.php?logout=success');
exit();
?> 