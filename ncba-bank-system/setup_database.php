<?php
// Database setup script - run this once
$servername = "localhost";
$db_username = "root";
$db_password = "";
$dbname = "authent";

// Create connection
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Drop table if exists and create fresh
$conn->query("DROP TABLE IF EXISTS customers");

// Create customers table with correct structure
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
    echo "✅ Customers table created successfully!<br>";
} else {
    echo "❌ Error creating table: " . $conn->error . "<br>";
}

// Check if users table exists for admin login
$check_users = "SHOW TABLES LIKE 'users'";
$result = $conn->query($check_users);

if ($result->num_rows == 0) {
    $create_users = "CREATE TABLE users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        pwd VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_users)) {
        echo "✅ Users table created successfully!<br>";
        
        // Create a default admin user
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $insert_admin = "INSERT INTO users (username, email, pwd) VALUES ('admin', 'admin@ncbabank.com', '$hashed_password')";
        
        if ($conn->query($insert_admin)) {
            echo "✅ Default admin user created: admin / admin123<br>";
        } else {
            echo "❌ Error creating admin user: " . $conn->error . "<br>";
        }
    }
} else {
    echo "✅ Users table already exists.<br>";
}

$conn->close();
echo "<br>🎉 Database setup complete! <a href='login.php'>Go to Login</a>";
?>