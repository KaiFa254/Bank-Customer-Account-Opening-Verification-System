<?php
session_start();
echo "<h3>Local Login Handler</h3>";

if (isset($_POST['signin'])) {
    echo "✅ POST data received:<br>";
    echo "Username: " . ($_POST['username'] ?? '') . "<br>";
    echo "Password: " . ($_POST['pwd'] ?? '') . "<br>";
    
    // Simple login test
    if (($_POST['username'] ?? '') === 'admin' && ($_POST['pwd'] ?? '') === 'admin123') {
        $_SESSION['username'] = 'admin';
        $_SESSION['id'] = 1;
        echo "✅ Login successful!<br>";
        echo "<a href='admin.php'>Go to Admin</a><br>";
        echo "<a href='test_login_process.php'>Back to Test</a>";
    } else {
        echo "❌ Login failed<br>";
        echo "<a href='test_login_process.php'>Back to Test</a>";
    }
} else {
    echo "❌ No POST data<br>";
    echo "<a href='test_login_process.php'>Back to Test</a>";
}

echo "<hr><h4>Session Data:</h4>";
print_r($_SESSION);
?>