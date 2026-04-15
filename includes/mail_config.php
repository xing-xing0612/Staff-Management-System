<?php
// Mail configuration settings
// Update these values with your own email settings

// For Gmail, you'll need to use an App Password
// Go to Google Account Settings > Security > App passwords to generate one
define('MAIL_HOST', 'smtp.gmail.com');      // SMTP server for Gmail
define('MAIL_PORT', 587);                   // Port for TLS encryption
define('MAIL_USERNAME', '');                // Your Gmail address
define('MAIL_PASSWORD', '');                // Your Gmail app password (NOT your regular password!)
define('MAIL_ENCRYPTION', 'tls');           // Encryption method (tls or ssl)
define('MAIL_FROM', 'noreply@attendance-system.local');  // From address

// To use this configuration in your application, uncomment the following lines:
/*
$_ENV['MAIL_HOST'] = MAIL_HOST;
$_ENV['MAIL_PORT'] = MAIL_PORT;
$_ENV['MAIL_USERNAME'] = MAIL_USERNAME;
$_ENV['MAIL_PASSWORD'] = MAIL_PASSWORD;
$_ENV['MAIL_ENCRYPTION'] = MAIL_ENCRYPTION;
$_ENV['MAIL_FROM'] = MAIL_FROM;
*/
?>