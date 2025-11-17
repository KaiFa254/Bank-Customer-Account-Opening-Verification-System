<?php
session_start();
// Test the entire login process
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Login Process</title>
</head>
<body>
    <h3>Test Login Process</h3>
    
    <form method="POST" action="includes/signin.inc.php">
        <h4>Test Form 1: Direct to signin.inc.php</h4>
        <input type="text" name="username" value="admin" required><br>
        <input type="password" name="pwd" value="admin123" required><br>
        <button type="submit" name="signin">Test Login</button>
    </form>
    
    <hr>
    
    <form method="POST" action="test_login_handler.php">
        <h4>Test Form 2: Local handler</h4>
        <input type="text" name="username" value="admin" required><br>
        <input type="password" name="pwd" value="admin123" required><br>
        <button type="submit" name="signin">Test Login (Local)</button>
    </form>
    
    <hr>
    
    <div>
        <h4>Current Session Status:</h4>
        <pre><?php print_r($_SESSION); ?></pre>
    </div>
</body>
</html>