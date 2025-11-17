<?php
session_start();

// Log everything for debugging
error_log("WORKING_SIGNIN: Script accessed");
error_log("WORKING_SIGNIN: POST data: " . print_r($_POST, true));

if (isset($_POST['signin'])) {
    error_log("WORKING_SIGNIN: Signin POST detected");
    
    $username = $_POST['username'] ?? '';
    $password = $_POST['pwd'] ?? '';
    
    // Simple hardcoded login
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['username'] = 'admin';
        $_SESSION['id'] = 1;
        $_SESSION['logged_in'] = true;
        
        error_log("WORKING_SIGNIN: Login SUCCESS, redirecting to admin.php");
        header("Location: ../admin.php");
        exit();
    } else {
        $_SESSION['error_message'] = "Invalid username or password";
        $_SESSION['retained_username'] = $username;
        error_log("WORKING_SIGNIN: Login FAILED");
        header("Location: ../login.php");
        exit();
    }
} else {
    error_log("WORKING_SIGNIN: No signin POST, redirecting to login");
    header("Location: ../login.php");
    exit();
}
?>