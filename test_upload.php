<?php
echo "<h2>PHP Upload Configuration</h2>";
echo "Loaded php.ini: " . php_ini_loaded_file() . "<br>";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "post_max_size: " . ini_get('post_max_size') . "<br>";
echo "max_execution_time: " . ini_get('max_execution_time') . "<br>";
echo "memory_limit: " . ini_get('memory_limit') . "<br>";

if (ini_get('upload_max_filesize') == '2048M') {
    echo "<p style='color:green'>✓ PHP configuration is CORRECT! You can upload up to 2GB videos.</p>";
} else {
    echo "<p style='color:red'>✗ PHP configuration is NOT updated. Please RESTART Apache!</p>";
}
?>