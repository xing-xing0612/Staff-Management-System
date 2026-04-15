<?php
require_once 'config.php';
require_once 'includes/mail_helper.php';

// Prevent caching of this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

$message = '';
$error = '';
$step = 'request'; // 'request' or 'reset'

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['email'])) {
        // Step 1: Request password reset
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $error = "Email is required.";
        } else {
            // Check if user exists
            $stmt = $connection->prepare("SELECT id, username, full_name, email FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                
                // Generate a reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token expires in 1 hour
                
                // Store the token in the database
                $stmt = $connection->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
                $stmt->bind_param("ssi", $token, $expires, $user['id']);
                
                if ($stmt->execute()) {
                    // Send email with reset link
                    $reset_link = "http://".$_SERVER['HTTP_HOST'].dirname($_SERVER['PHP_SELF'])."/forgot_password.php?token=".$token;
                    
                    if(sendPasswordResetEmail($email, $user['full_name'], $reset_link)) {
                        $message = "Password reset link has been sent to your email.";
                        $step = 'message_sent';
                    } else {
                        $error = "Failed to send email. Please contact administrator.";
                        error_log("Failed to send password reset email to: $email");
                    }
                } else {
                    $error = "Error processing your request. Please try again.";
                }
            } else {
                $error = "No account found with this email address.";
            }
        }
    } elseif (isset($_POST['new_password']) && isset($_POST['confirm_password']) && isset($_GET['token'])) {
        // Step 2: Reset password
        $token = $_GET['token'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($new_password) || empty($confirm_password)) {
            $error = "Both password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } else {
            // Verify the token
            $stmt = $connection->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                
                // Hash the new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update the password and clear the reset token
                $stmt = $connection->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
                $stmt->bind_param("si", $hashed_password, $user['id']);
                
                if ($stmt->execute()) {
                    $message = "Your password has been reset successfully. You can now log in with your new password.";
                    $step = 'reset_success';
                } else {
                    $error = "Error resetting password. Please try again.";
                }
            } else {
                $error = "Invalid or expired reset token.";
            }
        }
    }
}

// Process GET request for token verification
if (isset($_GET['token']) && empty($_POST)) {
    $token = $_GET['token'];
    
    $stmt = $connection->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $step = 'reset_form';
    } else {
        $error = "Invalid or expired reset token.";
        $step = 'invalid_token';
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Attendance System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 450px;
            max-width: 90%;
        }
        .container h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
            line-height: 1.4;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .btn {
            width: 100%;
            padding: 12px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover {
            background: #0069d9;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }
        .success {
            color: green;
            text-align: center;
            margin-bottom: 15px;
        }
        .info {
            text-align: center;
            margin-bottom: 15px;
            color: #666;
        }
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
        }
        .hidden {
            display: none;
        }
        .password-container {
            position: relative;
            width: 100%;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
            font-size: 18px;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <h2>Reset Your Password</h2>
        
        <?php if (!empty($message)): ?>
            <div class="success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($step == 'request'): ?>
            <div class="info">
                <p>Enter your email address and we'll send you a link to reset your password.</p>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="email">Email Address:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <button type="submit" class="btn">Send Reset Link</button>
            </form>
        <?php elseif ($step == 'message_sent'): ?>
            <div class="info">
                <p>A password reset link has been sent to your email address. Please check your inbox and follow the instructions.</p>
                <p>If you don't see the email, please check your spam folder.</p>
            </div>
        <?php elseif ($step == 'reset_form'): ?>
            <div class="info">
                <p>Please enter your new password.</p>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="new_password">New Password:</label>
                    <div class="password-container">
                        <input type="password" id="new_password" name="new_password" required>
                        <span class="password-toggle" onclick="togglePassword('new_password')">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                                <line x1="3" y1="3" x2="21" y2="21"></line>
                            </svg>
                        </span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password:</label>
                    <div class="password-container">
                        <input type="password" id="confirm_password" name="confirm_password" required>
                        <span class="password-toggle" onclick="togglePassword('confirm_password')">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                                <line x1="3" y1="3" x2="21" y2="21"></line>
                            </svg>
                        </span>
                    </div>
                </div>
                
                <button type="submit" class="btn">Reset Password</button>
            </form>
            
            <div style="margin-top: 15px; text-align: left;">
                <a href="forgot_password.php" style="color: #667eea; text-decoration: none; font-weight: bold;">🔑 Forgot Password?</a>
            </div>
        <?php elseif ($step == 'reset_success'): ?>
            <div class="success">
                <p>Your password has been reset successfully!</p>
                <p><a href="login.php" style="color: #007bff; text-decoration: none;">Click here to login</a></p>
            </div>
        <?php elseif ($step == 'invalid_token'): ?>
            <div class="error">
                <p>Invalid or expired reset token.</p>
            </div>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="login.php">Back to Login</a>
        <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggle = field.nextElementSibling;
            const svg = toggle.querySelector('svg');
            const line = svg.querySelector('line');
            
            if (field.type === 'password') {
                field.type = 'text';
                // Remove the slash line to show eye
                if (line) line.remove();
            } else {
                field.type = 'password';
                // Add the slash line to show eye-slash
                if (!line) {
                    const newLine = document.createElementNS('http://www.w3.org/2000/svg', 'line');
                    newLine.setAttribute('x1', '3');
                    newLine.setAttribute('y1', '3');
                    newLine.setAttribute('x2', '21');
                    newLine.setAttribute('y2', '21');
                    newLine.setAttribute('stroke', 'currentColor');
                    newLine.setAttribute('stroke-width', '2');
                    svg.appendChild(newLine);
                }
            }
        }
        </script>
        </div>
    </div>
</body>
</html>