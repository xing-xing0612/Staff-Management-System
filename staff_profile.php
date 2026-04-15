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
$role = $_SESSION['role'];

// Handle avatar upload
$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['upload_avatar'])) {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['avatar']['name'];
            $filetype = pathinfo($filename, PATHINFO_EXTENSION);
            
            if (in_array(strtolower($filetype), $allowed)) {
                $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $filetype;
                $target_dir = 'uploads/';
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
                    // Update database with new avatar path
                    $stmt = $connection->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                    $stmt->bind_param("si", $target_file, $user_id);
                    
                    if ($stmt->execute()) {
                        $message = "Avatar uploaded successfully!";
                        // Update session with new avatar
                        $_SESSION['avatar'] = $target_file;
                        $_SESSION['avatar_updated'] = time();
                    } else {
                        $error = "Database update failed.";
                    }
                    $stmt->close();
                } else {
                    $error = "Sorry, there was an error uploading your file.";
                }
            } else {
                $error = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
            }
        } else {
            $error = "Please select a file to upload.";
        }
    } elseif (isset($_POST['update_profile'])) {
        // Handle profile information update
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $department = trim($_POST['department'] ?? '');
        
        // Basic validation
        if (empty($full_name)) {
            $error = "Full name is required.";
        } elseif (empty($email)) {
            $error = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Check if email is already taken by another user
            $email_check = $connection->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $email_check->bind_param("si", $email, $user_id);
            $email_check->execute();
            $email_result = $email_check->get_result();
            
            if ($email_result->num_rows > 0) {
                $error = "This email is already used by another user.";
            } else {
                // Update profile information
                $stmt = $connection->prepare("UPDATE users SET full_name = ?, email = ?, position = ?, department = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $full_name, $email, $position, $department, $user_id);
                
                if ($stmt->execute()) {
                    $message = "Profile updated successfully!";
                    // Update session data
                    $_SESSION['full_name'] = $full_name;
                } else {
                    $error = "Failed to update profile. Please try again.";
                }
                $stmt->close();
            }
            $email_check->close();
        }
    }
}

// Fetch user profile information
$user_query = "SELECT id, username, email, full_name, position, department, avatar, created_at FROM users WHERE id = $user_id";
$user_result = mysqli_query($connection, $user_query);
$user = mysqli_fetch_assoc($user_result);

if (!$user) {
    header("Location: login.php");
    exit;
}

// Fetch recent attendance records
$attendance_query = "SELECT date, clock_in_time, clock_out_time, status FROM attendance WHERE user_id = $user_id ORDER BY date DESC LIMIT 5";
$attendance_result = mysqli_query($connection, $attendance_query);
$recent_attendance = [];
while ($row = mysqli_fetch_assoc($attendance_result)) {
    $recent_attendance[] = $row;
}

// Fetch pending leave applications
$pending_leaves_query = "SELECT id, leave_type, start_date, end_date, reason, status, applied_at FROM leave_applications WHERE user_id = $user_id AND status = 'pending' ORDER BY applied_at DESC LIMIT 5";
$pending_leaves_result = mysqli_query($connection, $pending_leaves_query);
$pending_leaves = [];
while ($row = mysqli_fetch_assoc($pending_leaves_result)) {
    $pending_leaves[] = $row;
}

// Fetch recent payroll records
$payroll_query = "SELECT month_year, basic_salary, allowances, deductions, net_salary, status, processed_at FROM payroll WHERE user_id = $user_id ORDER BY month_year DESC LIMIT 3";
$payroll_result = mysqli_query($connection, $payroll_query);
$recent_payroll = [];
while ($row = mysqli_fetch_assoc($payroll_result)) {
    $recent_payroll[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Profile - <?php echo htmlspecialchars($user['full_name']); ?></title>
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
            margin-bottom: 30px;
        }
        .profile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
            background: #667eea;
            overflow: hidden;
        }
        
        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }
        
        .avatar-placeholder {
            background: #667eea;
        }
        
        .avatar-upload {
            margin-top: 10px;
        }
        
        .avatar-upload input[type="file"] {
            margin-bottom: 10px;
        }
        .user-details h2 {
            margin: 0;
            color: #333;
        }
        .user-details p {
            margin: 5px 0;
            color: #666;
        }
        .back-btn {
            display: inline-block;
            background: #6c757d;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
        }
        .back-btn:hover {
            background: #5a6268;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #666;
            margin-top: 5px;
        }
        .section {
            margin-bottom: 30px;
        }
        .section h2 {
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 5px;
            margin-bottom: 15px;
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
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .avatar-upload form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .avatar-upload input[type="file"] {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .avatar-upload button {
            align-self: flex-start;
        }
        
        .profile-edit-form {
            max-width: 600px;
            margin: 20px 0;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: #f9f9f9;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Back to Dashboard</a>
        
        <div class="profile-header">
            <div class="user-info">
                <div class="avatar <?php echo $user['avatar'] ? '' : 'avatar-placeholder'; ?>" id="avatarContainer">
                    <?php if ($user['avatar']): ?>
                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>?t=<?php echo time(); ?>" alt="Avatar" id="avatarImage" onerror="this.parentElement.classList.add('avatar-placeholder'); this.remove();">
                    <?php else: ?>
                        <span id="avatarInitials"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></span>
                    <?php endif; ?>
                </div>
                <div class="user-details">
                    <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>Position:</strong> <?php echo htmlspecialchars($user['position'] ?: 'N/A'); ?></p>
                    <p><strong>Department:</strong> <?php echo htmlspecialchars($user['department'] ?: 'N/A'); ?></p>
                </div>
            </div>
            <div class="avatar-upload">
                <?php if ($message): ?>
                    <div style="padding: 10px; margin: 10px 0; background: #d4edda; color: #155724; border-radius: 5px;">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div style="padding: 10px; margin: 10px 0; background: #f8d7da; color: #721c24; border-radius: 5px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="avatar" accept="image/*" required>
                    <button type="submit" name="upload_avatar" class="btn btn-primary">Upload Avatar</button>
                </form>
            </div>
        </div>
        
        <!-- Profile Edit Form -->
        <div class="section">
            <h2>Edit Profile Information</h2>
            <form method="POST" class="profile-edit-form">
                <div class="form-group">
                    <label for="full_name">Full Name:</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="position">Position:</label>
                    <input type="text" id="position" name="position" value="<?php echo htmlspecialchars($user['position'] ?: ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="department">Department:</label>
                    <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($user['department'] ?: ''); ?>">
                </div>
                
                <button type="submit" name="update_profile" class="btn btn-success">Update Profile</button>
            </form>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo count($recent_attendance); ?></div>
                <div class="stat-label">Recent Attendance</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php 
                    $pending_count = count($pending_leaves); 
                    echo $pending_count; 
                ?></div>
                <div class="stat-label">Pending Leaves</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo count($recent_payroll); ?></div>
                <div class="stat-label">Recent Payrolls</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo date('Y-m-d'); ?></div>
                <div class="stat-label">Today's Date</div>
            </div>
        </div>
        
        <div class="section">
            <h2>Recent Attendance</h2>
            <?php if (count($recent_attendance) > 0): ?>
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
                        <?php foreach ($recent_attendance as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['date']); ?></td>
                                <td><?php echo date('l', strtotime($record['date'])); ?></td>
                                <td><?php echo $record['clock_in_time'] ?: '-'; ?></td>
                                <td><?php echo $record['clock_out_time'] ?: '-'; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $record['status']; ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No recent attendance records found.</p>
            <?php endif; ?>
            
            <div class="action-buttons">
                <a href="punch_card.php" class="btn btn-primary">View All Punch Cards</a>
                <a href="punch_card.php" class="btn btn-success">Clock In/Out</a>
            </div>
        </div>
        
        <div class="section">
            <h2>Pending Leave Applications</h2>
            <?php if (count($pending_leaves) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Days</th>
                            <th>Applied At</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_leaves as $leave): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($leave['leave_type']); ?></td>
                                <td><?php echo htmlspecialchars($leave['start_date']); ?></td>
                                <td><?php echo htmlspecialchars($leave['end_date']); ?></td>
                                <td><?php 
                                    $start = new DateTime($leave['start_date']);
                                    $end = new DateTime($leave['end_date']);
                                    $interval = $start->diff($end);
                                    echo $interval->days + 1; // +1 to include both start and end dates
                                ?></td>
                                <td><?php echo date('M j, Y', strtotime($leave['applied_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $leave['status']; ?>">
                                        <?php echo ucfirst($leave['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No pending leave applications.</p>
            <?php endif; ?>
            
            <div class="action-buttons">
                <a href="apply_leave.php" class="btn btn-primary">Apply for Leave</a>
                <a href="apply_leave.php" class="btn btn-info">View All Leaves</a>
            </div>
        </div>
        
        <div class="section">
            <h2>Recent Payroll Records</h2>
            <?php if (count($recent_payroll) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Basic Salary</th>
                            <th>Allowances</th>
                            <th>Deductions</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_payroll as $payroll): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payroll['month_year']); ?></td>
                                <td>RM <?php echo number_format($payroll['basic_salary'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['allowances'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['deductions'], 2); ?></td>
                                <td><strong>RM <?php echo number_format($payroll['net_salary'], 2); ?></strong></td>
                                <td>
                                    <span class="status-badge status-<?php echo $payroll['status']; ?>">
                                        <?php echo ucfirst($payroll['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No payroll records found.</p>
            <?php endif; ?>
            
            <div class="action-buttons">
                <a href="kiragaji.php" class="btn btn-primary">View All Payroll</a>
            </div>
        </div>
    </div>
    <script>
        // Auto-refresh avatar when page is viewed to ensure latest image is shown
        function refreshAvatar() {
            const avatarImg = document.getElementById('avatarImage');
            if (avatarImg) {
                const currentSrc = avatarImg.src;
                const separator = currentSrc.indexOf('?') !== -1 ? '&' : '?';
                const newSrc = currentSrc.split('?')[0] + separator + 't=' + new Date().getTime();
                avatarImg.src = newSrc;
            }
        }
        
        // Refresh avatar periodically (every 30 seconds)
        setInterval(refreshAvatar, 30000);
        
        // Also refresh when tab becomes visible again
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                refreshAvatar();
            }
        });
        
        // Refresh avatar after successful upload
        function handleAvatarUpload() {
            // This will be called after a successful upload
            setTimeout(refreshAvatar, 1000); // Refresh after 1 second to allow for file processing
        }
    </script>
</body>
</html>