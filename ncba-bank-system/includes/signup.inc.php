<?php

// includes 'signup.inc.php';

session_start();

// ⚠️ Database Connection Details (Using your provided credentials)
$servername = "localhost";
$db_username = "root";
$db_password = "";
$dbname = "authent";

// Create connection
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    $_SESSION['signup_error'] = "Database connection failed.";
    header("Location: ../signup.php"); // Assuming your signup page is signup.php
    exit();
}

// Assuming the signup form uses a submit button named 'signup'
if (isset($_POST['signup'])) {
    
    // Collect and sanitize form data
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $pwd = $_POST['pwd'];
    $repeatpwd = $_POST['repeatpwd'];
    
    // --- 1. Basic Input Validation and Error Handling ---
    
    if (empty($username) || empty($email) || empty($pwd) || empty($repeatpwd)) {
        $_SESSION['signup_error'] = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['signup_error'] = "Invalid email format.";
    } elseif ($pwd !== $repeatpwd) {
        $_SESSION['signup_error'] = "Passwords do not match.";
    } else {
        // --- 2. Check if User/Email Already Exists (Security: Use prepared statement) ---
        $sql = "SELECT username FROM users WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $_SESSION['signup_error'] = "Username or email already exists.";
        } else {
            // --- 3. Securely Hash Password ---
            // THIS IS THE CRITICAL FIX: The password must be hashed before storage.
            $hashedPwd = password_hash($pwd, PASSWORD_DEFAULT);
            
            // --- 4. Insert New User into Database ---
            $sql = "INSERT INTO users (username, email, pwd) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            if ($stmt === false) {
                 error_log("Insert prepare failed: " . $conn->error);
                 $_SESSION['signup_error'] = "An internal server error occurred during registration.";
            } else {
                $stmt->bind_param("sss", $username, $email, $hashedPwd);
                
                if ($stmt->execute()) {
                    // Registration successful
                    $_SESSION['signup_success'] = "Registration successful! You can now log in.";
                    header("Location: ../login.php"); 
                    exit();
                } else {
                    $_SESSION['signup_error'] = "Registration failed. Please try again.";
                }
            }
        }
        $stmt->close();
    }
    
    // If there was an error, store input for user convenience and redirect back to signup page
    if (isset($_SESSION['signup_error'])) {
        $_SESSION['retained_username'] = $username;
        $_SESSION['retained_email'] = $email;
        header("Location: ../signup.php");
        exit();
    }
}

$conn->close();

// Fallback redirect if script is accessed directly
header("Location: ../signup.php");
exit();