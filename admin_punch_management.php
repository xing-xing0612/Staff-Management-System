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

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_record'])) {
        $record_id = intval($_POST['record_id']);
        
        $stmt = $connection->prepare("DELETE FROM attendance WHERE id = ?");
        $stmt->bind_param("i", $record_id);
        
        if ($stmt->execute()) {
            $message = "Punch record deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Deletion failed: " . $connection->error;
            $message_type = "error";
        }
        $stmt->close();
    }
    
    if (isset($_POST['update_record'])) {
        $record_id = intval($_POST['record_id']);
        $clock_in = $_POST['clock_in_time'] ?: null;
        $clock_out = $_POST['clock_out_time'] ?: null;
        $status = $_POST['status'];
        
        // Handle clock in photo upload
        $clock_in_photo = null;
        if (isset($_FILES['clock_in_photo']) && $_FILES['clock_in_photo']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['clock_in_photo']['name'];
            $filetype = pathinfo($filename, PATHINFO_EXTENSION);
            
            if (in_array(strtolower($filetype), $allowed)) {
                $new_filename = 'in_' . $record_id . '_' . time() . '.' . $filetype;
                $target_dir = 'uploads/punch_photos/';
                
                // Create directory if it doesn't exist
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['clock_in_photo']['tmp_name'], $target_file)) {
                    $clock_in_photo = $target_file;
                }
            }
        }
        
        // Handle clock out photo upload
        $clock_out_photo = null;
        if (isset($_FILES['clock_out_photo']) && $_FILES['clock_out_photo']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['clock_out_photo']['name'];
            $filetype = pathinfo($filename, PATHINFO_EXTENSION);
            
            if (in_array(strtolower($filetype), $allowed)) {
                $new_filename = 'out_' . $record_id . '_' . time() . '.' . $filetype;
                $target_dir = 'uploads/punch_photos/';
                
                // Create directory if it doesn't exist
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['clock_out_photo']['tmp_name'], $target_file)) {
                    $clock_out_photo = $target_file;
                }
            }
        }
        
        // Prepare SQL query based on whether photos were uploaded
        if ($clock_in_photo && $clock_out_photo) {
            $stmt = $connection->prepare("UPDATE attendance SET clock_in_time = ?, clock_out_time = ?, clock_in_photo = ?, clock_out_photo = ?, status = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $clock_in, $clock_out, $clock_in_photo, $clock_out_photo, $status, $record_id);
        } elseif ($clock_in_photo) {
            $stmt = $connection->prepare("UPDATE attendance SET clock_in_time = ?, clock_out_time = ?, clock_in_photo = ?, status = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $clock_in, $clock_out, $clock_in_photo, $status, $record_id);
        } elseif ($clock_out_photo) {
            $stmt = $connection->prepare("UPDATE attendance SET clock_in_time = ?, clock_out_time = ?, clock_out_photo = ?, status = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $clock_in, $clock_out, $clock_out_photo, $status, $record_id);
        } else {
            $stmt = $connection->prepare("UPDATE attendance SET clock_in_time = ?, clock_out_time = ?, status = ? WHERE id = ?");
            $stmt->bind_param("sssi", $clock_in, $clock_out, $status, $record_id);
        }
        
        if ($stmt->execute()) {
            $message = "Punch record updated successfully!";
            $message_type = "success";
        } else {
            $message = "Update failed: " . $connection->error;
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Get all attendance records with user information
$query = "SELECT a.id, a.user_id, a.date, a.clock_in_time, a.clock_in_photo, a.clock_out_time, a.clock_out_photo, a.status, u.full_name, u.username 
          FROM attendance a 
          JOIN users u ON a.user_id = u.id 
          ORDER BY a.date DESC, a.clock_in_time DESC";

$result = $connection->query($query);
$records = [];
while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}

// Get statistics
$total_records = count($records);
$present_count = count(array_filter($records, function($r) { return $r['status'] === 'present'; }));
$absent_count = count(array_filter($records, function($r) { return $r['status'] === 'absent'; }));
$late_count = count(array_filter($records, function($r) { return $r['status'] === 'late'; }));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punch Record Management - Admin Panel</title>
    <link rel="stylesheet" href="assets/styles/admin-styles.css">
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Punch Record Management System</h1>
            <p>Admins can view, edit, and delete all employee punch records</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_records; ?></div>
                <div class="stat-label">Total Records</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $present_count; ?></div>
                <div class="stat-label">Present</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $late_count; ?></div>
                <div class="stat-label">Late</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $absent_count; ?></div>
                <div class="stat-label">Absent</div>
            </div>
        </div>
        
        <div class="controls">
            <input type="text" class="search-box" placeholder="Search employee name or username..." id="searchInput">
            <select class="filter-select" id="statusFilter">
                <option value="">All Status</option>
                <option value="present">Present</option>
                <option value="late">Late</option>
                <option value="absent">Absent</option>
            </select>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Employee Name</th>
                        <th>Username</th>
                        <th>Date</th>
                        <th>Clock In</th>
                        <th>In Photo</th>
                        <th>Clock Out</th>
                        <th>Out Photo</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="attendanceTable">
                    <?php foreach ($records as $record): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($record['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($record['username']); ?></td>
                        <td><?php echo $record['date']; ?></td>
                        <td><?php echo $record['clock_in_time'] ? substr($record['clock_in_time'], 0, 5) : '-'; ?></td>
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
                        <td><?php echo $record['clock_out_time'] ? substr($record['clock_out_time'], 0, 5) : '-'; ?></td>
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
                            <span class="status-badge status-<?php echo $record['status']; ?>">
                                <?php 
                                switch($record['status']) {
                                    case 'present': echo 'Present'; break;
                                    case 'late': echo 'Late'; break;
                                    case 'absent': echo 'Absent'; break;
                                    default: echo ucfirst($record['status']);
                                }
                                ?>
                            </span>
                        </td>
                        <td>
                            <button class="action-btn edit-btn" onclick="openEditModal(<?php echo $record['id']; ?>, '<?php echo $record['date']; ?>', '<?php echo $record['clock_in_time']; ?>', '<?php echo $record['clock_out_time']; ?>', '<?php echo $record['status']; ?>', '<?php echo $record['clock_in_photo']; ?>', '<?php echo $record['clock_out_photo']; ?>')">Edit</button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                                <button type="submit" name="delete_record" class="action-btn delete-btn">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="nav-links">
            <a href="index.php">Back to Dashboard</a>
            <a href="admin_leave_approval.php">Leave Approval</a>
            <a href="admin_payroll_management.php">Payroll Management</a>
            <a href="manage_users.php">User Management</a>
        </div>
    </div>
    
    <!-- Photo Modal -->
    <div id="photoModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.9);">
        <div style="position: relative; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
            <span onclick="closePhotoModal()" style="position: absolute; top: 20px; right: 30px; color: white; font-size: 40px; font-weight: bold; cursor: pointer; z-index: 1001;">&times;</span>
            <img id="modalImage" style="max-width: 95%; max-height: 90vh; object-fit: contain;" src="">
        </div>
    </div>
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit Punch Record</h2>
            <form method="POST" id="editForm" enctype="multipart/form-data">
                <input type="hidden" name="record_id" id="editRecordId">
                
                <div class="form-group">
                    <label>Date:</label>
                    <input type="date" id="editDate" readonly>
                </div>
                
                <div class="form-group">
                    <label>Clock In Time:</label>
                    <input type="time" name="clock_in_time" id="editClockIn">
                </div>
                
                <div class="form-group">
                    <label>Upload In Photo:</label>
                    <input type="file" name="clock_in_photo" accept="image/*">
                    <div id="currentInPhoto"></div>
                </div>
                
                <div class="form-group">
                    <label>Clock Out Time:</label>
                    <input type="time" name="clock_out_time" id="editClockOut">
                </div>
                
                <div class="form-group">
                    <label>Upload Out Photo:</label>
                    <input type="file" name="clock_out_photo" accept="image/*">
                    <div id="currentOutPhoto"></div>
                </div>
                
                <div class="form-group">
                    <label>Status:</label>
                    <select name="status" id="editStatus">
                        <option value="present">Present</option>
                        <option value="late">Late</option>
                        <option value="absent">Absent</option>
                    </select>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" name="update_record" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#attendanceTable tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
        
        // Filter by status
        document.getElementById('statusFilter').addEventListener('change', function() {
            const status = this.value;
            const rows = document.querySelectorAll('#attendanceTable tr');
            
            rows.forEach(row => {
                if (status === '') {
                    row.style.display = '';
                } else {
                    const statusCell = row.cells[5];
                    const statusText = statusCell.textContent.trim();
                    const statusMap = {
                        'Present': 'present',
                        'Late': 'late', 
                        'Absent': 'absent'
                    };
                    row.style.display = statusMap[statusText] === status ? '' : 'none';
                }
            });
        });
        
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
        
        // Modal functions
        function openEditModal(id, date, clockIn, clockOut, status, inPhoto, outPhoto) {
            document.getElementById('editRecordId').value = id;
            document.getElementById('editDate').value = date;
            document.getElementById('editClockIn').value = clockIn || '';
            document.getElementById('editClockOut').value = clockOut || '';
            document.getElementById('editStatus').value = status;
            
            // Show current photos if they exist
            const inPhotoDiv = document.getElementById('currentInPhoto');
            const outPhotoDiv = document.getElementById('currentOutPhoto');
            
            if (inPhoto) {
                inPhotoDiv.innerHTML = '<p>Current In Photo:</p><img src="' + inPhoto + '" style="max-width: 150px; max-height: 150px; object-fit: cover; border-radius: 8px; margin: 5px; cursor: pointer;" onclick="openPhotoModal(\'' + inPhoto + '\')">';
            } else {
                inPhotoDiv.innerHTML = '<p>No In Photo uploaded</p>';
            }
            
            if (outPhoto) {
                outPhotoDiv.innerHTML = '<p>Current Out Photo:</p><img src="' + outPhoto + '" style="max-width: 150px; max-height: 150px; object-fit: cover; border-radius: 8px; margin: 5px; cursor: pointer;" onclick="openPhotoModal(\'' + outPhoto + '\')">';
            } else {
                outPhotoDiv.innerHTML = '<p>No Out Photo uploaded</p>';
            }
            
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>