<?php
session_start();
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Database Check</h3>";

// Check if users table exists
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows > 0) {
    echo "✅ Users table exists<br>";
    
    // Check table structure
    $structure = $conn->query("DESCRIBE users");
    echo "<h4>Users Table Structure:</h4>";
    while($row = $structure->fetch_assoc()) {
        echo "{$row['Field']} - {$row['Type']}<br>";
    }
    
    // Check if admin user exists
    $admin = $conn->query("SELECT * FROM users WHERE username = 'admin'");
    if ($admin->num_rows > 0) {
        echo "✅ Admin user exists<br>";
        $admin_data = $admin->fetch_assoc();
        echo "Admin password hash: " . substr($admin_data['pwd'], 0, 20) . "...<br>";
    } else {
        echo "❌ Admin user not found<br>";
    }
} else {
    echo "❌ Users table does not exist<br>";
}

// Check if customers table exists
$customers = $conn->query("SHOW TABLES LIKE 'customers'");
if ($customers->num_rows > 0) {
    echo "✅ Customers table exists<br>";
} else {
    echo "❌ Customers table does not exist<br>";
}

$conn->close();
?>