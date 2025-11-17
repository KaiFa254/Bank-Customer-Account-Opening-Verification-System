<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

// Get customer ID from URL
$customer_id = $_GET['id'] ?? 0;

$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "authent";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_customer'])) {
        // Update customer details
        $name = trim($conn->real_escape_string($_POST['name']));
        $email = trim($conn->real_escape_string($_POST['email']));
        $phone = trim($conn->real_escape_string($_POST['phone']));
        $id_number = trim($conn->real_escape_string($_POST['id_number']));
        $address = trim($conn->real_escape_string($_POST['address'] ?? ''));
        $account_status = trim($conn->real_escape_string($_POST['account_status'] ?? 'active'));
        
        $update_sql = "UPDATE customers SET name = ?, email = ?, phone = ?, id_number = ?, address = ?, status = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssssi", $name, $email, $phone, $id_number, $address, $account_status, $customer_id);
        
        if ($stmt->execute()) {
            $_SESSION['customer_success'] = "Customer details updated successfully!";
        } else {
            $_SESSION['customer_error'] = "Error updating customer: " . $stmt->error;
        }
        $stmt->close();
        
    } elseif (isset($_POST['approve_customer'])) {
        // Approve pending customer
        $update_sql = "UPDATE customers SET status = 'completed' WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("i", $customer_id);
        
        if ($stmt->execute()) {
            $_SESSION['customer_success'] = "Customer approved successfully!";
        } else {
            $_SESSION['customer_error'] = "Error approving customer: " . $stmt->error;
        }
        $stmt->close();
    } elseif (isset($_POST['regenerate_pin'])) {
        // Regenerate temporary PIN
        $new_pin = str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        $update_sql = "UPDATE customers SET temporary_pin = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("si", $new_pin, $customer_id);
        
        if ($stmt->execute()) {
            $_SESSION['customer_success'] = "Temporary PIN regenerated: " . $new_pin;
        } else {
            $_SESSION['customer_error'] = "Error regenerating PIN: " . $stmt->error;
        }
        $stmt->close();
    } elseif (isset($_POST['update_signature'])) {
        // Handle signature update
        $signature_method = $_POST['signatureMethod'] ?? 'upload';
        
        // Function to handle signature upload
        function handleSignatureUpdate($conn, $signatureMethod, $customer_id) {
            $signature_type = null;
            $signature_data = null;
            $signature_filename = null;
            
            // Get current signature data to delete old files
            $current_sql = "SELECT signature_type, signature_filename FROM customers WHERE id = ?";
            $stmt = $conn->prepare($current_sql);
            $stmt->bind_param("i", $customer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $current_data = $result->fetch_assoc();
            $stmt->close();
            
            if ($signatureMethod === 'upload' && isset($_FILES['signature_photo']) && $_FILES['signature_photo']['error'] === UPLOAD_ERR_OK) {
                $signature_type = 'photo';
                $upload_dir = 'uploads/signatures/';
                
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
                
                // Delete old signature file if it exists
                if ($current_data['signature_type'] === 'photo' && $current_data['signature_filename']) {
                    $old_file_path = $upload_dir . $current_data['signature_filename'];
                    if (file_exists($old_file_path)) {
                        unlink($old_file_path);
                    }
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
                
                // Delete old signature file if it exists
                if ($current_data['signature_type'] === 'photo' && $current_data['signature_filename']) {
                    $old_file_path = 'uploads/signatures/' . $current_data['signature_filename'];
                    if (file_exists($old_file_path)) {
                        unlink($old_file_path);
                    }
                }
                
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
        
        try {
            $signature_data = handleSignatureUpdate($conn, $signature_method, $customer_id);
            
            $update_sql = "UPDATE customers SET signature_type = ?, signature_data = ?, signature_filename = ? WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("sssi", $signature_data['type'], $signature_data['data'], $signature_data['filename'], $customer_id);
            
            if ($stmt->execute()) {
                $_SESSION['customer_success'] = "Signature updated successfully!";
            } else {
                throw new Exception("Error updating signature: " . $stmt->error);
            }
            $stmt->close();
            
        } catch (Exception $e) {
            $_SESSION['customer_error'] = $e->getMessage();
        }
    }
    
    // Redirect back to avoid form resubmission
    header("Location: customer_details.php?id=" . $customer_id);
    exit();
}

// Fetch customer details
$customer = [];
if ($customer_id) {
    $sql = "SELECT * FROM customers WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result->fetch_assoc();
    $stmt->close();
}

$conn->close();

// If customer not found, redirect to customers list
if (!$customer) {
    header("Location: admin.php?page=customers");
    exit();
}

// Function to get signature display data
function getSignatureDisplay($customer) {
    if (empty($customer['signature_type'])) {
        return null;
    }
    
    if ($customer['signature_type'] === 'photo' && !empty($customer['signature_filename'])) {
        return [
            'type' => 'photo',
            'src' => 'uploads/signatures/' . $customer['signature_filename'],
            'alt' => 'Customer Signature'
        ];
    } elseif ($customer['signature_type'] === 'digital' && !empty($customer['signature_data'])) {
        return [
            'type' => 'digital',
            'src' => $customer['signature_data'],
            'alt' => 'Digital Signature'
        ];
    }
    
    return null;
}

$signature_display = getSignatureDisplay($customer);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details - NCBA Bank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --ncba-primary: #1E88E5;
            --ncba-secondary: #1565C0;
            --ncba-accent: #42A5F5;
            --ncba-light: #E3F2FD;
            --ncba-gray: #F8F9FA;
            --ncba-text: #333333;
            --ncba-border: #E0E0E0;
            --ncba-success: #28A745;
            --ncba-warning: #FFC107;
            --ncba-danger: #DC3545;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            margin: 0;
            padding: 0;
            color: var(--ncba-text);
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, var(--ncba-primary), var(--ncba-secondary));
            color: white;
            padding: 0;
            box-shadow: 2px 0 15px rgba(0,0,0,0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.1);
        }
        
        .sidebar-header h3 {
            margin: 0;
            font-size: 1.4rem;
            font-weight: 700;
            color: white;
        }
        
        .nav-links {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }
        
        .nav-links li {
            margin: 5px 0;
        }
        
        .nav-links a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .nav-links a:hover {
            background: rgba(255, 255, 255, 0.15);
            border-left-color: var(--ncba-accent);
        }
        
        .nav-links a.active {
            background: rgba(66, 165, 245, 0.25);
            border-left-color: var(--ncba-accent);
            color: white;
            font-weight: 600;
        }
        
        .main-content {
            flex: 1;
            padding: 25px;
            margin-left: 260px;
            background: #f5f7fb;
        }
        
        .header {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        
        .content-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .section-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--ncba-border);
        }
        
        .section-header h2 {
            margin: 0;
            color: var(--ncba-primary);
            font-size: 1.4rem;
            font-weight: 700;
        }
        
        .customer-profile-header {
            background: linear-gradient(135deg, var(--ncba-primary), var(--ncba-secondary));
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .profile-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-approve {
            background: var(--ncba-success);
            color: white;
        }
        
        .btn-edit {
            background: var(--ncba-warning);
            color: white;
        }
        
        .btn-regenerate {
            background: var(--ncba-accent);
            color: white;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
        }
        
        .btn-signature {
            background: var(--ncba-primary);
            color: white;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
            align-items: start;
        }
        
        .info-card {
            background: var(--ncba-light);
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid var(--ncba-primary);
            min-height: 200px;
            display: flex;
            flex-direction: column;
        }
        
        .info-card h4 {
            margin: 0 0 15px 0;
            color: var(--ncba-primary);
            font-size: 1rem;
            flex-shrink: 0;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        
        .info-label {
            font-weight: 600;
            color: #666;
        }
        
        .info-value {
            font-weight: 500;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-pending {
            background: #FFF3CD;
            color: #856404;
        }
        
        .status-completed {
            background: #D1ECF1;
            color: #0C5460;
        }
        
        .status-active {
            background: #D4EDDA;
            color: #155724;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--ncba-primary);
            margin-bottom: 8px;
            display: block;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--ncba-border);
            border-radius: 6px;
            font-size: 0.9rem;
            background: white;
            box-sizing: border-box;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid;
            font-weight: 500;
        }
        
        .alert-success {
            background: #F0FFF4;
            border-color: var(--ncba-success);
            color: #2D5A3D;
        }
        
        .alert-error {
            background: #FFF5F5;
            border-color: var(--ncba-danger);
            color: #C53030;
        }
        
        .signature-container {
            text-align: center;
            padding: 15px;
            background: white;
            border: 1px solid var(--ncba-border);
            border-radius: 8px;
            margin: 10px 0;
            max-width: 100%;
            box-sizing: border-box;
        }
        
        .signature-image {
            max-width: 250px;
            max-height: 100px;
            width: auto;
            height: auto;
            border: 1px solid var(--ncba-border);
            border-radius: 4px;
            object-fit: contain;
        }
        
        .signature-placeholder {
            padding: 30px 20px;
            background: var(--ncba-light);
            border-radius: 8px;
            color: #666;
            text-align: center;
            border: 1px dashed var(--ncba-border);
        }
        
        .signature-type-badge {
            display: inline-block;
            background: var(--ncba-primary);
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .signature-timestamp {
            font-size: 0.75rem;
            color: #999;
            margin-top: 8px;
        }
        
        .signature-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        
        .signature-options {
            background: var(--ncba-light);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-with-icon .form-control {
            padding-left: 40px;
        }
        
        .input-with-icon i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ncba-primary);
        }
        
        #signatureCanvas {
            border: 1px solid var(--ncba-border);
            border-radius: 4px;
            background: white;
            cursor: crosshair;
            max-width: 100%;
        }
        
        .signature-preview {
            max-width: 200px;
            max-height: 80px;
            border: 1px solid var(--ncba-border);
            border-radius: 4px;
            margin: 10px auto;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .signature-image {
                max-width: 200px;
                max-height: 80px;
            }
            
            .signature-container {
                padding: 10px;
            }
            
            .profile-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-action {
                width: 200px;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-university"></i> NCBA BANK</h3>
                <p>Customer Management</p>
            </div>
            <ul class="nav-links">
                <li><a href="admin.php?page=dashboard">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a></li>
                <li><a href="admin.php?page=register">
                    <i class="fas fa-user-plus"></i> Register Customer
                </a></li>
                <li><a href="admin.php?page=customers">
                    <i class="fas fa-users"></i> All Customers
                </a></li>
                <li><a href="admin.php?page=reports">
                    <i class="fas fa-chart-bar"></i> Reports
                </a></li>
                <li><a href="admin.php?page=loans">
                    <i class="fas fa-hand-holding-usd"></i> Loans
                </a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="welcome-text">
                        <h1>Customer Details</h1>
                        <p>Manage customer information and account details</p>
                    </div>
                    <div class="user-info">
                        <a href="admin.php?page=customers" class="btn-action btn-back">
                            <i class="fas fa-arrow-left"></i> Back to Customers
                        </a>
                    </div>
                </div>
            </div>

            <!-- Display Messages -->
            <?php if (isset($_SESSION['customer_success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['customer_success']); ?>
                </div>
                <?php unset($_SESSION['customer_success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['customer_error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['customer_error']); ?>
                </div>
                <?php unset($_SESSION['customer_error']); ?>
            <?php endif; ?>

            <!-- Customer Profile Header -->
            <div class="customer-profile-header">
                <h2><?php echo htmlspecialchars($customer['name']); ?></h2>
                <p>Customer ID: <?php echo htmlspecialchars($customer['id']); ?></p>
                
                <div class="profile-actions">
                    <?php if ($customer['status'] === 'pending'): ?>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="approve_customer" class="btn-action btn-approve">
                                <i class="fas fa-check"></i> Approve Customer
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <button type="button" onclick="toggleEditForm()" class="btn-action btn-edit">
                        <i class="fas fa-edit"></i> Edit Details
                    </button>
                    
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="regenerate_pin" class="btn-action btn-regenerate" 
                                onclick="return confirm('Are you sure you want to regenerate the temporary PIN?')">
                            <i class="fas fa-sync"></i> Regenerate PIN
                        </button>
                    </form>
                    
                    <button type="button" onclick="toggleSignatureForm()" class="btn-action btn-signature">
                        <i class="fas fa-signature"></i> Update Signature
                    </button>
                </div>
            </div>

            <!-- Customer Information -->
            <div class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-user-circle"></i> Customer Information</h2>
                </div>

                <!-- Edit Form (Initially Hidden) -->
                <form method="POST" id="editForm" style="display: none;">
                    <div class="info-grid">
                        <div class="info-card">
                            <h4>Personal Information</h4>
                            <div class="form-group">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                            </div>
                        </div>

                        <div class="info-card">
                            <h4>Account Details</h4>
                            <div class="form-group">
                                <label class="form-label">ID Number</label>
                                <input type="text" name="id_number" class="form-control" value="<?php echo htmlspecialchars($customer['id_number']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Account Status</label>
                                <select name="account_status" class="form-control">
                                    <option value="completed" <?php echo ($customer['status'] === 'completed') ? 'selected' : ''; ?>>Completed</option>
                                    <option value="pending" <?php echo ($customer['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div style="text-align: center; margin-top: 20px;">
                        <button type="submit" name="update_customer" class="btn-action btn-approve">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                        <button type="button" onclick="toggleEditForm()" class="btn-action btn-back">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>

                <!-- Signature Update Form (Initially Hidden) -->
                <form method="POST" id="signatureForm" style="display: none;" enctype="multipart/form-data">
                    <div class="signature-options">
                        <h4 style="color: var(--ncba-primary); margin-bottom: 15px;">
                            <i class="fas fa-signature"></i> Update Customer Signature
                        </h4>
                        
                        <!-- Current Signature Preview -->
                        <div style="text-align: center; margin-bottom: 20px;">
                            <h5 style="color: var(--ncba-primary); margin-bottom: 10px;">Current Signature</h5>
                            <?php if ($signature_display): ?>
                                <img src="<?php echo htmlspecialchars($signature_display['src']); ?>" 
                                     alt="<?php echo htmlspecialchars($signature_display['alt']); ?>"
                                     style="max-width: 200px; max-height: 80px; border: 1px solid var(--ncba-border); border-radius: 4px;">
                                <div style="color: #666; font-size: 0.8rem; margin-top: 8px;">
                                    Type: <?php echo ucfirst($customer['signature_type']); ?> Signature
                                </div>
                            <?php else: ?>
                                <div style="padding: 20px; background: var(--ncba-light); border-radius: 6px; color: #666;">
                                    <i class="fas fa-signature" style="font-size: 1.5rem; margin-bottom: 8px;"></i>
                                    <p style="margin: 0; font-size: 0.9rem;">No signature on file</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Option 1: Upload Signature Photo -->
                        <div style="margin-bottom: 20px;">
                            <div style="display: flex; align-items: center; margin-bottom: 10px;">
                                <input type="radio" id="uploadOption" name="signatureMethod" value="upload" checked style="margin-right: 10px;">
                                <label for="uploadOption" style="font-weight: 600; color: var(--ncba-text);">
                                    Upload Signature Photo
                                </label>
                            </div>
                            <div id="uploadSection" style="padding: 15px; background: white; border-radius: 6px; border: 2px dashed var(--ncba-border);">
                                <div style="text-align: center; margin-bottom: 15px;">
                                    <i class="fas fa-camera" style="font-size: 2rem; color: var(--ncba-primary); margin-bottom: 10px;"></i>
                                    <p style="margin: 0; color: #666; font-size: 0.9rem;">
                                        Take a photo of the signed signature paper
                                    </p>
                                </div>
                                <div class="input-with-icon">
                                    <i class="fas fa-paperclip"></i>
                                    <input type="file" class="form-control" id="signature_photo" name="signature_photo" accept="image/*" capture="camera">
                                </div>
                                <div style="color: #666; font-size: 0.85rem; margin-top: 8px;">
                                    Supported formats: JPG, PNG, JPEG. Max size: 2MB
                                </div>
                                
                                <!-- Preview Section -->
                                <div id="signaturePreview" style="display: none; margin-top: 15px; text-align: center;">
                                    <h6 style="color: var(--ncba-primary); margin-bottom: 10px;">New Signature Preview</h6>
                                    <img id="previewImage" src="#" alt="Signature Preview" class="signature-preview">
                                    <button type="button" id="removePreview" class="btn-action btn-back" style="margin-top: 10px;">
                                        <i class="fas fa-times"></i> Remove Photo
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Option 2: Digital Signature Pad -->
                        <div>
                            <div style="display: flex; align-items: center; margin-bottom: 10px;">
                                <input type="radio" id="digitalOption" name="signatureMethod" value="digital" style="margin-right: 10px;">
                                <label for="digitalOption" style="font-weight: 600; color: var(--ncba-text);">
                                    Digital Signature Pad
                                </label>
                            </div>
                            <div id="digitalSection" style="padding: 15px; background: white; border-radius: 6px; border: 2px dashed var(--ncba-border); display: none;">
                                <div style="text-align: center; margin-bottom: 15px;">
                                    <i class="fas fa-mouse-pointer" style="font-size: 2rem; color: var(--ncba-primary); margin-bottom: 10px;"></i>
                                    <p style="margin: 0; color: #666; font-size: 0.9rem;">
                                        Draw your signature using mouse or touch
                                    </p>
                                </div>
                                
                                <!-- Signature Canvas -->
                                <div style="text-align: center;">
                                    <canvas id="signatureCanvas" width="350" height="150"></canvas>
                                    <div style="margin-top: 10px;">
                                        <button type="button" id="clearSignature" class="btn-action btn-back" style="margin-right: 10px;">
                                            <i class="fas fa-eraser"></i> Clear
                                        </button>
                                        <button type="button" id="saveSignature" class="btn-action btn-approve">
                                            <i class="fas fa-save"></i> Save Signature
                                        </button>
                                    </div>
                                </div>
                                <input type="hidden" id="digitalSignature" name="digital_signature">
                            </div>
                        </div>
                    </div>

                    <div style="text-align: center; margin-top: 20px;">
                        <button type="submit" name="update_signature" class="btn-action btn-approve">
                            <i class="fas fa-save"></i> Update Signature
                        </button>
                        <button type="button" onclick="toggleSignatureForm()" class="btn-action btn-back">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>

                <!-- Display View (Initially Visible) -->
                <div id="displayView">
                    <div class="info-grid">
                        <div class="info-card">
                            <h4>Personal Information</h4>
                            <div class="info-item">
                                <span class="info-label">Full Name:</span>
                                <span class="info-value"><?php echo htmlspecialchars($customer['name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Email Address:</span>
                                <span class="info-value"><?php echo htmlspecialchars($customer['email']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Phone Number:</span>
                                <span class="info-value"><?php echo htmlspecialchars($customer['phone']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">ID Number:</span>
                                <span class="info-value"><?php echo htmlspecialchars($customer['id_number']); ?></span>
                            </div>
                        </div>

                        <div class="info-card">
                            <h4>Account Information</h4>
                            <div class="info-item">
                                <span class="info-label">Account Number:</span>
                                <span class="info-value" style="font-weight: 600; color: var(--ncba-primary);">
                                    <?php echo htmlspecialchars($customer['account_number'] ?? 'Not generated'); ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Temporary PIN:</span>
                                <span class="info-value" style="font-family: monospace; background: #fff3cd; padding: 2px 8px; border-radius: 3px;">
                                    <?php echo htmlspecialchars($customer['temporary_pin'] ?? 'Not set'); ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Account Status:</span>
                                <span class="info-value">
                                    <?php 
                                    $status_class = 'status-' . $customer['status'];
                                    $status_text = ucfirst($customer['status']);
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Registration Date:</span>
                                <span class="info-value"><?php echo htmlspecialchars($customer['registration_date']); ?></span>
                            </div>
                        </div>

                        <div class="info-card">
                            <h4>Signature Information</h4>
                            <div class="signature-content">
                                <?php if ($signature_display): ?>
                                    <div class="signature-container">
                                        <span class="signature-type-badge">
                                            <i class="fas fa-signature"></i>
                                            <?php echo ucfirst($customer['signature_type']); ?> Signature
                                        </span>
                                        <img src="<?php echo htmlspecialchars($signature_display['src']); ?>" 
                                             alt="<?php echo htmlspecialchars($signature_display['alt']); ?>"
                                             class="signature-image">
                                        <div class="signature-timestamp">
                                            <i class="fas fa-clock"></i>
                                            Last updated: <?php echo htmlspecialchars($customer['account_created_at'] ?? $customer['registration_date']); ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="signature-placeholder">
                                        <i class="fas fa-signature" style="font-size: 2rem; color: #ccc; margin-bottom: 10px;"></i>
                                        <p style="margin: 0 0 5px 0;">No signature available</p>
                                        <p style="font-size: 0.8rem; color: #999; margin: 0;">Click "Update Signature" to add</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleEditForm() {
            const editForm = document.getElementById('editForm');
            const displayView = document.getElementById('displayView');
            const signatureForm = document.getElementById('signatureForm');
            
            editForm.style.display = editForm.style.display === 'none' ? 'block' : 'none';
            displayView.style.display = displayView.style.display === 'none' ? 'block' : 'none';
            signatureForm.style.display = 'none';
        }

        function toggleSignatureForm() {
            const signatureForm = document.getElementById('signatureForm');
            const displayView = document.getElementById('displayView');
            const editForm = document.getElementById('editForm');
            
            signatureForm.style.display = signatureForm.style.display === 'none' ? 'block' : 'none';
            displayView.style.display = displayView.style.display === 'none' ? 'block' : 'none';
            editForm.style.display = 'none';
            
            // Initialize signature canvas when form is shown
            if (signatureForm.style.display === 'block') {
                initializeSignatureCanvas();
            }
        }

        // Confirm before regenerating PIN
        document.querySelector('form[action*="regenerate_pin"]')?.addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to regenerate the temporary PIN? The old PIN will be invalidated.')) {
                e.preventDefault();
            }
        });

        // Signature functionality
        function initializeSignatureCanvas() {
            const uploadOption = document.getElementById('uploadOption');
            const digitalOption = document.getElementById('digitalOption');
            const uploadSection = document.getElementById('uploadSection');
            const digitalSection = document.getElementById('digitalSection');
            const signaturePhoto = document.getElementById('signature_photo');
            const previewImage = document.getElementById('previewImage');
            const signaturePreview = document.getElementById('signaturePreview');
            const removePreview = document.getElementById('removePreview');
            const signatureCanvas = document.getElementById('signatureCanvas');
            const clearSignature = document.getElementById('clearSignature');
            const saveSignature = document.getElementById('saveSignature');
            const digitalSignature = document.getElementById('digitalSignature');

            // Toggle between upload and digital signature options
            uploadOption.addEventListener('change', function() {
                if (this.checked) {
                    uploadSection.style.display = 'block';
                    digitalSection.style.display = 'none';
                }
            });

            digitalOption.addEventListener('change', function() {
                if (this.checked) {
                    uploadSection.style.display = 'none';
                    digitalSection.style.display = 'block';
                }
            });

            // Handle signature photo preview
            signaturePhoto.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImage.src = e.target.result;
                        signaturePreview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });

            // Remove preview
            removePreview.addEventListener('click', function() {
                signaturePhoto.value = '';
                previewImage.src = '#';
                signaturePreview.style.display = 'none';
            });

            // Digital Signature Canvas
            const canvas = signatureCanvas;
            const ctx = canvas.getContext('2d');
            let isDrawing = false;
            let lastX = 0;
            let lastY = 0;

            // Set canvas background to white
            ctx.fillStyle = 'white';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            // Drawing functions
            function startDrawing(e) {
                isDrawing = true;
                [lastX, lastY] = getCoordinates(e);
            }

            function draw(e) {
                if (!isDrawing) return;
                
                ctx.strokeStyle = '#000';
                ctx.lineWidth = 2;
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';
                
                const [x, y] = getCoordinates(e);
                
                ctx.beginPath();
                ctx.moveTo(lastX, lastY);
                ctx.lineTo(x, y);
                ctx.stroke();
                
                [lastX, lastY] = [x, y];
            }

            function stopDrawing() {
                isDrawing = false;
            }

            function getCoordinates(e) {
                const rect = canvas.getBoundingClientRect();
                let x, y;
                if (e.type.includes('touch')) {
                    x = e.touches[0].clientX - rect.left;
                    y = e.touches[0].clientY - rect.top;
                } else {
                    x = e.clientX - rect.left;
                    y = e.clientY - rect.top;
                }
                return [x, y];
            }

            // Event listeners for drawing
            canvas.addEventListener('mousedown', startDrawing);
            canvas.addEventListener('mousemove', draw);
            canvas.addEventListener('mouseup', stopDrawing);
            canvas.addEventListener('mouseout', stopDrawing);

            // Touch events for mobile devices
            canvas.addEventListener('touchstart', startDrawing);
            canvas.addEventListener('touchmove', draw);
            canvas.addEventListener('touchend', stopDrawing);

            // Clear signature
            clearSignature.addEventListener('click', function() {
                ctx.fillStyle = 'white';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                digitalSignature.value = '';
            });

            // Save signature as base64
            saveSignature.addEventListener('click', function() {
                const dataURL = canvas.toDataURL('image/png');
                digitalSignature.value = dataURL;
                alert('Digital signature saved successfully!');
            });
        }

        // Form validation for signature update
        document.getElementById('signatureForm')?.addEventListener('submit', function(e) {
            const signatureMethod = document.querySelector('input[name="signatureMethod"]:checked').value;
            
            if (signatureMethod === 'upload' && !document.getElementById('signature_photo').files[0]) {
                e.preventDefault();
                alert('Please upload a signature photo or switch to digital signature.');
                return;
            }
            
            if (signatureMethod === 'digital' && !document.getElementById('digitalSignature').value) {
                e.preventDefault();
                alert('Please create and save your digital signature first.');
                return;
            }
        });
    </script>
</body>
</html>