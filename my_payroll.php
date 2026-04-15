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

$user_id = $_SESSION['user_id'];

// Get user info
$user_query = "SELECT full_name, position, department FROM users WHERE id = $user_id";
$user_result = mysqli_query($connection, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Get payroll records
$payroll_query = "SELECT id, month_year, basic_salary, allowances, commission, deductions, net_salary, worked_days, total_leave_days, status, processed_at FROM payroll WHERE user_id = $user_id ORDER BY month_year DESC";
$payroll_result = mysqli_query($connection, $payroll_query);
$payroll_records = [];
while ($row = mysqli_fetch_assoc($payroll_result)) {
    $payroll_records[] = $row;
}

// Calculate total earnings
$total_basic = array_sum(array_column($payroll_records, 'basic_salary'));
$total_allowances = array_sum(array_column($payroll_records, 'allowances'));
$total_commission = array_sum(array_column($payroll_records, 'commission'));
$total_deductions = array_sum(array_column($payroll_records, 'deductions'));
$total_net = array_sum(array_column($payroll_records, 'net_salary'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payroll - <?php echo htmlspecialchars($user['full_name']); ?></title>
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
        .profile-header {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .profile-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .user-basic-info h2 {
            margin: 0;
            color: #333;
        }
        .user-basic-info p {
            margin: 5px 0;
            color: #666;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .stat-value {
            font-size: 1.8em;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #666;
            font-size: 0.9em;
        }
        .section {
            margin-bottom: 30px;
        }
        .section h2 {
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
        }
        .status-draft {
            background: #fff3cd;
            color: #856404;
        }
        .status-processed {
            background: #d1ecf1;
            color: #0c5460;
        }
        .status-paid {
            background: #d4edda;
            color: #155724;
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
        .payroll-detail {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .detail-item {
            text-align: center;
            padding: 10px;
        }
        .detail-value {
            font-size: 1.2em;
            font-weight: bold;
            color: #667eea;
        }
        .detail-label {
            font-size: 0.9em;
            color: #666;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Back to Dashboard</a>
        
        <div class="profile-header">
            <div class="profile-info">
                <div class="user-basic-info">
                    <h2>Payroll Records for <?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p><strong>Position:</strong> <?php echo htmlspecialchars($user['position'] ?: 'N/A'); ?> | 
                       <strong>Department:</strong> <?php echo htmlspecialchars($user['department'] ?: 'N/A'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value">RM <?php echo number_format($total_basic, 2); ?></div>
                <div class="stat-label">Total Basic Salary</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">RM <?php echo number_format($total_allowances, 2); ?></div>
                <div class="stat-label">Total Allowances</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">RM <?php echo number_format($total_commission, 2); ?></div>
                <div class="stat-label">Total Commission</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">RM <?php echo number_format($total_deductions, 2); ?></div>
                <div class="stat-label">Total Deductions</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">RM <?php echo number_format($total_net, 2); ?></div>
                <div class="stat-label">Total Net Salary</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo count($payroll_records); ?></div>
                <div class="stat-label">Payroll Records</div>
            </div>
        </div>
        
        <div class="section">
            <h2>Payroll History</h2>
            <?php if (count($payroll_records) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Basic Salary</th>
                            <th>Allowances</th>
                            <th>Commission</th>
                            <th>Deductions</th>
                            <th>Net Salary</th>
                            <th>Worked Days</th>
                            <th>Leave Days</th>
                            <th>Status</th>
                            <th>Processed At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payroll_records as $payroll): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payroll['month_year']); ?></td>
                                <td>RM <?php echo number_format($payroll['basic_salary'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['allowances'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['commission'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['deductions'], 2); ?></td>
                                <td><strong>RM <?php echo number_format($payroll['net_salary'], 2); ?></strong></td>
                                <td><?php echo $payroll['worked_days']; ?></td>
                                <td><?php echo $payroll['total_leave_days']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $payroll['status']; ?>">
                                        <?php echo ucfirst($payroll['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($payroll['processed_at']): ?>
                                        <?php echo date('M j, Y', strtotime($payroll['processed_at'])); ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No payroll records found.</p>
            <?php endif; ?>
        </div>
        
        <?php if (count($payroll_records) > 0): ?>
        <div class="payroll-detail">
            <h3>Latest Payroll Detail: <?php echo $payroll_records[0]['month_year']; ?></h3>
            <div class="detail-grid">
                <div class="detail-item">
                    <div class="detail-value">RM <?php echo number_format($payroll_records[0]['basic_salary'], 2); ?></div>
                    <div class="detail-label">Basic Salary</div>
                </div>
                <div class="detail-item">
                    <div class="detail-value">RM <?php echo number_format($payroll_records[0]['allowances'], 2); ?></div>
                    <div class="detail-label">Allowances</div>
                </div>
                <div class="detail-item">
                    <div class="detail-value">RM <?php echo number_format($payroll_records[0]['commission'], 2); ?></div>
                    <div class="detail-label">Commission</div>
                </div>
                <div class="detail-item">
                    <div class="detail-value">RM <?php echo number_format($payroll_records[0]['deductions'], 2); ?></div>
                    <div class="detail-label">Deductions</div>
                </div>
                <div class="detail-item">
                    <div class="detail-value"><strong>RM <?php echo number_format($payroll_records[0]['net_salary'], 2); ?></strong></div>
                    <div class="detail-label">Net Salary</div>
                </div>
                <div class="detail-item">
                    <div class="detail-value"><?php echo $payroll_records[0]['worked_days']; ?></div>
                    <div class="detail-label">Worked Days</div>
                </div>
                <div class="detail-item">
                    <div class="detail-value"><?php echo $payroll_records[0]['total_leave_days']; ?></div>
                    <div class="detail-label">Leave Days</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>