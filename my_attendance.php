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

// Get attendance records
$month_filter = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$year_filter = substr($month_filter, 0, 4);
$month_filter_num = substr($month_filter, 5, 2);

$attendance_query = "
    SELECT date, clock_in_time, clock_out_time, status 
    FROM attendance 
    WHERE user_id = $user_id 
    AND YEAR(date) = $year_filter 
    AND MONTH(date) = $month_filter_num
    ORDER BY date DESC";

$attendance_result = mysqli_query($connection, $attendance_query);
$attendance_records = [];
while ($row = mysqli_fetch_assoc($attendance_result)) {
    $attendance_records[] = $row;
}

// Calculate monthly statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day_days
    FROM attendance 
    WHERE user_id = $user_id 
    AND YEAR(date) = $year_filter 
    AND MONTH(date) = $month_filter_num";

$stats_result = mysqli_query($connection, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Calculate average working hours (if clock in/out times exist)
$hours_query = "
    SELECT 
        AVG(
            CASE 
                WHEN clock_in_time IS NOT NULL AND clock_out_time IS NOT NULL THEN
                    TIME_TO_SEC(TIMEDIFF(clock_out_time, clock_in_time))/3600
                ELSE NULL 
            END
        ) as avg_hours
    FROM attendance 
    WHERE user_id = $user_id 
    AND YEAR(date) = $year_filter 
    AND MONTH(date) = $month_filter_num
    AND clock_in_time IS NOT NULL 
    AND clock_out_time IS NOT NULL";

$hours_result = mysqli_query($connection, $hours_query);
$avg_hours = mysqli_fetch_assoc($hours_result)['avg_hours'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - <?php echo htmlspecialchars($user['full_name']); ?></title>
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
        .filter-form {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .btn {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn:hover {
            background: #5a6fd8;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
        .status-present {
            background: #d4edda;
            color: #155724;
        }
        .status-absent {
            background: #f8d7da;
            color: #721c24;
        }
        .status-late {
            background: #fff3cd;
            color: #856404;
        }
        .status-half_day {
            background: #cce5ff;
            color: #004085;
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
        .today-record {
            background-color: #e3f2fd !important;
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
                    <h2>Attendance Record for <?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p><strong>Position:</strong> <?php echo htmlspecialchars($user['position'] ?: 'N/A'); ?> | 
                       <strong>Department:</strong> <?php echo htmlspecialchars($user['department'] ?: 'N/A'); ?></p>
                </div>
                <div class="current-date">
                    <p><strong>Current Month:</strong> <?php echo date('F Y', strtotime($month_filter)); ?></p>
                </div>
            </div>
        </div>
        
        <div class="filter-form">
            <form method="GET">
                <div class="form-row">
                    <div class="form-group">
                        <label for="month">Select Month:</label>
                        <input type="month" id="month" name="month" value="<?php echo $month_filter; ?>">
                    </div>
                    
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn">Filter Records</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_days']; ?></div>
                <div class="stat-label">Total Days</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['present_days']; ?></div>
                <div class="stat-label">Present</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['absent_days']; ?></div>
                <div class="stat-label">Absent</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['late_days']; ?></div>
                <div class="stat-label">Late</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['half_day_days']; ?></div>
                <div class="stat-label">Half Day</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php 
                    echo $avg_hours ? number_format($avg_hours, 2) . ' hrs' : 'N/A'; 
                ?></div>
                <div class="stat-label">Avg Working Hours</div>
            </div>
        </div>
        
        <div class="section">
            <h2>Monthly Attendance Detail</h2>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>Status</th>
                        <th>Working Hours</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($attendance_records) > 0): ?>
                        <?php foreach ($attendance_records as $record): ?>
                            <tr class="<?php echo ($record['date'] == date('Y-m-d')) ? 'today-record' : ''; ?>">
                                <td><?php echo htmlspecialchars($record['date']); ?></td>
                                <td><?php echo date('l', strtotime($record['date'])); ?></td>
                                <td><?php echo $record['clock_in_time'] ?: '-'; ?></td>
                                <td><?php echo $record['clock_out_time'] ?: '-'; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $record['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $record['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    if ($record['clock_in_time'] && $record['clock_out_time']) {
                                        $in_time = new DateTime($record['clock_in_time']);
                                        $out_time = new DateTime($record['clock_out_time']);
                                        $interval = $in_time->diff($out_time);
                                        echo $interval->format('%h hrs %i mins');
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No attendance records found for <?php echo date('F Y', strtotime($month_filter)); ?>.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="punch_card.php" class="btn" style="background: #28a745;">Go to Punch Card</a>
        </div>
    </div>
</body>
</html>