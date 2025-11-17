<?php
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Recreate users table
$conn->query("DROP TABLE IF EXISTS users");
$sql = "CREATE TABLE users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    pwd VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "✅ Users table created<br>";
    
    // Create admin user
    $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
    $insert = "INSERT INTO users (username, email, pwd) VALUES ('admin', 'admin@ncbabank.com', '$hashed_password')";
    
    if ($conn->query($insert)) {
        echo "✅ Admin user created: admin / admin123<br>";
    }
}

// Recreate customers table
$conn->query("DROP TABLE IF EXISTS customers");
$sql = "CREATE TABLE customers (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    id_number VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'Kenya',
    address TEXT,
    status ENUM('pending', 'completed') DEFAULT 'completed',
    registered_by VARCHAR(255) NOT NULL,
    admin_id INT(11) NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "✅ Customers table created<br>";
}

$conn->close();
echo "<br>🎉 Database reset complete! <a href='login.php'>Login Now</a>";
?>