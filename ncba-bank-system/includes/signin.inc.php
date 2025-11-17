<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

// Create connection
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

// Check connection
if ($conn->connect_error) {
    $_SESSION['error_message'] = "Database connection failed.";
    header("Location: ../login.php");
    exit();
}

// Log that we reached the script
error_log("SIGNIN_SCRIPT: Reached signin.inc.php");

if (isset($_POST['signin'])) {
    error_log("SIGNIN_SCRIPT: POST data received");

    // Collect form data
    $username = trim($_POST['username']);
    $pwd = $_POST['pwd'];

    // Store username for error retry
    $_SESSION['retained_username'] = $username;

    // Basic validation
    if (empty($username) || empty($pwd)) {
        $_SESSION['error_message'] = "Username and password required";
        header("Location: ../login.php");
        exit();
    }

    error_log("SIGNIN_SCRIPT: Checking user: " . $username);

    // Prepare SQL statement
    $sql = "SELECT id, pwd FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("SIGNIN_SCRIPT: Prepare failed: " . $conn->error);
        $_SESSION['error_message'] = "System error. Please try again.";
        header("Location: ../login.php");
        exit();
    }

    // Bind and execute
    $stmt->bind_param("s", $username);

    if (!$stmt->execute()) {
        error_log("SIGNIN_SCRIPT: Execute failed: " . $stmt->error);
        $_SESSION['error_message'] = "System error. Please try again.";
        header("Location: ../login.php");
        exit();
    }

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $stored_hash = $row['pwd'];
        $user_id = $row['id'];

        error_log("SIGNIN_SCRIPT: User found, verifying password");

        // Verify password
        if (password_verify($pwd, $stored_hash)) {
            // Login successful
            $_SESSION['username'] = $username;
            $_SESSION['id'] = $user_id;

            // Clear any errors
            unset($_SESSION['retained_username']);
            unset($_SESSION['error_message']);

            error_log("SIGNIN_SCRIPT: Login SUCCESS for: " . $username);

            $stmt->close();
            $conn->close();

            header("Location: ../admin.php");
            exit();
        } else {
            error_log("SIGNIN_SCRIPT: Password verification failed");
        }
    } else {
        error_log("SIGNIN_SCRIPT: User not found: " . $username);
    }

    // If we get here, login failed
    $_SESSION['error_message'] = "Invalid username or password";
    $stmt->close();
} else {
    error_log("SIGNIN_SCRIPT: No POST data received");
    $_SESSION['error_message'] = "Invalid request.";
}

$conn->close();
header("Location: ../login.php");
exit();
