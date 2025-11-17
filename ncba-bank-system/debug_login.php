<?php
session_start();
echo "<h3>Login Debug Information</h3>";

// Check if form is being submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "✅ POST request detected<br>";
    echo "✅ Form data received:<br>";
    echo "Username: " . ($_POST['username'] ?? 'NOT SET') . "<br>";
    echo "Password: " . ($_POST['pwd'] ?? 'NOT SET') . "<br>";
    echo "Signin button: " . ($_POST['signin'] ?? 'NOT SET') . "<br>";
} else {
    echo "❌ No POST request detected<br>";
}

// Check database connection
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    echo "❌ Database connection failed: " . $conn->connect_error . "<br>";
} else {
    echo "✅ Database connection successful<br>";
    
    // Check if admin user exists
    $result = $conn->query("SELECT * FROM users WHERE username = 'admin'");
    if ($result->num_rows > 0) {
        echo "✅ Admin user found in database<br>";
        $user = $result->fetch_assoc();
        echo "Password hash: " . $user['pwd'] . "<br>";
        
        // Test password verification
        $test_password = 'admin123';
        if (password_verify($test_password, $user['pwd'])) {
            echo "✅ Password verification successful<br>";
        } else {
            echo "❌ Password verification failed<br>";
        }
    } else {
        echo "❌ Admin user NOT found in database<br>";
    }
}
$conn->close();

echo "<hr><h4>Session Data:</h4>";
print_r($_SESSION);
?>