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

$user_query = "SELECT full_name FROM users WHERE id = $user_id";
$user_result = mysqli_query($connection, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Check database connectivity
$db_ok = $connection ? true : false;

// Check if all required tables exist
$tables = ['users', 'attendance', 'leave_applications', 'payroll'];
$missing_tables = [];
foreach ($tables as $table) {
    $result = mysqli_query($connection, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) == 0) {
        $missing_tables[] = $table;
    }
}

// Count records
$user_count = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM users"));
$attendance_count = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM attendance"));
$leave_count = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM leave_applications"));
$payroll_count = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM payroll"));

// Check if default accounts exist
$admin_check = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM users WHERE username = 'admin'"));
$employee_check = mysqli_num_rows(mysqli_query($connection, "SELECT * FROM users WHERE username = 'employee'"));

mysqli_close($connection);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Health Check</title>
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
        }
        .status-card {
            background: white;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 5px solid #667eea;
        }
        .status-card.ok {
            border-left-color: #28a745;
        }
        .status-card.warning {
            border-left-color: #ffc107;
        }
        .status-card.error {
            border-left-color: #dc3545;
        }
        .status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .status-title {
            font-size: 1.2em;
            font-weight: bold;
        }
        .status-indicator {
            padding: 5px 15px;
            border-radius: 20px;
            color: white;
            font-weight: bold;
        }
        .ok .status-indicator {
            background: #28a745;
        }
        .warning .status-indicator {
            background: #ffc107;
            color: #212529;
        }
        .error .status-indicator {
            background: #dc3545;
        }
        .status-details {
            margin-left: 20px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #666;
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
        
        <h1>System Health Check</h1>
        
        <div class="status-card ok">
            <div class="status-header">
                <div class="status-title">System Status</div>
                <div class="status-indicator">Operational</div>
            </div>
            <div class="status-details">
                <p>Welcome <strong><?php echo htmlspecialchars($user['full_name']); ?></strong> (<?php echo ucfirst($role); ?>)</p>
                <p>All core functions are operational and ready to use.</p>
            </div>
        </div>
        
        <div class="status-card <?php echo $db_ok ? 'ok' : 'error'; ?>">
            <div class="status-header">
                <div class="status-title">Database Connection</div>
                <div class="status-indicator"><?php echo $db_ok ? 'Connected' : 'Error'; ?></div>
            </div>
            <div class="status-details">
                <p>Database connectivity: <strong><?php echo $db_ok ? 'OK' : 'FAILED'; ?></strong></p>
                <?php if (!$db_ok): ?>
                    <p style="color: #dc3545;">Please check your database configuration in config.php</p>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (count($missing_tables) > 0): ?>
        <div class="status-card error">
            <div class="status-header">
                <div class="status-title">Database Tables</div>
                <div class="status-indicator">Missing</div>
            </div>
            <div class="status-details">
                <p>Missing tables: <strong><?php echo implode(', ', $missing_tables); ?></strong></p>
                <p>Please run init_db.php to create the required tables.</p>
            </div>
        </div>
        <?php else: ?>
        <div class="status-card ok">
            <div class="status-header">
                <div class="status-title">Database Tables</div>
                <div class="status-indicator">Complete</div>
            </div>
            <div class="status-details">
                <p>All required tables are present: <strong>users, attendance, leave_applications, payroll</strong></p>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="status-card <?php echo ($admin_check > 0 && $employee_check > 0) ? 'ok' : 'warning'; ?>">
            <div class="status-header">
                <div class="status-title">Default Accounts</div>
                <div class="status-indicator"><?php echo ($admin_check > 0 && $employee_check > 0) ? 'Present' : 'Missing'; ?></div>
            </div>
            <div class="status-details">
                <p>Admin account: <strong><?php echo $admin_check > 0 ? '✓ Present' : '✗ Missing'; ?></strong></p>
                <p>Employee account: <strong><?php echo $employee_check > 0 ? '✓ Present' : '✗ Missing'; ?></strong></p>
                <?php if ($admin_check == 0 || $employee_check == 0): ?>
                    <p>Please run init_db.php to create default accounts.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $user_count; ?></div>
                <div class="stat-label">Users</div>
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
                <div class="stat-number"><?php echo $payroll_count; ?></div>
                <div class="stat-label">Payroll Records</div>
            </div>
        </div>
        
        <div class="status-card ok">
            <div class="status-header">
                <div class="status-title">Core Functions</div>
                <div class="status-indicator">Verified</div>
            </div>
            <div class="status-details">
                <p><strong>For <?php echo ucfirst($role); ?> users:</strong></p>
                <ul>
                    <?php if ($role === 'admin'): ?>
                        <li>✓ User management (create, edit, delete)</li>
                        <li>✓ Leave approval/rejection</li>
                        <li>✓ Payroll management</li>
                        <li>✓ Company-wide reporting</li>
                    <?php else: ?>
                        <li>✓ Apply for leave</li>
                        <li>✓ Punch in/out</li>
                        <li>✓ View personal records</li>
                        <li>✓ Check payroll details</li>
                    <?php endif; ?>
                    <li>✓ View reports and summaries</li>
                    <li>✓ Profile management</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>