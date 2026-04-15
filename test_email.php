<?php
// Test script to check if the server can send emails

echo "<h2>Email Configuration Test</h2>";

// Check if mail() function exists
if (function_exists('mail')) {
    echo "<p>✓ mail() function is available</p>";
} else {
    echo "<p>✗ mail() function is NOT available</p>";
}

// Check php.ini settings for mail
echo "<h3>Current Mail Settings:</h3>";
echo "SMTP: " . ini_get('SMTP') . "<br>";
echo "smtp_port: " . ini_get('smtp_port') . "<br>";
echo "sendmail_from: " . ini_get('sendmail_from') . "<br>";
echo "sendmail_path: " . ini_get('sendmail_path') . "<br>";

// Test sending an email (replace with your actual email for testing)
$to = 'test@example.com'; // Replace with a real email for actual testing
$subject = 'Test Email from Attendance System';
$message = 'This is a test email from your attendance system.';
$headers = 'From: noreply@' . $_SERVER['HTTP_HOST'] . "\r\n" .
           'Reply-To: noreply@' . $_SERVER['HTTP_HOST'] . "\r\n" .
           'X-Mailer: PHP/' . phpversion();

if (isset($_GET['send_test']) && $_GET['send_test'] === 'true') {
    echo "<h3>Attempting to send test email...</h3>";
    if (mail($to, $subject, $message, $headers)) {
        echo "<p>✓ Test email sent successfully! Check your inbox (and spam folder).</p>";
    } else {
        echo "<p>✗ Failed to send test email. Server mail configuration may need adjustment.</p>";
    }
} else {
    echo "<p><a href='?send_test=true'>Click here to send test email</a> (Will send to $to)</p>";
}

echo "<h3>Recommendation:</h3>";
echo "<p>For reliable email delivery (especially to Gmail), consider installing and configuring PHPMailer with SMTP settings.</p>";
?>