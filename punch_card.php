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

$message = '';
$error = '';

// Handle manual punch in/out with photo upload
if (isset($_POST['punch_action'])) {
    $punch_action = $_POST['punch_action'];
    $current_date = date('Y-m-d');
    $current_time = date('H:i:s');
    
    // Check if photo was uploaded
    if (!isset($_FILES['punch_photo']) || $_FILES['punch_photo']['error'] !== UPLOAD_ERR_OK) {
        $error = "Please upload a photo for punch " . strtoupper($punch_action);
    } else {
        // Validate and upload photo
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['punch_photo']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (!in_array(strtolower($filetype), $allowed)) {
            $error = "Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.";
        } else {
            // Upload photo
            $new_filename = "punch_" . $_SESSION['user_id'] . "_" . $punch_action . "_" . date('Ymd_His') . "." . $filetype;
            $target_dir = 'uploads/punch_photos/';
            $target_file = $target_dir . $new_filename;
            
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['punch_photo']['tmp_name'], $target_file)) {
                // Photo uploaded successfully
                $photo_path = $target_file;
                
                // Check if record already exists for today
                $check_query = "SELECT id, clock_in_time, clock_out_time FROM attendance WHERE user_id = {$_SESSION['user_id']} AND date = '$current_date'";
                $check_result = mysqli_query($connection, $check_query);
                
                if (mysqli_num_rows($check_result) > 0) {
                    $record = mysqli_fetch_assoc($check_result);
                    
                    if ($punch_action === 'in' && $record['clock_in_time'] !== null) {
                        $error = "You have already punched in today.";
                        // Delete uploaded photo since punch failed
                        if (file_exists($photo_path)) {
                            unlink($photo_path);
                        }
                    } elseif ($punch_action === 'out' && $record['clock_out_time'] !== null) {
                        $error = "You have already punched out today.";
                        // Delete uploaded photo since punch failed
                        if (file_exists($photo_path)) {
                            unlink($photo_path);
                        }
                    } elseif ($punch_action === 'in') {
                        $update_query = "UPDATE attendance SET clock_in_time = '$current_time', clock_in_photo = '$photo_path', status = 'present' WHERE id = {$record['id']}";
                        if (mysqli_query($connection, $update_query)) {
                            $message = "Punched in successfully at " . $current_time . " with photo uploaded.";
                        } else {
                            $error = "Error punching in: " . mysqli_error($connection);
                            // Delete uploaded photo since punch failed
                            if (file_exists($photo_path)) {
                                unlink($photo_path);
                            }
                        }
                    } elseif ($punch_action === 'out') {
                        $update_query = "UPDATE attendance SET clock_out_time = '$current_time', clock_out_photo = '$photo_path' WHERE id = {$record['id']}";
                        if (mysqli_query($connection, $update_query)) {
                            $message = "Punched out successfully at " . $current_time . " with photo uploaded.";
                        } else {
                            $error = "Error punching out: " . mysqli_error($connection);
                            // Delete uploaded photo since punch failed
                            if (file_exists($photo_path)) {
                                unlink($photo_path);
                            }
                        }
                    }
                } else {
                    // Create new attendance record
                    if ($punch_action === 'in') {
                        $insert_query = "INSERT INTO attendance (user_id, date, clock_in_time, clock_in_photo, status) VALUES ({$_SESSION['user_id']}, '$current_date', '$current_time', '$photo_path', 'present')";
                        if (mysqli_query($connection, $insert_query)) {
                            $message = "Punched in successfully at " . $current_time . " with photo uploaded.";
                        } else {
                            $error = "Error punching in: " . mysqli_error($connection);
                            // Delete uploaded photo since punch failed
                            if (file_exists($photo_path)) {
                                unlink($photo_path);
                            }
                        }
                    } else {
                        $error = "Cannot punch out before punching in.";
                        // Delete uploaded photo since punch failed
                        if (file_exists($photo_path)) {
                            unlink($photo_path);
                        }
                    }
                }
            } else {
                $error = "Error uploading photo. Please try again.";
            }
        }
    }
}

// Get user's punch card records
$records = [];
$current_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$records_query = "
    SELECT date, clock_in_time, clock_in_photo, clock_out_time, clock_out_photo, status 
    FROM attendance 
    WHERE user_id = {$_SESSION['user_id']} 
    AND DATE_FORMAT(date, '%Y-%m') = '$current_month'
    ORDER BY date DESC";

$records_result = mysqli_query($connection, $records_query);
while ($row = mysqli_fetch_assoc($records_result)) {
    $records[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punch Card System</title>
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
        .message {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            text-align: center;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
        .btn-filter {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-filter:hover {
            background: #5a6fd8;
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
        .today-record {
            background-color: #e3f2fd !important;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Back to Dashboard</a>
        
        <h1>Punch Card System</h1>
        
        <?php if (!empty($message)): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="punch-section">
            <h2>Manual Punch</h2>
            <div class="punch-clock" id="current-time"><?php echo date('H:i:s'); ?></div>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
            
            <div class="punch-buttons">
                <form method="POST" style="display: inline;" enctype="multipart/form-data">
                    <input type="hidden" name="punch_action" value="in">
                    <div style="margin-bottom: 10px;">
                        <input type="file" name="punch_photo" accept="image/*" required style="margin-bottom: 10px;">
                    </div>
                    <button type="submit" class="btn btn-punch-in">Punch IN</button>
                </form>
                
                <form method="POST" style="display: inline;" enctype="multipart/form-data">
                    <input type="hidden" name="punch_action" value="out">
                    <div style="margin-bottom: 10px;">
                        <input type="file" name="punch_photo" accept="image/*" required style="margin-bottom: 10px;">
                    </div>
                    <button type="submit" class="btn btn-punch-out">Punch OUT</button>
                </form>
            </div>
        </div>
        
        <div class="filter-form">
            <form method="GET">
                <div class="form-row">
                    <div class="form-group">
                        <label for="month">Select Month:</label>
                        <input type="month" id="month" name="month" value="<?php echo $current_month; ?>">
                    </div>
                    
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn-filter">Show Records</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="section">
            <h2>Punch Card Records for <?php echo date('F Y', strtotime($current_month)); ?></h2>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Clock In</th>
                        <th>In Photo</th>
                        <th>Clock Out</th>
                        <th>Out Photo</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($records) > 0): ?>
                        <?php foreach ($records as $record): ?>
                            <tr class="<?php echo ($record['date'] == date('Y-m-d')) ? 'today-record' : ''; ?>">
                                <td><?php echo htmlspecialchars($record['date']); ?></td>
                                <td><?php echo date('l', strtotime($record['date'])); ?></td>
                                <td><?php echo $record['clock_in_time'] ?: '-'; ?></td>
                                <td>
                                    <?php if ($record['clock_in_photo']): ?>
                                        <img src="<?php echo htmlspecialchars($record['clock_in_photo']); ?>" 
                                             alt="In Photo" 
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; cursor: pointer;" 
                                             onclick="openPhotoModal('<?php echo htmlspecialchars($record['clock_in_photo']); ?>')">
                                    <?php else: ?>
                                        <span style="color: #999;">No Photo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $record['clock_out_time'] ?: '-'; ?></td>
                                <td>
                                    <?php if ($record['clock_out_photo']): ?>
                                        <img src="<?php echo htmlspecialchars($record['clock_out_photo']); ?>" 
                                             alt="Out Photo" 
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; cursor: pointer;" 
                                             onclick="openPhotoModal('<?php echo htmlspecialchars($record['clock_out_photo']); ?>')">
                                    <?php else: ?>
                                        <span style="color: #999;">No Photo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="padding: 4px 8px; border-radius: 4px; background: 
                                        <?php 
                                            switch($record['status']) {
                                                case 'present': echo '#d4edda; color: #155724;';
                                                        break;
                                                case 'absent': echo '#f8d7da; color: #721c24;';
                                                        break;
                                                case 'late': echo '#fff3cd; color: #856404;';
                                                        break;
                                                case 'half_day': echo '#cce5ff; color: #004085;';
                                                        break;
                                                default: echo '#e2e3e5; color: #383d41;';
                                            }
                                        ?>
                                    ">
                                        <?php echo ucfirst(htmlspecialchars($record['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No punch card records found for the selected month.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Photo Modal -->
    <div id="photoModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.9);">
        <div style="position: relative; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
            <span onclick="closePhotoModal()" style="position: absolute; top: 20px; right: 30px; color: white; font-size: 40px; font-weight: bold; cursor: pointer; z-index: 1001;">&times;</span>
            <img id="modalImage" style="max-width: 95%; max-height: 90vh; object-fit: contain;" src="">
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
        
        // Auto-refresh page daily at midnight to update today's record
        const now = new Date();
        const tomorrow = new Date(now);
        tomorrow.setDate(tomorrow.getDate() + 1);
        tomorrow.setHours(0, 0, 0, 0);
        
        const msUntilMidnight = tomorrow.getTime() - now.getTime();
        
        setTimeout(function() {
            location.reload();
        }, msUntilMidnight);
        
        // Photo modal functions
        function openPhotoModal(photoPath) {
            document.getElementById('modalImage').src = photoPath;
            document.getElementById('photoModal').style.display = 'block';
        }
        
        function closePhotoModal() {
            document.getElementById('photoModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('photoModal');
            if (event.target === modal) {
                closePhotoModal();
            }
        }
    </script>
</body>
</html>