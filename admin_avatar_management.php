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

$message = '';
$message_type = '';

// Handle avatar upload for specific user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_user_avatar'])) {
    $user_id = intval($_POST['user_id']);
    
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['avatar']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $filetype;
            $target_dir = 'uploads/avatars/';
            
            // Create directory if it doesn't exist
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
                // Update database with new avatar path
                $stmt = $connection->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->bind_param("si", $target_file, $user_id);
                
                if ($stmt->execute()) {
                    $message = "Avatar uploaded successfully for user!";
                    $message_type = "success";
                } else {
                    $message = "Database update failed.";
                    $message_type = "error";
                }
                $stmt->close();
            } else {
                $message = "Sorry, there was an error uploading your file.";
                $message_type = "error";
            }
        } else {
            $message = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
            $message_type = "error";
        }
    } else {
        $message = "Please select a file to upload.";
        $message_type = "error";
    }
}

// Get all employees for the dropdown
$employees_query = "SELECT id, full_name, username, avatar FROM users WHERE role = 'employee' ORDER BY full_name";
$employees_result = $connection->query($employees_query);
$employees = [];
while ($row = $employees_result->fetch_assoc()) {
    $employees[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avatar Management - Admin Panel</title>
    <link rel="stylesheet" href="assets/styles/admin-styles.css">
    <style>
        .avatar-management {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .employee-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .employee-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border: 1px solid #eee;
        }
        
        .employee-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 24px;
            background: #667eea;
            overflow: hidden;
        }
        
        .employee-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .employee-info {
            margin-top: 10px;
        }
        
        .employee-info h3 {
            margin: 5px 0;
            color: #333;
        }
        
        .employee-info p {
            margin: 3px 0;
            color: #666;
            font-size: 0.9em;
        }
        
        .upload-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👤 Avatar Management System</h1>
            <p>Admin can upload and manage employee avatars</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="avatar-management">
            <h2>Upload Avatar for Employee</h2>
            <div class="upload-section">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="user_id">Select Employee:</label>
                            <select name="user_id" id="user_id" required>
                                <option value="">Choose an employee...</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?php echo $employee['id']; ?>">
                                        <?php echo htmlspecialchars($employee['full_name'] . ' (' . $employee['username'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="avatar">Upload Avatar:</label>
                            <input type="file" name="avatar" id="avatar" accept="image/*" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="upload_user_avatar" class="btn btn-primary">Upload Avatar</button>
                </form>
            </div>
        </div>
        
        <div class="section">
            <h2>All Employee Avatars</h2>
            <div class="employee-grid">
                <?php foreach ($employees as $employee): ?>
                    <div class="employee-card">
                        <div class="employee-avatar">
                            <?php if ($employee['avatar']): ?>
                                <img src="<?php echo htmlspecialchars($employee['avatar']); ?>?t=<?php echo time(); ?>" 
                                     alt="<?php echo htmlspecialchars($employee['full_name']); ?>" 
                                     onerror="this.parentElement.style.background='#667eea'; this.remove();">
                            <?php else: ?>
                                <?php echo strtoupper(substr($employee['full_name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="employee-info">
                            <h3><?php echo htmlspecialchars($employee['full_name']); ?></h3>
                            <p><?php echo htmlspecialchars($employee['username']); ?></p>
                            <p>
                                <?php if ($employee['avatar']): ?>
                                    <span style="color: #28a745;">✓ Avatar Set</span>
                                <?php else: ?>
                                    <span style="color: #dc3545;">✗ No Avatar</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($employees)): ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #666;">
                        <p>No employees found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="nav-links">
            <a href="index.php">Back to Dashboard</a>
            <a href="admin_punch_photo_verification.php">Punch Photo Verification</a>
            <a href="admin_punch_management.php">Punch Record Management</a>
            <a href="admin_leave_approval.php">Leave Approval</a>
        </div>
    </div>
</body>
</html>