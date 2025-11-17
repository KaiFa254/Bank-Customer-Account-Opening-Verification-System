<?php
session_start();

// Redirect user to admin.php if they are already logged in
if (isset($_SESSION["username"])) {
    header("location: admin.php");
    exit();
}

// Check for and store error message/username from the session before clearing
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
$retained_username = isset($_SESSION['retained_username']) ? htmlspecialchars($_SESSION['retained_username']) : '';

// Clear session variables after retrieving them
unset($_SESSION['error_message']);
unset($_SESSION['retained_username']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NCBA-Login</title>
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--ncba-primary), var(--ncba-secondary));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            display: flex;
            max-width: 1000px;
            width: 100%;
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            min-height: 600px;
        }

        .login-left {
            flex: 1;
            background: linear-gradient(135deg, var(--ncba-primary), var(--ncba-secondary));
            color: white;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .login-left::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(30deg);
        }

        .bank-logo {
            text-align: center;
            margin-bottom: 40px;
        }

        .bank-logo i {
            font-size: 3rem;
            margin-bottom: 15px;
            display: block;
        }

        .bank-logo h1 {
            font-size: 2.2rem;
            font-weight: 700;
            margin: 0;
        }

        .bank-logo p {
            opacity: 0.9;
            font-size: 1rem;
            margin-top: 5px;
        }

        .features-list {
            list-style: none;
            padding: 0;
            margin-top: 40px;
        }

        .features-list li {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        .features-list i {
            background: rgba(255, 255, 255, 0.2);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 0.9rem;
        }

        .login-right {
            flex: 1;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: white;
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .login-header h2 {
            color: var(--ncba-primary);
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #666;
            font-size: 0.95rem;
        }

        .login-form {
            width: 100%;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--ncba-primary);
            font-size: 0.9rem;
        }

        .input-with-icon {
            position: relative;
        }

        .input-with-icon .form-control {
            padding-left: 45px;
            height: 50px;
            border: 2px solid var(--ncba-border);
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .input-with-icon .form-control:focus {
            border-color: var(--ncba-primary);
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.1);
        }

        .input-with-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ncba-primary);
            font-size: 1.1rem;
        }

        .btn-login {
            background: linear-gradient(135deg, var(--ncba-primary), var(--ncba-accent));
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            height: 50px;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, var(--ncba-secondary), var(--ncba-primary));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 136, 229, 0.3);
        }

        .error-message {
            background: #FFF5F5;
            color: var(--ncba-danger);
            padding: 12px 15px;
            border-radius: 8px;
            border-left: 4px solid var(--ncba-danger);
            margin-bottom: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .demo-accounts {
            background: var(--ncba-light);
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            border-left: 4px solid var(--ncba-primary);
        }

        .demo-accounts h5 {
            color: var(--ncba-primary);
            margin-bottom: 10px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .demo-accounts p {
            font-size: 0.85rem;
            color: #666;
            margin: 5px 0;
            line-height: 1.4;
        }

        .footer-links {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--ncba-border);
        }

        .footer-links a {
            color: var(--ncba-primary);
            text-decoration: none;
            font-size: 0.85rem;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: var(--ncba-secondary);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                max-width: 450px;
            }

            .login-left {
                padding: 30px;
                text-align: center;
            }

            .login-right {
                padding: 30px;
            }

            .features-list li {
                justify-content: center;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-right {
            animation: fadeIn 0.6s ease-out;
        }

        /* Focus states for accessibility */
        .btn-login:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.3);
        }

        .form-control:focus {
            outline: none;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <!-- Left Side - Branding & Features -->
        <div class="login-left">
            <div class="bank-logo">
                <i class="fas fa-university"></i>
                <h1>NCBA BANK</h1>
                <p>Customer Management System</p>
            </div>

            <ul class="features-list">
              
                <li>
                    <i class="fas fa-users-cog"></i>
                    <span>Advanced Customer Management</span>
                </li>
                <li>
                    <i class="fas fa-chart-line"></i>
                    <span>Real-time Analytics & Reports</span>
                </li>
                  <li>
                    <i class="fas fa-user"></i>
                    <span>Customer Insights</span>
                </li>
            </ul>
        </div>

        <!-- Right Side - Login Form -->
        <div class="login-right">
            <div class="login-header">
                <h2>Login</h2>
                <p><b>Access your customer management dashboard</b></p>
            </div>

            <!-- Error Message Display -->
            <?php if (!empty($error_message)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- UPDATED FORM - Added hidden input for signin -->
            <form method="POST" action="includes/signin.inc.php" class="login-form" id="loginForm">
                <!-- Hidden input to ensure signin parameter is always sent -->
                <input type="hidden" name="signin" value="1">

                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text"
                            name="username"
                            id="username"
                            class="form-control"
                            placeholder="Enter your username"
                            value="<?php echo $retained_username; ?>"
                            required
                            autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password"
                            name="pwd"
                            id="password"
                            class="form-control"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password">
                    </div>
                </div>

                <button type="submit" class="btn-login" id="loginButton">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In to Dashboard
                </button>
            </form>

            <!-- Demo Accounts Info -->
            <div class="demo-accounts">
                <h5><i class="fas fa-info-circle"></i> Demo Staff Access</h5>
                <p><strong>Admin:</strong> kirogo / admin123</p>
                <p style="font-size: 0.8rem; color: #888; margin-top: 8px;">
                    Use these credentials to test the system
                </p>
            </div>

            
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-control');

            inputs.forEach(input => {
                // Add focus effect
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });

                input.addEventListener('blur', function() {
                    if (!this.value) {
                        this.parentElement.classList.remove('focused');
                    }
                });
            });

            // Auto-focus username field
            document.getElementById('username')?.focus();

            // Add loading state to login button
            const loginForm = document.querySelector('.login-form');
            loginForm?.addEventListener('submit', function() {
                const btn = this.querySelector('.btn-login');
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
                btn.disabled = true;
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('loginForm');
            const loginButton = document.getElementById('loginButton');

            console.log('Login form loaded');
            console.log('Form action:', loginForm.action);

            // Add form submission logging
            loginForm.addEventListener('submit', function(e) {
                console.log('Form submitted!');
                console.log('Username:', document.getElementById('username').value);
                console.log('Form action URL:', this.action);

                // Show loading state
                loginButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
                loginButton.disabled = true;
            });

            // Test if we can reach the signin script
            fetch('includes/signin.inc.php')
                .then(response => {
                    console.log('Signin script reachable:', response.status);
                })
                .catch(error => {
                    console.log('Signin script NOT reachable:', error);
                });
        });
    </script>
</body>

</html>