<?php
echo "<h3>Directory Structure Check</h3>";

$base_dir = __DIR__;
echo "Current directory: " . $base_dir . "<br>";

echo "<h4>Checking for includes directory:</h4>";
$includes_dir = $base_dir . '/includes';
if (is_dir($includes_dir)) {
    echo "✅ Includes directory exists: " . $includes_dir . "<br>";
    
    $files = scandir($includes_dir);
    echo "Files in includes directory:<br>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            echo " - " . $file . "<br>";
        }
    }
} else {
    echo "❌ Includes directory NOT found<br>";
}

echo "<h4>Checking for signin.inc.php:</h4>";
$signin_file = $includes_dir . '/signin.inc.php';
if (file_exists($signin_file)) {
    echo "✅ signin.inc.php exists: " . $signin_file . "<br>";
} else {
    echo "❌ signin.inc.php NOT found<br>";
}

echo "<h4>Recommended form action paths:</h4>";
echo "From login.php use: <code>includes/signin.inc.php</code><br>";
echo "Or: <code>./includes/signin.inc.php</code><br>";

echo "<h4>Test Links:</h4>";
echo "<a href='login.php'>Back to Login</a><br>";
echo "<a href='includes/signin.inc.php'>Direct access to signin script (should show error)</a>";
?>