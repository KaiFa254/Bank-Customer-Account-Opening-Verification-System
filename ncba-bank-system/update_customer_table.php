<?php
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

// Create connection
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Updating Customers Table</h3>";

// Check if address column already exists
$check_sql = "SHOW COLUMNS FROM customers LIKE 'address'";
$result = $conn->query($check_sql);

if ($result->num_rows > 0) {
    echo "✅ Address column already exists<br>";
} else {
    // Add address column
    $alter_sql = "ALTER TABLE customers ADD COLUMN address TEXT AFTER country";
    
    if ($conn->query($alter_sql)) {
        echo "✅ Address column added successfully!<br>";
    } else {
        echo "❌ Error adding address column: " . $conn->error . "<br>";
    }
}

// Also check and add other missing columns
$columns_to_check = [
    'account_number' => "ALTER TABLE customers ADD COLUMN account_number VARCHAR(20) UNIQUE AFTER id_number",
    'temporary_pin' => "ALTER TABLE customers ADD COLUMN temporary_pin VARCHAR(6) AFTER account_number",
    'account_status' => "ALTER TABLE customers ADD COLUMN account_status ENUM('active', 'pending', 'suspended') DEFAULT 'active' AFTER temporary_pin"
];

foreach ($columns_to_check as $column => $sql) {
    $check = $conn->query("SHOW COLUMNS FROM customers LIKE '$column'");
    if ($check->num_rows == 0) {
        if ($conn->query($sql)) {
            echo "✅ $column column added successfully!<br>";
        } else {
            echo "❌ Error adding $column: " . $conn->error . "<br>";
        }
    } else {
        echo "✅ $column column already exists<br>";
    }
}

$conn->close();

echo "<hr>";
echo "<h4>Current Customers Table Structure:</h4>";

// Show current table structure
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
$structure = $conn->query("DESCRIBE customers");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while($row = $structure->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "<td>{$row['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

$conn->close();

echo "<br><a href='admin.php'>Go to Admin Panel</a> | <a href='customer_details.php?id=1'>Test Customer Details</a>";
?>