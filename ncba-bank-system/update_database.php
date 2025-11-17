<?php
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Add new columns to customers table
$alter_sql = "ALTER TABLE customers 
    ADD COLUMN account_number VARCHAR(20) UNIQUE,
    ADD COLUMN temporary_pin VARCHAR(6),
    ADD COLUMN account_status ENUM('active', 'pending', 'suspended') DEFAULT 'active',
    ADD COLUMN account_created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";

if ($conn->query($alter_sql)) {
    echo "✅ Database structure updated successfully!<br>";
} else {
    echo "❌ Error updating database: " . $conn->error . "<br>";
}

$conn->close();
echo "<br>🎉 Database update complete! <a href='admin.php'>Go to Admin</a>";
?>