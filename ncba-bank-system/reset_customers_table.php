<?php
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Drop and recreate the customers table with all columns
$conn->query("DROP TABLE IF EXISTS customers");

$sql = "CREATE TABLE customers (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    id_number VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'Kenya',
    address TEXT,
    account_number VARCHAR(20) UNIQUE,
    temporary_pin VARCHAR(6),
    status ENUM('pending', 'completed') DEFAULT 'completed',
    account_status ENUM('active', 'pending', 'suspended') DEFAULT 'active',
    registered_by VARCHAR(255) NOT NULL,
    admin_id INT(11) NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    account_created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "✅ Customers table created with all columns!<br>";
    
    // Insert sample data for testing
    $sample_data = [
        ['John Doe', 'john@example.com', '12345678', '+254712345678', 'Kenya', '123 Main Street, Nairobi', '1000000001', '123456', 'completed', 'active'],
        ['Jane Smith', 'jane@example.com', '87654321', '+254723456789', 'Kenya', '456 Oak Avenue, Mombasa', '1000000002', '654321', 'pending', 'pending']
    ];
    
    foreach ($sample_data as $data) {
        $insert_sql = "INSERT INTO customers (name, email, id_number, phone, country, address, account_number, temporary_pin, status, account_status, registered_by, admin_id) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'admin', 1)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("ssssssssss", ...$data);
        $stmt->execute();
        $stmt->close();
    }
    
    echo "✅ Sample data inserted!<br>";
} else {
    echo "❌ Error creating table: " . $conn->error . "<br>";
}

$conn->close();
echo "<br>🎉 Database reset complete! <a href='admin.php'>Go to Admin Panel</a>";
?>