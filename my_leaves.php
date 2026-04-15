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

// Get leave applications
$leaves_query = "SELECT id, leave_type, start_date, end_date, reason, leave_document, status, applied_at, approved_at FROM leave_applications WHERE user_id = $user_id ORDER BY applied_at DESC";
$leaves_result = mysqli_query($connection, $leaves_query);
$leaves = [];
while ($row = mysqli_fetch_assoc($leaves_result)) {
    $leaves[] = $row;
}

// Calculate leave statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_leaves,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_leaves,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_leaves,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_leaves
    FROM leave_applications 
    WHERE user_id = $user_id";

$stats_result = mysqli_query($connection, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Leave Applications - <?php echo htmlspecialchars($user['full_name']); ?></title>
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
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-approved {
            background: #d4edda;
            color: #155724;
        }
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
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
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .leave-detail {
            background: #f9f9f9;
            padding: 10px;
            border-radius: 5px;
            margin-top: 5px;
            font-style: italic;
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
                    <h2>Leave Applications for <?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p><strong>Position:</strong> <?php echo htmlspecialchars($user['position'] ?: 'N/A'); ?> | 
                       <strong>Department:</strong> <?php echo htmlspecialchars($user['department'] ?: 'N/A'); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Get leave type statistics -->
        <?php
        $type_stats_query = "
            SELECT 
                leave_type,
                COUNT(*) as count
            FROM leave_applications
            WHERE user_id = $user_id
            GROUP BY leave_type
            ORDER BY leave_type";
        $type_stats_result = mysqli_query($connection, $type_stats_query);
        $type_stats = [];
        while ($row = mysqli_fetch_assoc($type_stats_result)) {
            $type_stats[$row['leave_type']] = $row['count'];
        }

        // Define all leave types
        $all_leave_types = [
            'Annual Leave',
            'Medical Leave',
            'Hospitality Leave',
            'Maternity/Paternity Leave',
            'Emergency Leave',
            'Unpaid Leave'
        ];
        ?>

        <!-- Search bar -->
        <div class="section">
            <div class="search-container" style="position: relative;">
                <span style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #999; z-index: 1;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.003 1.003 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                    </svg>
                </span>
                <input type="text" id="searchInput" placeholder="Search your leave applications by type, reason, or status..." style="width: 100%; padding: 10px; padding-left: 35px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px;">
            </div>
        </div>

        <!-- Statistics section by leave type -->
        <div class="stats-grid">
            <?php foreach ($all_leave_types as $type): ?>
                <div class="stat-card">
                    <div class="stat-value"><?php echo isset($type_stats[$type]) ? $type_stats[$type] : 0; ?></div>
                    <div class="stat-label"><?php echo htmlspecialchars($type); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="section">
            <h2>Leave Application History</h2>
            <?php if (count($leaves) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Duration Type</th>
                            <th>Date Range</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Document</th>
                            <th>Applied At</th>
                            <th>Status</th>
                            <th>Approved At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaves as $leave): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($leave['leave_type']); ?></td>
                                <td><?php 
                                    $duration_labels = [
                                        'full_day' => 'Full Day',
                                        'half_day' => 'Half Day', 
                                        'time_off' => 'Time Off'
                                    ];
                                    $duration_type = $leave['duration_type'] ?? 'full_day'; // Default to full_day for older records
                                    echo htmlspecialchars($duration_labels[$duration_type] ?? ucfirst(str_replace('_', ' ', $duration_type)));
                                ?></td>
                                <td><?php echo htmlspecialchars($leave['start_date']); ?> to <?php echo htmlspecialchars($leave['end_date']); ?></td>
                                <td><?php 
                                    $start = new DateTime($leave['start_date']);
                                    $end = new DateTime($leave['end_date']);
                                    $interval = $start->diff($end);
                                    echo $interval->days + 1; // +1 to include both start and end dates
                                ?></td>
                                <td>
                                    <?php echo htmlspecialchars(substr($leave['reason'], 0, 50)); ?>
                                    <?php if (strlen($leave['reason']) > 50): ?>
                                        <div class="leave-detail">...<?php echo htmlspecialchars(substr($leave['reason'], 50)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (isset($leave['leave_document']) && $leave['leave_document']): ?>
                                        <?php 
                                        $document_path = $leave['leave_document'];
                                        // Ensure path is correctly formatted for display
                                        if (!preg_match('/^uploads\//', $document_path)) {
                                            // If path doesn't start with 'uploads/', prepend it
                                            $document_path = 'uploads/' . basename($document_path);
                                        }
                                        // If path doesn't include leave_documents subdirectory, add it
                                        if (preg_match('/^uploads\/[^\/]+$/', $document_path) && !preg_match('/^uploads\/leave_documents\//', $document_path)) {
                                            // If path is like 'uploads/filename.jpg', move it to 'uploads/leave_documents/filename.jpg'
                                            $filename = basename($document_path);
                                            $document_path = 'uploads/leave_documents/' . $filename;
                                        }
                                        $ext = strtolower(pathinfo($document_path, PATHINFO_EXTENSION));
                                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                            <img src="<?php echo htmlspecialchars($document_path); ?>" 
                                                 alt="Leave Document" 
                                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; cursor: pointer;" 
                                                 onclick="window.open('<?php echo htmlspecialchars($document_path); ?>', '_blank')">
                                        <?php elseif ($ext === 'pdf'): ?>
                                            <a href="<?php echo htmlspecialchars($document_path); ?>" target="_blank" style="color: #007bff; text-decoration: underline; font-size: 12px;">PDF</a>
                                        <?php else: ?>
                                            <a href="<?php echo htmlspecialchars($document_path); ?>" target="_blank" style="color: #007bff; text-decoration: underline; font-size: 12px;">View</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #999;">No Document</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y g:i A', strtotime($leave['applied_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $leave['status']; ?>">
                                        <?php echo ucfirst($leave['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($leave['approved_at']): ?>
                                        <?php echo date('M j, Y g:i A', strtotime($leave['approved_at'])); ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No leave applications found.</p>
            <?php endif; ?>
            
            <div class="action-buttons">
                <a href="apply_leave.php" class="btn btn-success">Apply for New Leave</a>
            </div>
        </div>
    <script>
        // Add search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(function(row) {
                const cells = row.querySelectorAll('td');
                let found = false;
                
                cells.forEach(function(cell) {
                    if (cell.textContent.toLowerCase().includes(searchTerm)) {
                        found = true;
                    }
                });
                
                if (found) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    </script>
    </div>
</body>
</html>