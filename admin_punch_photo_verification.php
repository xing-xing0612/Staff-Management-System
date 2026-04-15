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

// Handle photo upload for punch verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_punch_photo'])) {
    $user_id = intval($_POST['user_id']);
    $punch_type = $_POST['punch_type']; // 'in' or 'out'
    $punch_date = $_POST['punch_date'];
    
    if (isset($_FILES['punch_photo']) && $_FILES['punch_photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['punch_photo']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $new_filename = 'punch_' . $user_id . '_' . $punch_type . '_' . date('Ymd_His') . '.' . $filetype;
            $target_dir = 'uploads/punch_photos/';
            
            // Create directory if it doesn't exist
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['punch_photo']['tmp_name'], $target_file)) {
                // Check if attendance record exists for this date
                $check_stmt = $connection->prepare("SELECT id FROM attendance WHERE user_id = ? AND date = ?");
                $check_stmt->bind_param("is", $user_id, $punch_date);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    // Update existing record
                    $attendance_row = $result->fetch_assoc();
                    $attendance_id = $attendance_row['id'];
                    
                    if ($punch_type === 'in') {
                        $update_stmt = $connection->prepare("UPDATE attendance SET clock_in_time = NOW(), status = 'present' WHERE id = ?");
                        $update_stmt->bind_param("i", $attendance_id);
                    } else {
                        $update_stmt = $connection->prepare("UPDATE attendance SET clock_out_time = NOW() WHERE id = ?");
                        $update_stmt->bind_param("i", $attendance_id);
                    }
                } else {
                    // Create new record
                    if ($punch_type === 'in') {
                        $insert_stmt = $connection->prepare("INSERT INTO attendance (user_id, date, clock_in_time, status) VALUES (?, ?, NOW(), 'present')");
                        $insert_stmt->bind_param("is", $user_id, $punch_date);
                        $insert_stmt->execute();
                    } else {
                        // For out time, we need to have an in time first, so we'll just update if record exists
                        $message = "Cannot record punch out without existing punch in record.";
                        $message_type = "error";
                    }
                }
                
                if (!isset($insert_stmt) || $insert_stmt || $update_stmt) {
                    $message = "Punch " . ($punch_type === 'in' ? 'In' : 'Out') . " photo uploaded and recorded successfully!";
                    $message_type = "success";
                }
                
                if (isset($update_stmt)) $update_stmt->close();
                if (isset($insert_stmt)) $insert_stmt->close();
            } else {
                $message = "Sorry, there was an error uploading your file.";
                $message_type = "error";
            }
        } else {
            $message = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
            $message_type = "error";
        }
    } else {
        $message = "Please select a photo to upload.";
        $message_type = "error";
    }
}

// Get all employees for the dropdown
$employees_query = "SELECT id, full_name, username FROM users WHERE role = 'employee' ORDER BY full_name";
$employees_result = $connection->query($employees_query);
$employees = [];
while ($row = $employees_result->fetch_assoc()) {
    $employees[] = $row;
}

// Get recent punch records with photos
$punch_records_query = "SELECT a.id, a.user_id, a.date, a.clock_in_time, a.clock_out_time, a.status, u.full_name, u.username, 
                       (SELECT avatar FROM users WHERE id = a.user_id) as user_avatar 
                       FROM attendance a 
                       JOIN users u ON a.user_id = u.id 
                       ORDER BY a.date DESC, a.created_at DESC 
                       LIMIT 10";
$punch_records_result = $connection->query($punch_records_query);
$punch_records = [];
while ($row = $punch_records_result->fetch_assoc()) {
    $punch_records[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punch Photo Verification - Admin Panel</title>
    <link rel="stylesheet" href="assets/styles/admin-styles.css">
    <style>
        .punch-form {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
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
        
        .photo-preview {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            margin-top: 10px;
            display: none;
        }
        
        .punch-record {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 8px;
            margin-bottom: 10px;
            background: white;
        }
        
        .punch-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .punch-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .punch-details {
            flex: 1;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 90%;
            max-height: 90%;
            text-align: center;
        }
        
        .modal-content img {
            max-width: 100%;
            max-height: 80vh;
        }
        
        .close-modal {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 24px;
            cursor: pointer;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📷 Punch Photo Verification System</h1>
            <p>Admin can upload photos to verify employee Punch In and Punch Out times</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="punch-form">
            <h2>Upload Punch Photo for Employee</h2>
            <form method="POST" enctype="multipart/form-data" id="punchForm">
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
                        <label for="punch_type">Punch Type:</label>
                        <select name="punch_type" id="punch_type" required>
                            <option value="">Choose punch type...</option>
                            <option value="in">Punch In</option>
                            <option value="out">Punch Out</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="punch_date">Date:</label>
                        <input type="date" name="punch_date" id="punch_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="punch_photo">Upload Punch Photo:</label>
                    <input type="file" name="punch_photo" id="punch_photo" accept="image/*" required>
                    <img id="photoPreview" class="photo-preview" alt="Photo Preview">
                </div>
                
                <button type="submit" name="upload_punch_photo" class="btn btn-primary">Upload Punch Photo</button>
            </form>
        </div>
        
        <div class="section">
            <h2>Recent Punch Records</h2>
            <?php if (count($punch_records) > 0): ?>
                <?php foreach ($punch_records as $record): ?>
                    <div class="punch-record">
                        <div class="punch-avatar">
                            <?php if ($record['user_avatar']): ?>
                                <img src="<?php echo htmlspecialchars($record['user_avatar']); ?>" alt="Avatar" onerror="this.parentElement.style.background='#667eea'; this.remove();">
                            <?php else: ?>
                                <?php echo strtoupper(substr($record['full_name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="punch-details">
                            <strong><?php echo htmlspecialchars($record['full_name']); ?></strong> 
                            (<?php echo htmlspecialchars($record['username']); ?>)<br>
                            <small>Date: <?php echo $record['date']; ?></small><br>
                            <small>Punch In: <?php echo $record['clock_in_time'] ?: 'Not recorded'; ?> | 
                                Punch Out: <?php echo $record['clock_out_time'] ?: 'Not recorded'; ?></small><br>
                            <small>Status: <span class="status-badge status-<?php echo $record['status']; ?>"><?php echo ucfirst($record['status']); ?></span></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No punch records found.</p>
            <?php endif; ?>
        </div>
        
        <div class="nav-links">
            <a href="index.php">Back to Dashboard</a>
            <a href="admin_punch_management.php">Manage Punch Records</a>
            <a href="admin_leave_approval.php">Leave Approval</a>
            <a href="admin_payroll_management.php">Payroll Management</a>
        </div>
    </div>
    
    <!-- Photo Modal -->
    <div id="photoModal" class="modal">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div class="modal-content">
            <img id="modalImage" src="" alt="Enlarged Photo">
        </div>
    </div>
    
    <script>
        // Photo preview
        document.getElementById('punch_photo').addEventListener('change', function(e) {
            const preview = document.getElementById('photoPreview');
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    preview.src = event.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });
        
        // Function to open photo in modal
        function openPhotoModal(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('photoModal').style.display = 'flex';
        }
        
        // Function to close modal
        function closeModal() {
            document.getElementById('photoModal').style.display = 'none';
        }
        
        // Close modal when clicking outside the image
        document.getElementById('photoModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // Add click event to any images to open in modal (would be used if we display punch photos)
        document.addEventListener('DOMContentLoaded', function() {
            // We could add event listeners to punch photos if they were displayed here
        });
    </script>
</body>
</html>