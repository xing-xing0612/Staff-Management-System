<?php
// Simple autoloader for PHPMailer
spl_autoload_register(function ($class) {
    // PHPMailer namespace prefix
    $prefix = 'PHPMailer\\PHPMailer\\';
    $len = strlen($prefix);
    
    // Check if the class uses the PHPMailer namespace
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    // Get the relative class name
    $relative_class = substr($class, $len);
    
    // Build the file path
    $file = __DIR__ . '/phpmailer/phpmailer/src/' . $relative_class . '.php';
    
    // If the file exists, require it
    if (file_exists($file)) {
        require $file;
    }
});
