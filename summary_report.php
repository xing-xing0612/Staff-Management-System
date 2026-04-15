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

// Validate user role for access to this page
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

require_once 'config.php';

// Get current user info
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get date range from GET parameters or set defaults
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Fetch user's attendance summary
$attendance_summary = [];
$leave_summary = [];

if ($role === 'admin') {
    // Admin can view all users
    $users_query = "SELECT id, full_name, username FROM users ORDER BY full_name";
    $users_result = mysqli_query($connection, $users_query);
    $users = [];
    while ($row = mysqli_fetch_assoc($users_result)) {
        $users[] = $row;
    }
    
    foreach ($users as $user) {
        // Calculate attendance stats for each user
        $stats_query = "
            SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day_days
            FROM attendance 
            WHERE user_id = {$user['id']} 
            AND date BETWEEN '$start_date' AND '$end_date'";
        
        $stats_result = mysqli_query($connection, $stats_query);
        $stats = mysqli_fetch_assoc($stats_result);
        
        $attendance_summary[$user['id']] = [
            'name' => $user['full_name'],
            'username' => $user['username'],
            'total_days' => $stats['total_days'],
            'present_days' => $stats['present_days'],
            'absent_days' => $stats['absent_days'],
            'late_days' => $stats['late_days'],
            'half_day_days' => $stats['half_day_days']
        ];
        
        // Get leave stats for each user
        $leave_query = "
            SELECT 
                COUNT(*) as total_leaves,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_leaves,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_leaves,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_leaves
            FROM leave_applications 
            WHERE user_id = {$user['id']} 
            AND start_date BETWEEN '$start_date' AND '$end_date'";
        
        $leave_result = mysqli_query($connection, $leave_query);
        $leave_stats = mysqli_fetch_assoc($leave_result);
        
        $leave_summary[$user['id']] = [
            'name' => $user['full_name'],
            'total_leaves' => $leave_stats['total_leaves'],
            'approved_leaves' => $leave_stats['approved_leaves'],
            'pending_leaves' => $leave_stats['pending_leaves'],
            'rejected_leaves' => $leave_stats['rejected_leaves']
        ];
    }
} else {
    // Regular user can only view their own data
    $user_query = "SELECT full_name, username FROM users WHERE id = $user_id";
    $user_result = mysqli_query($connection, $user_query);
    $user_data = mysqli_fetch_assoc($user_result);
    
    // Calculate attendance stats for current user
    $stats_query = "
        SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
            SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day_days
        FROM attendance 
        WHERE user_id = $user_id 
        AND date BETWEEN '$start_date' AND '$end_date'";
    
    $stats_result = mysqli_query($connection, $stats_query);
    $stats = mysqli_fetch_assoc($stats_result);
    
    $attendance_summary[$user_id] = [
        'name' => $user_data['full_name'],
        'username' => $user_data['username'],
        'total_days' => $stats['total_days'],
        'present_days' => $stats['present_days'],
        'absent_days' => $stats['absent_days'],
        'late_days' => $stats['late_days'],
        'half_day_days' => $stats['half_day_days']
    ];
    
    // Get leave stats for current user
    $leave_query = "
        SELECT 
            COUNT(*) as total_leaves,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_leaves,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_leaves,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_leaves
        FROM leave_applications 
        WHERE user_id = $user_id 
        AND start_date BETWEEN '$start_date' AND '$end_date'";
    
    $leave_result = mysqli_query($connection, $leave_query);
    $leave_stats = mysqli_fetch_assoc($leave_result);
    
    $leave_summary[$user_id] = [
        'name' => $user_data['full_name'],
        'total_leaves' => $leave_stats['total_leaves'],
        'approved_leaves' => $leave_stats['approved_leaves'],
        'pending_leaves' => $leave_stats['pending_leaves'],
        'rejected_leaves' => $leave_stats['rejected_leaves']
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Summary & Report</title>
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
        .section {
            margin-bottom: 30px;
        }
        .section h2 {
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 5px;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .card h3 {
            margin: 0 0 10px 0;
            color: #555;
            font-size: 14px;
        }
        .card .count {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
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
        
        <h1>Summary & Report</h1>
        
        <div class="filter-form">
            <form method="GET">
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date:</label>
                        <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date:</label>
                        <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                    
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn">Filter</button>
                    </div>
                </div>
            </form>
        </div>
        
        <?php if ($role === 'admin'): ?>
        <div class="section">
            <h2>All Users Attendance Summary</h2>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Total Days</th>
                        <th>Present</th>
                        <th>Absent</th>
                        <th>Late</th>
                        <th>Half Day</th>
                        <th>Attendance Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendance_summary as $user_id => $data): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($data['name']); ?></td>
                            <td><?php echo $data['total_days']; ?></td>
                            <td><?php echo $data['present_days']; ?></td>
                            <td><?php echo $data['absent_days']; ?></td>
                            <td><?php echo $data['late_days']; ?></td>
                            <td><?php echo $data['half_day_days']; ?></td>
                            <td>
                                <?php 
                                    $rate = $data['total_days'] > 0 ? round(($data['present_days'] / $data['total_days']) * 100, 2) : 0;
                                    echo $rate . '%'; 
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <h2>All Users Leave Summary</h2>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Total Leaves</th>
                        <th>Approved</th>
                        <th>Pending</th>
                        <th>Rejected</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leave_summary as $user_id => $data): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($data['name']); ?></td>
                            <td><?php echo $data['total_leaves']; ?></td>
                            <td><?php echo $data['approved_leaves']; ?></td>
                            <td><?php echo $data['pending_leaves']; ?></td>
                            <td><?php echo $data['rejected_leaves']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="section">
            <h2>Your Attendance Summary</h2>
            <div class="summary-cards">
                <div class="card">
                    <h3>Total Days</h3>
                    <div class="count"><?php echo $attendance_summary[$user_id]['total_days']; ?></div>
                </div>
                <div class="card">
                    <h3>Present Days</h3>
                    <div class="count"><?php echo $attendance_summary[$user_id]['present_days']; ?></div>
                </div>
                <div class="card">
                    <h3>Absent Days</h3>
                    <div class="count"><?php echo $attendance_summary[$user_id]['absent_days']; ?></div>
                </div>
                <div class="card">
                    <h3>Late Days</h3>
                    <div class="count"><?php echo $attendance_summary[$user_id]['late_days']; ?></div>
                </div>
                <div class="card">
                    <h3>Half Day</h3>
                    <div class="count"><?php echo $attendance_summary[$user_id]['half_day_days']; ?></div>
                </div>
            </div>
            
            <h3>Detailed Attendance</h3>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $attendance_query = "
                        SELECT date, clock_in_time, clock_out_time, status 
                        FROM attendance 
                        WHERE user_id = $user_id 
                        AND date BETWEEN '$start_date' AND '$end_date'
                        ORDER BY date DESC";
                    $attendance_result = mysqli_query($connection, $attendance_query);
                    
                    if (mysqli_num_rows($attendance_result) > 0) {
                        while ($row = mysqli_fetch_assoc($attendance_result)) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                            echo "<td>" . ($row['clock_in_time'] ?: '-') . "</td>";
                            echo "<td>" . ($row['clock_out_time'] ?: '-') . "</td>";
                            echo "<td>" . htmlspecialchars(ucfirst($row['status'])) . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4'>No attendance records found for the selected period.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <h2>Your Leave Summary</h2>
            <div class="summary-cards">
                <div class="card">
                    <h3>Total Leaves</h3>
                    <div class="count"><?php echo $leave_summary[$user_id]['total_leaves']; ?></div>
                </div>
                <div class="card">
                    <h3>Approved</h3>
                    <div class="count"><?php echo $leave_summary[$user_id]['approved_leaves']; ?></div>
                </div>
                <div class="card">
                    <h3>Pending</h3>
                    <div class="count"><?php echo $leave_summary[$user_id]['pending_leaves']; ?></div>
                </div>
                <div class="card">
                    <h3>Rejected</h3>
                    <div class="count"><?php echo $leave_summary[$user_id]['rejected_leaves']; ?></div>
                </div>
            </div>
            
            <h3>Detailed Leave Records</h3>
            <table>
                <thead>
                    <tr>
                        <th>Leave Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Applied At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $leave_query = "
                        SELECT leave_type, start_date, end_date, status, applied_at 
                        FROM leave_applications 
                        WHERE user_id = $user_id 
                        AND start_date BETWEEN '$start_date' AND '$end_date'
                        ORDER BY applied_at DESC";
                    $leave_result = mysqli_query($connection, $leave_query);
                    
                    if (mysqli_num_rows($leave_result) > 0) {
                        while ($row = mysqli_fetch_assoc($leave_result)) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['leave_type']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['start_date']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['end_date']) . "</td>";
                            echo "<td>" . htmlspecialchars(ucfirst($row['status'])) . "</td>";
                            echo "<td>" . htmlspecialchars($row['applied_at']) . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5'>No leave records found for the selected period.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>