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
$error = '';

// Handle approve/reject actions
if (isset($_POST['action']) && isset($_POST['leave_id'])) {
    $leave_id = (int)$_POST['leave_id'];
    $action = $_POST['action'];
    $admin_id = $_SESSION['user_id'];
    
    if ($action === 'approve' || $action === 'reject') {
        $new_status = $action === 'approve' ? 'approved' : 'rejected';
        $update_query = "UPDATE leave_applications SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?";
        $stmt = $connection->prepare($update_query);
        $stmt->bind_param("sii", $new_status, $admin_id, $leave_id);
        
        if ($stmt->execute()) {
            $message = ucfirst($action) . " action completed successfully!";
        } else {
            $error = "Error updating leave application: " . $connection->error;
        }
        
        $stmt->close();
    }
}

// Handle bulk delete actions
if (isset($_POST['bulk_delete']) && isset($_POST['selected_leaves']) && is_array($_POST['selected_leaves'])) {
    $selected_leaves = array_map('intval', $_POST['selected_leaves']);
    $placeholders = str_repeat('?,', count($selected_leaves) - 1) . '?';
    
    $delete_query = "DELETE FROM leave_applications WHERE id IN ($placeholders)";
    $stmt = $connection->prepare($delete_query);
    
    if ($stmt) {
        $types = str_repeat('i', count($selected_leaves));
        $stmt->bind_param($types, ...$selected_leaves);
        
        if ($stmt->execute()) {
            $message = count($selected_leaves) . " leave application(s) deleted successfully!";
        } else {
            $error = "Error deleting leave applications: " . $connection->error;
        }
        
        $stmt->close();
    } else {
        $error = "Error preparing delete statement: " . $connection->error;
    }
}

// Handle edit status action
if (isset($_POST['edit_status']) && isset($_POST['leave_id']) && isset($_POST['new_status'])) {
    $leave_id = (int)$_POST['leave_id'];
    $new_status = $_POST['new_status'];
    $admin_id = $_SESSION['user_id'];
    
    if (in_array($new_status, ['pending', 'approved', 'rejected'])) {
        $update_query = "UPDATE leave_applications SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?";
        $stmt = $connection->prepare($update_query);
        $stmt->bind_param("sii", $new_status, $admin_id, $leave_id);
        
        if ($stmt->execute()) {
            $message = "Leave status updated to " . ucfirst($new_status) . " successfully!";
        } else {
            $error = "Error updating leave status: " . $connection->error;
        }
        
        $stmt->close();
    } else {
        $error = "Invalid status selected.";
    }
}

// Get all pending leave applications
$leave_query = "
    SELECT la.*, u.full_name, u.username 
    FROM leave_applications la 
    JOIN users u ON la.user_id = u.id 
    ORDER BY la.applied_at DESC";
$leave_result = mysqli_query($connection, $leave_query);
$leaves = [];
while ($row = mysqli_fetch_assoc($leave_result)) {
    $leaves[] = $row;
}

// Get statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_leaves,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_leaves,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_leaves,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_leaves
    FROM leave_applications";
$stats_result = mysqli_query($connection, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Leave Approval</title>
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
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9em;
        }
        .btn-approve {
            background: #28a745;
            color: white;
        }
        .btn-reject {
            background: #dc3545;
            color: white;
        }
        .btn-default {
            background: #6c757d;
            color: white;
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
        .leave-detail {
            background: #f9f9f9;
            padding: 10px;
            border-radius: 5px;
            margin-top: 5px;
            font-style: italic;
            font-size: 0.9em;
        }
        .bulk-actions {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        .bulk-actions h3 {
            margin-top: 0;
            color: #495057;
        }
        .checkbox-cell {
            text-align: center;
            width: 40px;
        }
        .status-select {
            padding: 3px 8px;
            border-radius: 3px;
            border: 1px solid #ddd;
            font-size: 0.9em;
        }
        .edit-btn {
            background: #ffc107;
            color: #212529;
            border: none;
            padding: 4px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 0.8em;
        }
        .edit-btn:hover {
            background: #e0a800;
        }
        .delete-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 0.8em;
        }
        .delete-btn:hover {
            background: #c82333;
        }
        .select-all-container {
            margin-bottom: 10px;
        }
        .select-all-container label {
            font-weight: bold;
            color: #495057;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Back to Dashboard</a>
        
        <h1>Admin Leave Approval Center</h1>
        
        <?php if (!empty($message)): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Get leave type statistics -->
        <?php
        $type_stats_query = "
            SELECT 
                leave_type,
                COUNT(*) as count
            FROM leave_applications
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
                <input type="text" id="searchInput" placeholder="Search leave applications by type, employee name, reason, or status..." style="width: 100%; padding: 10px; padding-left: 35px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px;">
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
            <h2>All Leave Applications</h2>
            
            <form method="POST" id="bulkForm">
            <div class="bulk-actions">
                <h3>Bulk Actions</h3>
                <div class="select-all-container">
                    <label>
                        <input type="checkbox" id="selectAll"> Select All
                    </label>
                </div>
                <button type="submit" name="bulk_delete" class="delete-btn" onclick="return confirm('Are you sure you want to delete selected leave applications?');">Delete Selected</button>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th class="checkbox-cell">Select</th>
                        <th>Employee</th>
                        <th>Leave Type</th>
                        <th>Duration Type</th>
                        <th>Date Range</th>
                        <th>Days</th>
                        <th>Reason</th>
                        <th>Document</th>
                        <th>Applied At</th>
                        <th>Status</th>
                        <th>Approved By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($leaves) > 0): ?>
                        <?php foreach ($leaves as $leave): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected_leaves[]" value="<?php echo $leave['id']; ?>" class="leave-checkbox">
                                </td>
                                <td><?php echo htmlspecialchars($leave['full_name']); ?></td>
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
                                    <?php 
                                    // Check if leave_document field exists in the result set
                                    if (isset($leave['leave_document']) && $leave['leave_document']): ?>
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
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                        <select name="new_status" class="status-select">
                                            <option value="pending" <?php echo $leave['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="approved" <?php echo $leave['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                            <option value="rejected" <?php echo $leave['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                        </select>
                                        <button type="submit" name="edit_status" class="edit-btn">Update</button>
                                    </form>
                                </td>
                                <td>
                                    <?php if ($leave['approved_by']): ?>
                                        <?php 
                                        $approver_query = "SELECT full_name FROM users WHERE id = " . $leave['approved_by'];
                                        $approver_result = mysqli_query($connection, $approver_query);
                                        $approver = mysqli_fetch_assoc($approver_result);
                                        echo htmlspecialchars($approver['full_name']);
                                        ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($leave['status'] === 'pending'): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to approve this leave?');">
                                            <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-approve">Approve</button>
                                        </form>
                                        
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to reject this leave?');">
                                            <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-reject">Reject</button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-default" disabled>Processed</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">No leave applications found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
        // Handle select all functionality
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.leave-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // Handle individual checkbox changes
        document.querySelectorAll('.leave-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allCheckboxes = document.querySelectorAll('.leave-checkbox');
                const selectAll = document.getElementById('selectAll');
                const allChecked = Array.from(allCheckboxes).every(cb => cb.checked);
                const someChecked = Array.from(allCheckboxes).some(cb => cb.checked);
                
                selectAll.checked = allChecked;
                selectAll.indeterminate = someChecked && !allChecked;
            });
        });
        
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
</body>
</html>