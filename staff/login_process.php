<?php
require_once '../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please fill in all fields";
        header('Location: login.php');
        exit();
    }

    try {
        $stmt = $conn->prepare("SELECT * FROM staff WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['staff_id'] = $user['id'];
            $_SESSION['staff_name'] = $user['name'];
            $_SESSION['staff_email'] = $user['email'];
            $_SESSION['staff_department'] = $user['department'];
            $_SESSION['staff_profile_picture'] = $user['profile_picture'];
            
            // Update last active timestamp
            $stmt = $conn->prepare("UPDATE staff SET last_active = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Redirect to dashboard
            header('Location: dashboard.php');
            exit();
        } else {
            $_SESSION['error'] = "Invalid email or password";
            header('Location: login.php');
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header('Location: login.php');
        exit();
    }
} else {
    header('Location: login.php');
    exit();
}
?> 