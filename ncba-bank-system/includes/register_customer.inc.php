<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION["username"])) {
    $_SESSION['customer_error'] = "Please login first.";
    header("Location: ../login.php");
    exit();
}

// Database connection
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    $_SESSION['customer_error'] = "Database connection failed.";
    header("Location: ../admin.php?page=register");
    exit();
}

// Function to generate numeric account number (10 digits)
function generateAccountNumber($conn)
{
    do {
        $account_number = str_pad(mt_rand(1, 9999999999), 10, '0', STR_PAD_LEFT);

        // Check if account number already exists
        $check_sql = "SELECT id FROM customers WHERE account_number = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("s", $account_number);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();
    } while ($exists); // Keep generating until we get a unique number

    return $account_number;
}

// Function to generate temporary PIN
function generateTemporaryPIN()
{
    return str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Function to handle signature upload
function handleSignatureUpload($conn, $signatureMethod)
{
    $signature_type = null;
    $signature_data = null;
    $signature_filename = null;

    if ($signatureMethod === 'upload' && isset($_FILES['signature_photo']) && $_FILES['signature_photo']['error'] === UPLOAD_ERR_OK) {
        $signature_type = 'photo';
        $upload_dir = '../uploads/signatures/';

        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file = $_FILES['signature_photo'];

        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $file_type = mime_content_type($file['tmp_name']);

        if (!in_array($file_type, $allowed_types)) {
            throw new Exception("Invalid file type. Please upload JPG, PNG, or GIF images only.");
        }

        // Validate file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception("File size too large. Maximum allowed size is 2MB.");
        }

        // Generate unique filename
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_signature.' . $file_extension;
        $target_path = $upload_dir . $filename;

        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $signature_filename = $filename;
        } else {
            throw new Exception("Failed to upload signature file.");
        }
    } elseif ($signatureMethod === 'digital' && !empty($_POST['digital_signature'])) {
        $signature_type = 'digital';
        $signature_data = $conn->real_escape_string($_POST['digital_signature']);

        // Validate base64 image data
        if (!preg_match('/^data:image\/(png|jpeg|jpg);base64,/', $signature_data)) {
            throw new Exception("Invalid digital signature format.");
        }
    }

    return [
        'type' => $signature_type,
        'data' => $signature_data,
        'filename' => $signature_filename
    ];
}

// Function to handle passport photo upload
function handlePassportPhotoUpload($conn)
{
    $passport_filename = null;

    if (isset($_FILES['passport_photo']) && $_FILES['passport_photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/passports/';

        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file = $_FILES['passport_photo'];

        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $file_type = mime_content_type($file['tmp_name']);

        if (!in_array($file_type, $allowed_types)) {
            throw new Exception("Invalid passport photo file type. Please upload JPG, PNG images only.");
        }

        // Validate file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception("Passport photo file size too large. Maximum allowed size is 2MB.");
        }

        // Generate unique filename
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_passport.' . $file_extension;
        $target_path = $upload_dir . $filename;

        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            $passport_filename = $filename;
        } else {
            throw new Exception("Failed to upload passport photo.");
        }
    }

    return $passport_filename;
}

// Function to send welcome email (simulated - you'll need to implement actual email)
function sendWelcomeEmail($customerData)
{
    $to = $customerData['email'];
    $subject = "Welcome to NCBA Bank - Your Account Details";

    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .header { background: #1E88E5; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .details { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
            .footer { background: #343a40; color: white; padding: 15px; text-align: center; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h2>Welcome to NCBA Bank!</h2>
        </div>
        <div class='content'>
            <p>Dear <strong>{$customerData['name']}</strong>,</p>
            <p>Welcome to NCBA Bank! Your account has been successfully created.</p>
            
            <div class='details'>
                <h3>Your Account Details:</h3>
                <p><strong>Account Number:</strong> {$customerData['account_number']}</p>
                <p><strong>Temporary PIN:</strong> {$customerData['temporary_pin']}</p>
                <p><strong>Account Type:</strong> Personal Savings Account</p>
            </div>
            
            <p><strong>Important Security Instructions:</strong></p>
            <ul>
                <li>Keep your account number and PIN confidential</li>
                <li>Change your PIN immediately after first login</li>
                <li>Never share your banking details with anyone</li>
                <li>Contact us immediately if you notice any suspicious activity</li>
            </ul>
            
            <p>You can access your account through our mobile app, internet banking, or by visiting any NCBA branch.</p>
            
            <p>Best regards,<br>NCBA Bank Team</p>
        </div>
        <div class='footer'>
            <p>NCBA Bank | Customer Service: +254 700 720 000 | Email: info@ncba.co.ke</p>
        </div>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: NCBA Bank <noreply@ncba.co.ke>" . "\r\n";

    // In a real implementation, you would use PHPMailer or similar
    // For now, we'll log the email instead of sending it
    error_log("WOULD SEND EMAIL TO: " . $to);
    error_log("SUBJECT: " . $subject);
    error_log("MESSAGE: " . strip_tags($message));

    // Uncomment the line below to actually send emails (configure your server first)
    // return mail($to, $subject, $message, $headers);
    return true; // Simulate success for now
}

if (isset($_POST['register_customer'])) {
    // Collect form data
    $name = trim($conn->real_escape_string($_POST['name']));
    $email = trim($conn->real_escape_string($_POST['email']));
    $id_number = trim($conn->real_escape_string($_POST['id_number']));
    $phone = trim($conn->real_escape_string($_POST['phone']));
    $registered_by = $_SESSION["username"];
    $admin_id = $_SESSION["id"];
    $signature_method = isset($_POST['signatureMethod']) ? $_POST['signatureMethod'] : 'upload';

    // Generate account details
    $account_number = generateAccountNumber($conn);
    $temporary_pin = generateTemporaryPIN();

    // Basic validation
    $errors = [];

    if (empty($name)) {
        $errors[] = "Customer name is required";
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email address is required";
    }

    if (empty($id_number)) {
        $errors[] = "ID/Passport number is required";
    }

    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }

    // Validate passport photo
    if (!isset($_FILES['passport_photo']) || $_FILES['passport_photo']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "Passport photo is required";
    } elseif ($_FILES['passport_photo']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Error uploading passport photo. Please try again.";
    }

    // Validate signature based on selected method
    if ($signature_method === 'upload') {
        if (!isset($_FILES['signature_photo']) || $_FILES['signature_photo']['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = "Please upload a signature photo";
        } elseif ($_FILES['signature_photo']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error uploading signature file. Please try again.";
        }
    } elseif ($signature_method === 'digital') {
        if (empty($_POST['digital_signature'])) {
            $errors[] = "Please create and save your digital signature";
        }
    }

    if (count($errors) > 0) {
        $_SESSION['customer_error'] = implode("<br>", $errors);
        header("Location: ../admin.php?page=register");
        exit();
    }

    // Check if email or ID number already exists
    $check_sql = "SELECT id FROM customers WHERE email = ? OR id_number = ?";
    $stmt = $conn->prepare($check_sql);

    if ($stmt === false) {
        $_SESSION['customer_error'] = "Database error.";
        header("Location: ../admin.php?page=register");
        exit();
    }

    $stmt->bind_param("ss", $email, $id_number);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['customer_error'] = "A customer with this email or ID number already exists.";
        $stmt->close();
        header("Location: ../admin.php?page=register");
        exit();
    }
    $stmt->close();

    try {
        // Handle signature upload
        $signature_data = handleSignatureUpload($conn, $signature_method);

        // Handle passport photo upload
        $passport_filename = handlePassportPhotoUpload($conn);

        // Insert new customer with account details, signature, and passport photo
        $sql = "INSERT INTO customers (name, email, id_number, phone, registered_by, admin_id, account_number, temporary_pin, signature_type, signature_data, signature_filename, passport_photo) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            throw new Exception("Database error: " . $conn->error);
        }

        $stmt->bind_param(
            "sssssissssss",
            $name,
            $email,
            $id_number,
            $phone,
            $registered_by,
            $admin_id,
            $account_number,
            $temporary_pin,
            $signature_data['type'],
            $signature_data['data'],
            $signature_data['filename'],
            $passport_filename
        );

        if ($stmt->execute()) {
            // Prepare customer data for email
            $customerData = [
                'name' => $name,
                'email' => $email,
                'account_number' => $account_number,
                'temporary_pin' => $temporary_pin
            ];

            // Send welcome email
            if (sendWelcomeEmail($customerData)) {
                $_SESSION['customer_success'] = "Customer '{$name}' registered successfully! Account Number: {$account_number}, Temporary PIN: {$temporary_pin}. Signature captured. Welcome email sent.";
            } else {
                $_SESSION['customer_success'] = "Customer '{$name}' registered successfully! Account Number: {$account_number}, Temporary PIN: {$temporary_pin}. Signature captured. (Email notification failed)";
            }
        } else {
            throw new Exception("Error registering customer: " . $stmt->error);
        }

        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['customer_error'] = $e->getMessage();

        // Clean up uploaded files if there was an error
        if (isset($signature_data['filename']) && $signature_data['filename']) {
            $file_path = '../uploads/signatures/' . $signature_data['filename'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        if (isset($passport_filename) && $passport_filename) {
            $file_path = '../uploads/passports/' . $passport_filename;
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
    }
} else {
    $_SESSION['customer_error'] = "Invalid form submission.";
}

$conn->close();
header("Location: ../admin.php?page=register");
exit();
?>