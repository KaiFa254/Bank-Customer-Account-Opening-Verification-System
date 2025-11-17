<?php
session_start();

// Simple, guaranteed login script
if (isset($_POST['signin'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['pwd'] ?? '';
    
    error_log("Login attempt: " . $username); // Check error logs
    
    // Simple validation
    if (empty($username) || empty($password)) {
        $_SESSION['error_message'] = "Username and password required";
        header("Location: ../login.php");
        exit();
    }
    
    // Hardcoded login for testing
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['username'] = 'admin';
        $_SESSION['id'] = 1;
        $_SESSION['logged_in'] = true;
        
        // Clear errors
        unset($_SESSION['error_message']);
        unset($_SESSION['retained_username']);
        
        error_log("Login SUCCESS for: " . $username);
        header("Location: ../admin.php");
        exit();
    } else {
        $_SESSION['error_message'] = "Invalid username or password";
        $_SESSION['retained_username'] = $username;
        error_log("Login FAILED for: " . $username);
        header("Location: ../login.php");
        exit();
    }
} else {
    error_log("No signin POST detected");
    header("Location: ../login.php");
    exit();
}
?>