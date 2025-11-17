<?php
session_start();
if ($_POST) {
    echo "<h3>✅ FORM SUBMISSION WORKING!</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    // Test the actual login
    $username = $_POST['username'] ?? '';
    $password = $_POST['pwd'] ?? '';
    
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['username'] = 'admin';
        $_SESSION['id'] = 1;
        echo "<p style='color: green;'>✅ Login would be successful!</p>";
        echo "<a href='admin.php'>Go to Admin Dashboard</a>";
    } else {
        echo "<p style='color: red;'>❌ Login would fail</p>";
    }
} else {
    echo "
    <h3>Test Form Submission</h3>
    <form method='POST' action='test_form_submission.php'>
        <input type='text' name='username' placeholder='Username' value='admin' required><br><br>
        <input type='password' name='pwd' placeholder='Password' value='admin123' required><br><br>
        <button type='submit' name='signin'>Test Submit</button>
    </form>
    ";
}
?>