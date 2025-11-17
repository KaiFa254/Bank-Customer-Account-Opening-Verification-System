<?php
// Database setup script - run this once to create the customers table
session_start();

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

// Create customers table with proper structure
$sql = "CREATE TABLE IF NOT EXISTS customers (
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
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_email (email),
    UNIQUE KEY unique_id_number (id_number)
)";

if ($conn->query($sql)) {
    echo "Customers table created successfully!<br>";
    
    // Check if there are any existing customers from old table structure
    $check_old = "SHOW TABLES LIKE 'customers'";
    $result = $conn->query($check_old);
    
    if ($result->num_rows > 0) {
        // Check if we need to migrate data from old structure
        $check_columns = "SHOW COLUMNS FROM customers LIKE 'status'";
        $column_result = $conn->query($check_columns);
        
        if ($column_result->num_rows == 0) {
            // Add status column to existing table
            $alter_sql = "ALTER TABLE customers ADD COLUMN status ENUM('pending', 'completed') DEFAULT 'completed'";
            if ($conn->query($alter_sql)) {
                echo "Status column added to existing table.<br>";
            }
        }
    }
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

$conn->close();
echo "<br>Database setup complete! <a href='admin.php'>Go to Admin Panel</a>";
?>