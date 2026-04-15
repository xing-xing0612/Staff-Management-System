<?php
// Mail helper functions for the attendance system

// Load PHPMailer autoloader if available
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

/**
 * Send an email - uses PHPMailer if available, otherwise falls back to mail()
 */
function sendEmail($to, $subject, $body, $altBody = '') {
    // Check if PHPMailer is available
    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return sendEmailWithPHPMailer($to, $subject, $body, $altBody);
    } else {
        // Fall back to built-in mail() function
        return sendEmailWithBuiltInFunction($to, $subject, $body);
    }
}

/**
 * Send email using PHPMailer (if installed)
 */
function sendEmailWithPHPMailer($to, $subject, $body, $altBody = '') {
    // Create PHPMailer instance
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();                                       // Set mailer to use SMTP
        $mail->Host       = defined('MAIL_HOST') ? MAIL_HOST : ($_ENV['MAIL_HOST'] ?? 'smtp.gmail.com'); // Use defined constant or env var
        $mail->SMTPAuth   = true;                               // Enable SMTP authentication
        $mail->Username   = defined('MAIL_USERNAME') ? MAIL_USERNAME : ($_ENV['MAIL_USERNAME'] ?? '');
        $mail->Password   = defined('MAIL_PASSWORD') ? MAIL_PASSWORD : ($_ENV['MAIL_PASSWORD'] ?? '');
        
        // Use string for encryption type to avoid undefined constant error
        $mail->SMTPSecure = 'tls'; // Enable TLS encryption
        $mail->Port       = defined('MAIL_PORT') ? MAIL_PORT : ($_ENV['MAIL_PORT'] ?? 587);

        // Recipients
        $fromEmail = defined('MAIL_FROM') ? MAIL_FROM : ($_ENV['MAIL_FROM'] ?? 'noreply@' . $_SERVER['HTTP_HOST']);
        $fromName = 'Employee Management System (EMS)';
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent using PHPMailer. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Send email using PHP's built-in mail() function
 */
function sendEmailWithBuiltInFunction($to, $subject, $body) {
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: ' . (defined('MAIL_FROM') ? MAIL_FROM : ($_ENV['MAIL_FROM'] ?? 'noreply@' . $_SERVER['HTTP_HOST']))
    ];

    return mail($to, $subject, $body, implode("\r\n", $headers));
}

/**
 * Function specifically for sending password reset emails
 */
function sendPasswordResetEmail($email, $fullName, $resetLink) {
    $subject = 'Password Reset Request - Employee Management System (EMS)';

    $body = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Password Reset Request</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            -webkit-text-size-adjust: none;
            -ms-text-size-adjust: none;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 30px 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }
        .content {
            padding: 30px;
            color: #333333;
            line-height: 1.6;
        }
        .content h2 {
            color: #667eea;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-top: 0;
        }
        .content p {
            margin: 15px 0;
            font-size: 16px;
        }
        .reset-button {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white !important;
            text-decoration: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: bold;
            font-size: 16px;
            margin: 20px 0;
            transition: all 0.3s ease;
        }
        .reset-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(102, 126, 234, 0.3);
        }
        .footer {
            background-color: #f9f9f9;
            padding: 20px;
            text-align: center;
            color: #777777;
            font-size: 14px;
            border-top: 1px solid #eeeeee;
        }
        .security-note {
            background-color: #fff8e1;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .expiry-info {
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <table width="100%" cellpadding="0" cellspacing="0" bgcolor="#f4f4f4">
        <tr>
            <td align="center" valign="top">
                <div class="container">
                    <div class="header">
                        <h1>Employee Management System (EMS)</h1>
                    </div>
                    <div class="content">
                        <h2>Password Reset Request</h2>
                        <p>Dear <strong>' . $fullName . '</strong>,</p>
                        
                        <p>We received a request to reset the password for your account. If you initiated this request, please click the button below to reset your password:</p>
                        
                        <p style="text-align: center;">
                            <a href="' . $resetLink . '" class="reset-button">Reset Password</a>
                        </p>
                        
                        <div class="expiry-info">
                            <strong>Important:</strong> This password reset link will expire in 1 hour for security reasons.
                        </div>
                        
                        <div class="security-note">
                            <strong>Security Note:</strong> If you did not request this password reset, please disregard this email and ensure your account security.
                        </div>
                        
                        <p>Alternatively, you can copy and paste this link into your browser:</p>
                        <p style="word-break: break-all; background-color: #f8f9fa; padding: 10px; border-radius: 4px; font-family: monospace;">
                            ' . $resetLink . '
                        </p>
                        
                        <p>Need help? Contact our support team if you encounter any issues with the password reset process.</p>
                        
                        <p>Best regards,<br>
                        The Employee Management System (EMS) Team</p>
                    </div>
                    <div class="footer">
                        <p>This is an automated message, please do not reply directly to this email.</p>
                        <p>&copy; 2026 Employee Management System (EMS). All rights reserved.</p>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>';

    return sendEmail($email, $subject, $body);
}
?>