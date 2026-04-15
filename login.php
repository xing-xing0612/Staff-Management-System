<?php
// Configure session to expire when browser closes
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

// Only set session cookie params if session is not already active
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Regenerate session ID to prevent session fixation
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} else if (time() - $_SESSION['created'] > 1800) {
    // Recreate session if it's been more than 30 minutes
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

require_once 'config.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (!empty($username) && !empty($password)) {
        $stmt = $connection->prepare("SELECT id, username, password, full_name, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Destroy any existing session and start fresh
                session_destroy();
                session_start();
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();
                $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT']; // Store user agent for browser closure detection
                $_SESSION['last_activity'] = time(); // Set initial last activity time
                                    
                // Set session to expire when browser closes
                if (!headers_sent()) {
                    session_set_cookie_params([
                        'lifetime' => 0,  // Expire when browser closes
                        'path' => '/',
                        'domain' => '',
                        'secure' => false,  // Set to true if using HTTPS
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ]);
                }
                
                header("Location: index.php");
                exit;
            } else {
                $error_message = "Invalid credentials";
            }
        } else {
            $error_message = "Invalid credentials";
        }
        
        $stmt->close();
    } else {
        $error_message = "Please fill in all fields";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Attendance System</title>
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
        .login-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 400px;
            max-width: 90%;
        }
        .login-container h2 {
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
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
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
        .btn {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover {
            background: #5a6fd8;
        }
        .error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }
        .info {
            text-align: center;
            margin-top: 15px;
            color: #666;
            font-size: 14px;
        }
        
        /* Dark Mode Toggle Button */
        .dark-mode-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.3);
            border: 2px solid white;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            z-index: 1000;
        }
        
        .dark-mode-toggle:hover {
            background: rgba(255, 255, 255, 0.5);
            transform: scale(1.1);
        }
        
        .dark-mode-toggle svg {
            width: 24px;
            height: 24px;
            fill: white;
        }
        
        /* Dark Mode Styles */
        body.dark-mode {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }
        
        body.dark-mode .login-container {
            background: #2d2d44;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        }
        
        body.dark-mode .login-container h2 {
            color: #e0e0e0;
        }
        
        body.dark-mode .form-group label {
            color: #b0b0b0;
        }
        
        body.dark-mode .form-group input {
            background: #3d3d5c;
            border-color: #4d4d7c;
            color: #e0e0e0;
        }
        
        body.dark-mode .info {
            color: #b0b0b0;
        }
        
        body.dark-mode .info a {
            color: #a0a0ff;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <!-- Dark Mode Toggle Button -->
    <button class="dark-mode-toggle" onclick="toggleDarkMode()" title="Toggle Dark Mode">
        <svg id="moon-icon" viewBox="0 0 24 24">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
        <svg id="sun-icon" viewBox="0 0 24 24" style="display: none;">
            <circle cx="12" cy="12" r="5"/>
            <line x1="12" y1="1" x2="12" y2="3"/>
            <line x1="12" y1="21" x2="12" y2="23"/>
            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
            <line x1="1" y1="12" x2="3" y2="12"/>
            <line x1="21" y1="12" x2="23" y2="12"/>
            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
        </svg>
    </button>
    
    <div class="login-container">
        <h2>Employee<br>Management System (EMS)</h2>
            
        
        <?php if (!empty($error_message)): ?>
            <div class="error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required>
                    <span class="password-toggle" onclick="togglePassword()">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                            <line x1="3" y1="3" x2="21" y2="21"></line>
                        </svg>
                    </span>
                </div>
            </div>
            
            <div style="margin-top: 10px; text-align: left;">
                <a href="forgot_password.php" style="color: #667eea; text-decoration: none; font-weight: bold;">🔑 Forgot Password?</a>
            </div>
            
            <button type="submit" class="btn">Login</button>
        </form>
        
        <div class="info">
            <p><strong>Default Accounts:</strong></p>
            <p>Admin: admin / admin123</p>
            <p>Employee: employee / emp123</p>
            <p style="margin-top: 15px;"><a href="register.php" style="color: #667eea; text-decoration: none; font-weight: bold;">👥 Staff Registration</a></p>
        </div>
        
        <script>
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggle = document.querySelector('.password-toggle');
            const svg = toggle.querySelector('svg');
            const line = svg.querySelector('line');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                // Remove the slash line to show eye
                if (line) line.remove();
            } else {
                passwordField.type = 'password';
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
        
        // Dark Mode Toggle Functionality with localStorage persistence
        function toggleDarkMode() {
            const body = document.body;
            const moonIcon = document.getElementById('moon-icon');
            const sunIcon = document.getElementById('sun-icon');
            
            body.classList.toggle('dark-mode');
            
            if (body.classList.contains('dark-mode')) {
                moonIcon.style.display = 'none';
                sunIcon.style.display = 'block';
                localStorage.setItem('darkMode', 'enabled');
            } else {
                moonIcon.style.display = 'block';
                sunIcon.style.display = 'none';
                localStorage.setItem('darkMode', 'disabled');
            }
        }
        
        // Check for saved dark mode preference on page load
        window.addEventListener('DOMContentLoaded', () => {
            const darkModeEnabled = localStorage.getItem('darkMode');
            
            if (darkModeEnabled === 'enabled') {
                document.body.classList.add('dark-mode');
                document.getElementById('moon-icon').style.display = 'none';
                document.getElementById('sun-icon').style.display = 'block';
            }
        });
        </script>
    </div>
</body>
</html>