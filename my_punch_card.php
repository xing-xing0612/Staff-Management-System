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

// Get today's attendance
$today = date('Y-m-d');
$today_query = "SELECT date, clock_in_time, clock_out_time, status FROM attendance WHERE user_id = $user_id AND date = '$today'";
$today_result = mysqli_query($connection, $today_query);
$today_record = mysqli_fetch_assoc($today_result);

// Get recent attendance records
$recent_query = "SELECT date, clock_in_time, clock_out_time, status FROM attendance WHERE user_id = $user_id ORDER BY date DESC LIMIT 10";
$recent_result = mysqli_query($connection, $recent_query);
$recent_records = [];
while ($row = mysqli_fetch_assoc($recent_result)) {
    $recent_records[] = $row;
}

// Get current month attendance stats
$month = date('Y-m');
$month_query = "
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day_days
    FROM attendance 
    WHERE user_id = $user_id 
    AND DATE_FORMAT(date, '%Y-%m') = '$month'";

$month_result = mysqli_query($connection, $month_query);
$month_stats = mysqli_fetch_assoc($month_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Punch Card - <?php echo htmlspecialchars($user['full_name']); ?></title>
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
        .punch-section {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .punch-clock {
            font-size: 2em;
            margin-bottom: 15px;
            color: #333;
        }
        .punch-status {
            font-size: 1.5em;
            margin-bottom: 15px;
            color: #333;
        }
        .punch-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 15px;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        .btn-punch-in {
            background: #28a745;
            color: white;
        }
        .btn-punch-out {
            background: #dc3545;
            color: white;
        }
        .btn:hover {
            opacity: 0.9;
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
                    <h2>My Punch Card - <?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p><strong>Position:</strong> <?php echo htmlspecialchars($user['position'] ?: 'N/A'); ?> | 
                       <strong>Department:</strong> <?php echo htmlspecialchars($user['department'] ?: 'N/A'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="punch-section">
            <h2>Today's Punch Status</h2>
            <div class="punch-clock" id="current-time"><?php echo date('H:i:s'); ?></div>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
            
            <?php if ($today_record): ?>
                <div class="punch-status">
                    Clock In: <?php echo $today_record['clock_in_time'] ?: 'Not yet'; ?> | 
                    Clock Out: <?php echo $today_record['clock_out_time'] ?: 'Not yet'; ?>
                </div>
            <?php else: ?>
                <div class="punch-status">No punch record for today</div>
            <?php endif; ?>
            
            <div class="punch-buttons">
                <form method="POST" action="punch_card.php" style="display: inline;" enctype="multipart/form-data">
                    <input type="hidden" name="punch_action" value="in">
                    <div style="margin-bottom: 10px;">
                        <input type="file" name="punch_photo" accept="image/*" required style="margin-bottom: 10px;">
                    </div>
                    <button type="submit" class="btn btn-punch-in">Punch IN</button>
                </form>
                
                <form method="POST" action="punch_card.php" style="display: inline;" enctype="multipart/form-data">
                    <input type="hidden" name="punch_action" value="out">
                    <div style="margin-bottom: 10px;">
                        <input type="file" name="punch_photo" accept="image/*" required style="margin-bottom: 10px;">
                    </div>
                    <button type="submit" class="btn btn-punch-out">Punch OUT</button>
                </form>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $month_stats['total_days']; ?></div>
                <div class="stat-label">Total Days</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $month_stats['present_days']; ?></div>
                <div class="stat-label">Present</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $month_stats['absent_days']; ?></div>
                <div class="stat-label">Absent</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $month_stats['late_days']; ?></div>
                <div class="stat-label">Late</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $month_stats['half_day_days']; ?></div>
                <div class="stat-label">Half Day</div>
            </div>
        </div>
        
        <div class="section">
            <h2>Recent Punch Records</h2>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recent_records) > 0): ?>
                        <?php foreach ($recent_records as $record): ?>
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
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No punch records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="punch_card.php" class="btn" style="background: #667eea; display: inline-block;">View All Punch Cards</a>
        </div>
    </div>
    
    <script>
        // Update current time every second
        function updateTime() {
            const now = new Date();
            const timeString = now.getHours().toString().padStart(2, '0') + ':' +
                              now.getMinutes().toString().padStart(2, '0') + ':' +
                              now.getSeconds().toString().padStart(2, '0');
            document.getElementById('current-time').textContent = timeString;
        }
        
        setInterval(updateTime, 1000);
        updateTime(); // Initial call
    </script>
</body>
</html>