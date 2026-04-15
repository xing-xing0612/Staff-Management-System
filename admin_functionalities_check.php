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
                   $_SESSION['user_agent'] === $_SERVER['HTTP_USER_AGENT'] &&
                   $_SESSION['role'] === 'admin';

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
$full_name = $_SESSION['full_name'];

// Check all required tables exist
$tables = ['users', 'attendance', 'leave_applications', 'payroll'];
$all_tables_exist = true;
foreach ($tables as $table) {
    $result = mysqli_query($connection, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) == 0) {
        $all_tables_exist = false;
        break;
    }
}

// Count records for stats
$user_count = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM users"));
$attendance_count = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM attendance"));
$leave_count = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM leave_applications"));
$payroll_count = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM payroll"));

// Check pending leaves
$pending_leaves = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM leave_applications WHERE status = 'pending'"));

mysqli_close($connection);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Functionalities Check</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
        }
        .welcome-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .functionality-check {
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 15px;
        }
        .check-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .check-title {
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
        }
        .status-indicator {
            padding: 5px 15px;
            border-radius: 20px;
            color: white;
            font-weight: bold;
            font-size: 0.9em;
        }
        .status-active {
            background: #28a745;
        }
        .status-inactive {
            background: #dc3545;
        }
        .check-description {
            color: #666;
            margin-bottom: 15px;
        }
        .check-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .action-btn {
            display: inline-block;
            padding: 8px 15px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9em;
        }
        .action-btn:hover {
            background: #5a6fd8;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .stat-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
        }
        .stat-number {
            font-size: 1.8em;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #666;
            font-size: 0.9em;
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
        
        <h1>Admin Functionalities Verification</h1>
        
        <div class="welcome-section">
            <h2>Welcome, <?php echo htmlspecialchars($full_name); ?> (Administrator)</h2>
            <p>All administrative functions are ready for use</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $user_count; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $attendance_count; ?></div>
                <div class="stat-label">Attendance Records</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $leave_count; ?></div>
                <div class="stat-label">Leave Applications</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $pending_leaves; ?></div>
                <div class="stat-label">Pending Leaves</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $payroll_count; ?></div>
                <div class="stat-label">Payroll Records</div>
            </div>
        </div>
        
        <div class="functionality-check">
            <div class="check-header">
                <div class="check-title">👥 User Management</div>
                <div class="status-indicator status-active">Active</div>
            </div>
            <div class="check-description">
                Add, edit, and delete employee accounts. Manage user roles and permissions.
            </div>
            <div class="check-actions">
                <a href="manage_users.php" class="action-btn">Manage Users</a>
            </div>
        </div>
        
        <div class="functionality-check">
            <div class="check-header">
                <div class="check-title">✅ Leave Approval System</div>
                <div class="status-indicator status-active">Active</div>
            </div>
            <div class="check-description">
                Review, approve, or reject employee leave applications. Track all leave statuses.
            </div>
            <div class="check-actions">
                <a href="admin_leave_approval.php" class="action-btn">Approve Leaves</a>
                <?php if ($pending_leaves > 0): ?>
                <span style="color: #ffc107; font-weight: bold;"><?php echo $pending_leaves; ?> pending applications</span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="functionality-check">
            <div class="check-header">
                <div class="check-title">💳 Payroll Management</div>
                <div class="status-indicator status-active">Active</div>
            </div>
            <div class="check-description">
                Create and manage employee salary records. Set basic salary, allowances, and deductions.
            </div>
            <div class="check-actions">
                <a href="admin_payroll_management.php" class="action-btn">Manage Payroll</a>
            </div>
        </div>
        
        <div class="functionality-check">
            <div class="check-header">
                <div class="check-title">📊 Reporting & Summary</div>
                <div class="status-indicator status-active">Active</div>
            </div>
            <div class="check-description">
                Generate company-wide attendance and leave reports. View comprehensive summaries.
            </div>
            <div class="check-actions">
                <a href="summary_report.php" class="action-btn">View Reports</a>
            </div>
        </div>
        
        <div class="functionality-check">
            <div class="check-header">
                <div class="check-title">🔍 System Health Check</div>
                <div class="status-indicator <?php echo $all_tables_exist ? 'status-active' : 'status-inactive'; ?>">
                    <?php echo $all_tables_exist ? 'Operational' : 'Issue'; ?>
                </div>
            </div>
            <div class="check-description">
                Verify system integrity and database connectivity. Check all components are functioning.
            </div>
            <div class="check-actions">
                <a href="system_check.php" class="action-btn">Run System Check</a>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
            <h3 style="color: #333;">All Administrative Functions Operational</h3>
            <p>You have full access to manage the attendance system, employees, and payroll.</p>
        </div>
    </div>
</body>
</html>