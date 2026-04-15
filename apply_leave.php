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
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $leave_type = $_POST['leave_type'];
    $duration_type = $_POST['duration_type'] ?? 'full_day';
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'];
    
    // Validate inputs
    if (empty($leave_type) || empty($start_date) || empty($end_date) || empty($reason)) {
        $error = "All fields are required.";
    } elseif (strtotime($end_date) < strtotime($start_date)) {
        $error = "End date must be after start date.";
    } else {
        // For half day and time off, validate it's only one day
        if (($duration_type == 'half_day' || $duration_type == 'time_off') && $start_date != $end_date) {
            $error = "Half Day and Time Off requests must be for a single day only.";
        } else {
            // Calculate number of days between start and end date
            $start = new DateTime($start_date);
            $end = new DateTime($end_date);
            $interval = $start->diff($end);
            $days_requested = $interval->days + 1; // +1 to include both start and end dates
            
            // Define max days for each leave type
            $leave_limits = [
                'Annual Leave' => 16,
                'Medical Leave' => 15,
                'Hospitality Leave' => 60,
                'Maternity/Paternity Leave' => 98,
                'Emergency Leave' => 3,
                'Unpaid Leave' => 30 // default limit for unpaid leave
            ];
            
            // Check if requested days exceed the limit for the selected leave type
            if (isset($leave_limits[$leave_type]) && $days_requested > $leave_limits[$leave_type]) {
                $error = "The number of days requested ($days_requested) exceeds the limit for $leave_type ({$leave_limits[$leave_type]} days).";
            } else {
                // Handle leave document photo upload
                $leave_document = null;
                if (isset($_FILES['leave_document']) && $_FILES['leave_document']['error'] === UPLOAD_ERR_OK) {
                    // Additional check to ensure file was actually uploaded
                    if ($_FILES['leave_document']['size'] > 0 && $_FILES['leave_document']['tmp_name'] !== '') {
                        $filename = $_FILES['leave_document']['name'];
                        $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                        
                        // Get the selected leave type to determine allowed file types
                        $selected_leave_type = $_POST['leave_type'] ?? '';
                        
                        if ($selected_leave_type === 'Medical Leave' || $selected_leave_type === 'Hospitality Leave') {
                            // For Medical Leave and Hospitality Leave, allow both images and PDF
                            $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
                        } else {
                            // For other leave types (except Annual Leave and Unpaid Leave which shouldn't reach here anyway), only allow images
                            $allowed = ['jpg', 'jpeg', 'png'];
                        }
                        
                        if (in_array($filetype, $allowed)) {
                            $new_filename = 'leave_doc_' . $_SESSION['user_id'] . '_' . date('Ymd_His') . '.' . $filetype;
                            $target_dir = 'uploads/leave_documents/';
                            
                            // Create directory if it doesn't exist
                            if (!file_exists($target_dir)) {
                                mkdir($target_dir, 0777, true);
                            }
                            
                            $target_file = $target_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['leave_document']['tmp_name'], $target_file)) {
                                $leave_document = $target_file;
                                error_log("Successfully uploaded document to: $target_file");
                            } else {
                                $error = "Sorry, there was an error uploading your leave document. (move_uploaded_file failed)";
                                error_log("Failed to move uploaded file to: $target_file");
                            }
                        } else {
                            $error = "Sorry, only " . implode(', ', $allowed) . " files are allowed for " . $selected_leave_type . ". You tried to upload: $filetype";
                        }
                    } else {
                        $error = "File upload error: Invalid file size or temporary name.";
                        error_log("Invalid file upload: size={$_FILES['leave_document']['size']}, tmp_name={$_FILES['leave_document']['tmp_name']}");
                    }
                } else {
                    if (isset($_FILES['leave_document']) && $_FILES['leave_document']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $error = "File upload error: " . $_FILES['leave_document']['error'];
                    }
                    // No file uploaded is OK - leave_document remains null
                }
                
                if (!$error) {
                    // Insert leave application with document path if provided
                    if ($leave_document) {
                        $stmt = $connection->prepare("INSERT INTO leave_applications (user_id, leave_type, duration_type, start_date, end_date, reason, leave_document) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("issssss", $_SESSION['user_id'], $leave_type, $duration_type, $start_date, $end_date, $reason, $leave_document);
                    } else {
                        $stmt = $connection->prepare("INSERT INTO leave_applications (user_id, leave_type, duration_type, start_date, end_date, reason) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("isssss", $_SESSION['user_id'], $leave_type, $duration_type, $start_date, $end_date, $reason);
                    }
                    
                    if ($stmt->execute()) {
                        $message = "Leave application submitted successfully!";
                    } else {
                        $error = "Failed to submit leave application. Please try again.";
                    }
                    
                    $stmt->close();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Leave</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 600px;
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
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        select, input, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        textarea {
            height: 100px;
            resize: vertical;
        }
        .btn {
            background: #667eea;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover {
            background: #5a6fd8;
        }
        .message {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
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
        
        <h1>Apply for Leave</h1>
        
        <?php if (!empty($message)): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="leave_type">Leave Type:</label>
                <select id="leave_type" name="leave_type" required>
                    <option value="">Select Leave Type</option>
                    <option value="Annual Leave">Annual Leave</option>
                    <option value="Medical Leave">Medical Leave</option>
                    <option value="Hospitality Leave">Hospitality Leave</option>
                    <option value="Maternity/Paternity Leave">Maternity/Paternity Leave</option>
                    <option value="Emergency Leave">Emergency Leave</option>
                    <option value="Unpaid Leave">Unpaid Leave</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="duration_type">Duration Type:</label>
                <select id="duration_type" name="duration_type" required>
                    <option value="full_day">Full Day</option>
                    <option value="half_day">Half Day</option>
                    <option value="time_off">Time Off</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="start_date">Start Date:</label>
                <input type="date" id="start_date" name="start_date" required>
            </div>
            
            <div class="form-group">
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date" name="end_date" required>
            </div>
            
            <div class="form-group">
                <label for="reason">Reason:</label>
                <textarea id="reason" name="reason" placeholder="Please provide details for your leave request..." required></textarea>
            </div>
            
            <div class="form-group" id="document_upload_section" style="display:none;">
                <label for="leave_document" id="document_label">Leave Document (optional):</label>
                <input type="file" id="leave_document" name="leave_document" accept="image/*,application/pdf">
                <div id="image_preview" style="margin-top: 10px;"></div>
            </div>
            
            <button type="submit" class="btn">Submit Leave Request</button>
        </form>
    </div>
    
    <script>
        // Set minimum date to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('start_date').min = today;
        document.getElementById('end_date').min = today;
        
        // Initial check for document label and section visibility
        function updateDocumentLabel() {
            const leaveType = document.getElementById('leave_type').value;
            const labelElement = document.getElementById('document_label');
            const sectionElement = document.getElementById('document_upload_section');
            const fileInput = document.getElementById('leave_document');
            
            // Show/hide the entire section based on leave type
            if (leaveType === 'Annual Leave' || leaveType === 'Unpaid Leave') {
                sectionElement.style.display = 'none';
            } else {
                sectionElement.style.display = 'block';
                
                if (leaveType === 'Medical Leave' || leaveType === 'Hospitality Leave') {
                    labelElement.textContent = 'Leave Document (optional):';
                    fileInput.accept = 'image/*,application/pdf';  // Allow images and PDF
                } else {
                    labelElement.textContent = 'Upload Image (optional):';
                    fileInput.accept = 'image/*';  // Only images
                }
            }
        }
        
        // Run on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateDocumentLabel();
        });
        
        document.getElementById('leave_type').addEventListener('change', function() {
            // Check if dates are valid and calculate days
            checkDateRange();
            
            // Update document label based on leave type
            updateDocumentLabel();
            
            // Clear file input and preview when changing leave type
            const fileInput = document.getElementById('leave_document');
            const previewDiv = document.getElementById('image_preview');
            if (fileInput) {
                fileInput.value = '';
            }
            if (previewDiv) {
                previewDiv.innerHTML = '';
            }
        });
        
        // Add event listener for file input to show preview
        document.getElementById('leave_document').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const previewDiv = document.getElementById('image_preview');
            
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewDiv.innerHTML = `
                        <div style="border: 1px solid #ddd; padding: 10px; border-radius: 5px; display: inline-block; max-width: 100%;">
                            <p><strong>Preview:</strong></p>
                            <img src="${e.target.result}" style="max-width: 200px; max-height: 200px; display: block; margin-top: 5px;" alt="Preview">
                        </div>
                    `;
                };
                
                reader.readAsDataURL(file);
            } else if (file) {
                // For non-image files (like PDF), show file info
                previewDiv.innerHTML = `
                    <div style="border: 1px solid #ddd; padding: 10px; border-radius: 5px; display: inline-block; max-width: 100%;">
                        <p><strong>Selected file:</strong> ${file.name} (${(file.size / 1024).toFixed(2)} KB)</p>
                    </div>
                `;
            } else {
                previewDiv.innerHTML = '';
            }
        });
        
        // Define leave day limits
        const leaveLimits = {
            'Annual Leave': 16,
            'Medical Leave': 15,
            'Hospitality Leave': 60,
            'Maternity/Paternity Leave': 98,
            'Emergency Leave': 3,
            'Unpaid Leave': 30
        };
        
        // Ensure end date is not before start date
        document.getElementById('start_date').addEventListener('change', function() {
            document.getElementById('end_date').min = this.value;
            
            // Check if dates are valid and calculate days
            checkDateRange();
        });
        
        document.getElementById('end_date').addEventListener('change', function() {
            // Check if dates are valid and calculate days
            checkDateRange();
        });
        
        function checkDateRange() {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            const leaveType = document.getElementById('leave_type').value;
            const submitBtn = document.querySelector('button[type="submit"]');
            
            if (startDate && endDate && leaveType) {
                const start = new Date(startDate);
                const end = new Date(endDate);
                
                if (end < start) {
                    alert('End date must be after start date.');
                    submitBtn.disabled = true;
                } else {
                    // Calculate days difference
                    const timeDiff = end.getTime() - start.getTime();
                    const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;
                    
                    // Check against leave limits
                    if (leaveLimits[leaveType] && daysDiff > leaveLimits[leaveType]) {
                        alert(`Warning: The number of days requested (${daysDiff}) exceeds the limit for ${leaveType} (${leaveLimits[leaveType]} days). Your application may be rejected.`);
                        submitBtn.disabled = false;
                    } else {
                        submitBtn.disabled = false;
                    }
                }
            }
        }
    </script>
</body>
</html>