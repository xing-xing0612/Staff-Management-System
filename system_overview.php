<?php
// Configure session settings to expire when browser closes
if (session_status() == PHP_SESSION_NONE) {
    // Set session cookie to expire when browser closes
    session_set_cookie_params([
        'lifetime' => 0,  // Expire when browser closes
        'path' => '/',
        'domain' => '',
        'secure' => false,  // Set to true if using HTTPS
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
    
    // Regenerate session ID to prevent session fixation
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) { // 30 minutes
        // Recreate session to prevent session fixation
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

// Prevent caching of this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Enhanced session validation for browser closure detection
$is_valid_session = isset($_SESSION['user_id']) && 
                   isset($_SESSION['login_time']) &&
                   isset($_SERVER['HTTP_USER_AGENT']) && 
                   isset($_SESSION['user_agent']) && 
                   $_SESSION['user_agent'] === $_SERVER['HTTP_USER_AGENT'];

// Check if session is from a different browser session or too old
if (!$is_valid_session || 
    (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 3600))) {  // 1 hour of inactivity
    
    // Destroy session if it exists
    if (isset($_SESSION)) {
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
    
    header("Location: login.php");
    exit;
}

// Update last activity time
$_SESSION['last_activity'] = time();

require_once 'config.php';

// Get user info
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$user_query = "SELECT full_name, position, department FROM users WHERE id = $user_id";
$user_result = mysqli_query($connection, $user_query);
$user = mysqli_fetch_assoc($user_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Overview - Attendance Management System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
        }
        .welcome-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
            text-align: center;
        }
        .welcome-section h2 {
            color: #333;
            margin-top: 0;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .feature-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .feature-card h3 {
            color: #333;
            margin-top: 0;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        .role-section {
            background: #e9ecef;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        .role-section h3 {
            color: #333;
            margin-top: 0;
        }
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .link-card {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
        }
        .link-card a {
            display: block;
            padding: 10px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .link-card a:hover {
            background: #5a6fd8;
        }
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            background: #6c757d;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
        }
        .back-btn:hover {
            background: #5a6268;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Back to Dashboard</a>
        
        <div class="welcome-section">
            <h2>Welcome to the Attendance Management System</h2>
            <p>Hello <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>, you are logged in as <strong><?php echo ucfirst($role); ?></strong>.</p>
            <p>This system helps manage employee attendance, leave applications, and payroll information.</p>
        </div>
        
        <div class="features-grid">
            <div class="feature-card">
                <h3>Apply for Leave</h3>
                <p>Submit various types of leave requests including annual leave, sick leave, casual leave, and more. Track the status of your applications.</p>
            </div>
            
            <div class="feature-card">
                <h3>Attendance Tracking</h3>
                <p>Record your daily attendance with clock in and clock out times. View your attendance history and statistics.</p>
            </div>
            
            <div class="feature-card">
                <h3>Summary Reports</h3>
                <p>Generate detailed reports on attendance, leave usage, and payroll information. Filter by date ranges and employee groups.</p>
            </div>
            
            <div class="feature-card">
                <h3>Payroll Management (Kiragaji)</h3>
                <p>Manage employee salaries, allowances, and deductions. Process monthly payroll and generate payslips.</p>
            </div>
        </div>
        
        <div class="role-section">
            <h3>Your Role: <?php echo ucfirst($role); ?></h3>
            <?php if ($role === 'admin'): ?>
                <p>As an administrator, you have full access to the system:</p>
                <ul>
                    <li>Manage all users (add, edit, delete)</li>
                    <li>View all employee attendance records</li>
                    <li>Process leave applications for all employees</li>
                    <li>Manage payroll for all employees</li>
                    <li>Generate company-wide reports</li>
                </ul>
            <?php else: ?>
                <p>As an employee, you can manage your personal information:</p>
                <ul>
                    <li>Apply for leave and track your applications</li>
                    <li>View your attendance records</li>
                    <li>Check your payroll information</li>
                    <li>Update your personal profile</li>
                </ul>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h2 style="color: #333; border-bottom: 2px solid #667eea; padding-bottom: 5px;">Quick Links</h2>
            <div class="quick-links">
                <div class="link-card">
                    <a href="staff_profile.php">My Profile</a>
                </div>
                
                <div class="link-card">
                    <a href="apply_leave.php">Apply Leave</a>
                </div>
                
                <div class="link-card">
                    <a href="my_punch_card.php">Punch Card</a>
                </div>
                
                <div class="link-card">
                    <a href="my_summary.php">My Summary</a>
                </div>
                
                <div class="link-card">
                    <a href="my_payroll.php">My Payroll</a>
                </div>
                
                <div class="link-card">
                    <a href="my_leaves.php">My Leaves</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>