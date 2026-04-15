<?php
// Password Fix Tool for Attendance Management System
// This script allows you to reset passwords for admin and employee accounts

require_once 'config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Password Fix Tool</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f4f4f4; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        h1 { color: #333; text-align: center; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        .password-container { position: relative; width: 100%; }
        input[type='password'], input[type='text'] { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; box-sizing: border-box; }
        .password-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #666; font-size: 18px; }
        .btn { background: #667eea; color: white; padding: 12px 25px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; width: 100%; margin-top: 10px; }
        .btn:hover { background: #5a6fd8; }
        .message { padding: 15px; margin: 20px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
<div class='container'>
<h1>🔐 Password Fix Tool</h1>";

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_password = trim($_POST['admin_password']);
    $employee_password = trim($_POST['employee_password']);
    $confirm_admin = trim($_POST['confirm_admin']);
    $confirm_employee = trim($_POST['confirm_employee']);
    
    // Validation
    if (empty($admin_password) || empty($employee_password)) {
        $error = "Both passwords are required.";
    } elseif ($admin_password !== $confirm_admin) {
        $error = "Admin password confirmation does not match.";
    } elseif ($employee_password !== $confirm_employee) {
        $error = "Employee password confirmation does not match.";
    } elseif (strlen($admin_password) < 6 || strlen($employee_password) < 6) {
        $error = "Passwords must be at least 6 characters long.";
    } else {
        // Hash passwords
        $admin_hash = password_hash($admin_password, PASSWORD_DEFAULT);
        $employee_hash = password_hash($employee_password, PASSWORD_DEFAULT);
        
        // Update admin password
        $admin_update = "UPDATE users SET password = ? WHERE username = 'admin'";
        $stmt = $connection->prepare($admin_update);
        $stmt->bind_param("s", $admin_hash);
        
        if ($stmt->execute()) {
            // Update employee password
            $employee_update = "UPDATE users SET password = ? WHERE username = 'employee'";
            $stmt2 = $connection->prepare($employee_update);
            $stmt2->bind_param("s", $employee_hash);
            
            if ($stmt2->execute()) {
                $message = "✅ Passwords updated successfully!<br><br>";
                $message .= "<strong>New Credentials:</strong><br>";
                $message .= "Admin: admin / $admin_password<br>";
                $message .= "Employee: employee / $employee_password<br><br>";
                $message .= "⚠️ <strong>Please change these passwords after first login for security!</strong>";
            } else {
                $error = "Error updating employee password: " . $connection->error;
            }
            
            $stmt2->close();
        } else {
            $error = "Error updating admin password: " . $connection->error;
        }
        
        $stmt->close();
    }
}

if (!empty($message)) {
    echo "<div class='message success'>$message</div>";
}

if (!empty($error)) {
    echo "<div class='message error'>$error</div>";
}

echo "
<div class='info'>
    <h3>ℹ️ Current Default Credentials:</h3>
    <p><strong>Admin:</strong> admin / admin123</p>
    <p><strong>Employee:</strong> employee / emp123</p>
    <p><br>Use this tool to change passwords to something more secure.</p>
</div>

<form method='POST'>
    <div class='form-group'>
        <label for='admin_password'>New Admin Password:</label>
        <div class='password-container'>
            <input type='password' id='admin_password' name='admin_password' placeholder='Enter new admin password' required>
            <span class='password-toggle' onclick='togglePassword(\"admin_password\")'>
                <svg width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'>
                    <path d='M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z'></path>
                    <circle cx='12' cy='12' r='3'></circle>
                    <line x1='3' y1='3' x2='21' y2='21'></line>
                </svg>
            </span>
        </div>
    </div>
    
    <div class='form-group'>
        <label for='confirm_admin'>Confirm Admin Password:</label>
        <div class='password-container'>
            <input type='password' id='confirm_admin' name='confirm_admin' placeholder='Confirm admin password' required>
            <span class='password-toggle' onclick='togglePassword(\"confirm_admin\")'>
                <svg width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'>
                    <path d='M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z'></path>
                    <circle cx='12' cy='12' r='3'></circle>
                    <line x1='3' y1='3' x2='21' y2='21'></line>
                </svg>
            </span>
        </div>
    </div>
    
    <div class='form-group'>
        <label for='employee_password'>New Employee Password:</label>
        <div class='password-container'>
            <input type='password' id='employee_password' name='employee_password' placeholder='Enter new employee password' required>
            <span class='password-toggle' onclick='togglePassword(\"employee_password\")'>
                <svg width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'>
                    <path d='M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z'></path>
                    <circle cx='12' cy='12' r='3'></circle>
                    <line x1='3' y1='3' x2='21' y2='21'></line>
                </svg>
            </span>
        </div>
    </div>
    
    <div class='form-group'>
        <label for='confirm_employee'>Confirm Employee Password:</label>
        <div class='password-container'>
            <input type='password' id='confirm_employee' name='confirm_employee' placeholder='Confirm employee password' required>
            <span class='password-toggle' onclick='togglePassword(\"confirm_employee\")'>
                <svg width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'>
                    <path d='M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z'></path>
                    <circle cx='12' cy='12' r='3'></circle>
                    <line x1='3' y1='3' x2='21' y2='21'></line>
                </svg>
            </span>
        </div>
    </div>
    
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
    
    <button type='submit' class='btn'>Update Passwords</button>
</form>

<div style='margin-top: 20px; text-align: left;'>
    <a href='forgot_password.php' style='color: #667eea; text-decoration: none; font-weight: bold;'>🔑 Forgot Password?</a>
</div>

<div style='margin-top: 15px; text-align: center;'>
    <a href='index.php' style='color: #667eea; text-decoration: none;'>← Back to Login</a>
</div>
</div>
</body>
</html>";

mysqli_close($connection);
?>