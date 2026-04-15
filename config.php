<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', '1');

// Set timezone to Malaysia (UTC+8)
date_default_timezone_set('Asia/Kuala_Lumpur');

// Mail configuration (Gmail SMTP)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USERNAME', 'your_email@gmail.com');       // TODO: Replace with your Gmail address
define('MAIL_PASSWORD', 'your_app_password_here');     // TODO: Replace with your Gmail App Password
define('MAIL_PORT', 587);
define('MAIL_FROM', 'your_email@gmail.com');            // TODO: Replace with your Gmail address

// Create connection
$connection = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$connection) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to utf8
mysqli_set_charset($connection, 'utf8');
?>