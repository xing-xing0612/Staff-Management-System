<?php
require_once 'config.php';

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

// Validate user role for access to this page
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$user_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Unknown User';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Role Verification - Attendance System</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; text-align: center; }
        .role-info { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .admin-section { background: #ffebee; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .employee-section { background: #e8f5e8; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .feature-list { margin: 10px 0; }
        .feature-list li { margin: 5px 0; }
        .btn { display: inline-block; padding: 10px 20px; margin: 5px; background: #2196F3; color: white; text-decoration: none; border-radius: 5px; }
        .btn:hover { background: #1976D2; }
        .back-btn { background: #607D8B; }
        .back-btn:hover { background: #455A64; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #f2f2f2; }
        .success { color: green; }
        .warning { color: orange; }
        .error { color: red; }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class='container'>
        <h1>🔐 Role-Based Access Verification</h1>
        
        <div class='role-info'>
            <h2>Current User Information</h2>
            <p><strong>Name:</strong> {$user_name}</p>
            <p><strong>Role:</strong> <span class='" . ($role === 'admin' ? 'success' : 'warning') . "'>" . ucfirst($role) . "</span></p>
            <p><strong>User ID:</strong> {$_SESSION['user_id']}</p>
        </div>";

// Define role-specific features
$admin_features = [
    'User Management' => ['Description' => 'Add, edit, delete employee accounts', 'Link' => 'manage_users.php'],
    'Leave Approval' => ['Description' => 'Review and approve employee leave requests', 'Link' => 'admin_leave_approval.php'],
    'Payroll Management' => ['Description' => 'Manage employee salary and payment records', 'Link' => 'admin_payroll_management.php'],
    'Punch Management' => ['Description' => 'View, edit, and delete all employee punch records', 'Link' => 'admin_punch_management.php'],
    'Company Reports' => ['Description' => 'View comprehensive company-wide summaries', 'Link' => 'summary_report.php'],
    'System Health' => ['Description' => 'Monitor system status and performance', 'Link' => 'system_check.php'],
    'Admin Check' => ['Description' => 'Verify all administrative functions', 'Link' => 'admin_functionalities_check.php']
];

$employee_features = [
    'Apply for Leave' => ['Description' => 'Submit leave requests and track status', 'Link' => 'apply_leave.php'],
    'My Leave History' => ['Description' => 'View and manage leave applications', 'Link' => 'my_leaves.php'],
    'My Punch Card' => ['Description' => 'View and manage daily punch records', 'Link' => 'my_punch_card.php'],
    'All Punch Records' => ['Description' => 'Generate and view all punch records', 'Link' => 'punch_card.php'],
    'My Attendance' => ['Description' => 'View detailed attendance records', 'Link' => 'my_attendance.php'],
    'My Summary' => ['Description' => 'View personal summary report', 'Link' => 'my_summary.php'],
    'Company Summary' => ['Description' => 'View company-wide summary report', 'Link' => 'summary_report.php'],
    'My Payroll' => ['Description' => 'View salary and payment details', 'Link' => 'my_payroll.php'],
    'Company Payroll' => ['Description' => 'View company payroll information', 'Link' => 'kiragaji.php']
];

if ($role === 'admin') {
    echo "<div class='admin-section'>
            <h2>👑 Administrator Features</h2>
            <p>As an administrator, you have access to the following management functions:</p>
            <ul class='feature-list'>";
    
    foreach ($admin_features as $feature => $info) {
        echo "<li><strong>{$feature}:</strong> {$info['Description']} 
              <a href='{$info['Link']}' class='btn'>Access</a></li>";
    }
    
    echo "</ul>
          <h3>Additional Employee Features (also available):</h3>
          <ul class='feature-list'>";
    
    foreach ($employee_features as $feature => $info) {
        echo "<li><strong>{$feature}:</strong> {$info['Description']} 
              <a href='{$info['Link']}' class='btn'>Access</a></li>";
    }
    
    echo "</ul></div>";
    
} else {
    echo "<div class='employee-section'>
            <h2>👤 Employee Features</h2>
            <p>As an employee, you have access to the following personal functions:</p>
            <ul class='feature-list'>";
    
    foreach ($employee_features as $feature => $info) {
        echo "<li><strong>{$feature}:</strong> {$info['Description']} 
              <a href='{$info['Link']}' class='btn'>Access</a></li>";
    }
    
    echo "</ul></div>";
}

// Test database access for role-specific data
echo "<h2>📊 Database Access Test</h2>";

try {
    // Test user data access
    $stmt = $connection->prepare("SELECT COUNT(*) as count FROM users WHERE role = ?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $result = $stmt->get_result();
    $role_count = $result->fetch_assoc()['count'];
    
    // Test leave applications access
    if ($role === 'admin') {
        $result = $connection->query("SELECT COUNT(*) as count FROM leave_applications");
        $leave_count = $result->fetch_assoc()['count'];
        $access_type = "All leave applications";
    } else {
        $stmt = $connection->prepare("SELECT COUNT(*) as count FROM leave_applications WHERE user_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $leave_count = $result->fetch_assoc()['count'];
        $access_type = "Your leave applications";
    }
    
    // Test payroll access
    if ($role === 'admin') {
        $result = $connection->query("SELECT COUNT(*) as count FROM payroll");
        $payroll_count = $result->fetch_assoc()['count'];
        $payroll_access = "All payroll records";
    } else {
        $stmt = $connection->prepare("SELECT COUNT(*) as count FROM payroll WHERE user_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $payroll_count = $result->fetch_assoc()['count'];
        $payroll_access = "Your payroll records";
    }
    
    echo "<table>
            <tr><th>Resource</th><th>Access Level</th><th>Record Count</th><th>Status</th></tr>
            <tr><td>Users Table</td><td>" . ucfirst($role) . " users</td><td>{$role_count}</td><td class='success'>✓ Access Granted</td></tr>
            <tr><td>Leave Applications</td><td>{$access_type}</td><td>{$leave_count}</td><td class='success'>✓ Access Granted</td></tr>
            <tr><td>Payroll Records</td><td>{$payroll_access}</td><td>{$payroll_count}</td><td class='success'>✓ Access Granted</td></tr>
          </table>";
          
} catch (PDOException $e) {
    echo "<p class='error'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<div style='text-align: center; margin-top: 30px;'>
        <a href='index.php' class='btn back-btn'>← Back to Dashboard</a>
        <a href='logout.php' class='btn' style='background: #f44336;'>Logout</a>
      </div>
    </div>
</body>
</html>";
?>