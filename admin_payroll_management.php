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

// Handle payroll form submission
if (isset($_POST['submit_payroll']) || isset($_POST['update_payroll'])) {
    $user_id = (int)$_POST['user_id'];
    $month_year = $_POST['month_year'];
    $basic_salary = floatval($_POST['basic_salary']);
    $allowances = floatval($_POST['allowances']);
    $commission = floatval($_POST['commission']);
    $deductions = floatval($_POST['deductions']);
    $worked_days = (int)$_POST['worked_days'];
    $total_leave_days = (int)$_POST['total_leave_days'];
    $status = $_POST['status'];
    $payroll_id = isset($_POST['payroll_id']) ? (int)$_POST['payroll_id'] : 0;
    
    // Calculate net salary
    $net_salary = $basic_salary + $allowances + $commission - $deductions;
    
    if (isset($_POST['update_payroll']) && $payroll_id > 0) {
        // Update existing record by ID
        $update_query = "UPDATE payroll SET user_id = ?, month_year = ?, basic_salary = ?, allowances = ?, commission = ?, deductions = ?, net_salary = ?, worked_days = ?, total_leave_days = ?, status = ?, processed_at = NOW() WHERE id = ?";
        $update_stmt = $connection->prepare($update_query);
        $update_stmt->bind_param("isddddiiiis", $user_id, $month_year, $basic_salary, $allowances, $commission, $deductions, $net_salary, $worked_days, $total_leave_days, $status, $payroll_id);
        
        if ($update_stmt->execute()) {
            $message = "Payroll record updated successfully!";
        } else {
            $error = "Error updating payroll record: " . $connection->error;
        }
        $update_stmt->close();
    } else {
        // Check if payroll record already exists for this user and month
        $check_query = "SELECT id FROM payroll WHERE user_id = ? AND month_year = ?";
        $check_stmt = $connection->prepare($check_query);
        $check_stmt->bind_param("is", $user_id, $month_year);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing record
            $existing_record = $check_result->fetch_assoc();
            $update_query = "UPDATE payroll SET basic_salary = ?, allowances = ?, commission = ?, deductions = ?, net_salary = ?, worked_days = ?, total_leave_days = ?, status = ?, processed_at = NOW() WHERE id = ?";
            $update_stmt = $connection->prepare($update_query);
            $update_stmt->bind_param("dddddiisi", $basic_salary, $allowances, $commission, $deductions, $net_salary, $worked_days, $total_leave_days, $status, $existing_record['id']);
            
            if ($update_stmt->execute()) {
                $message = "Payroll record updated successfully!";
            } else {
                $error = "Error updating payroll record: " . $connection->error;
            }
            $update_stmt->close();
        } else {
            // Insert new record
            $insert_query = "INSERT INTO payroll (user_id, month_year, basic_salary, allowances, commission, deductions, net_salary, worked_days, total_leave_days, status, processed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $insert_stmt = $connection->prepare($insert_query);
            $insert_stmt->bind_param("isddddiiis", $user_id, $month_year, $basic_salary, $allowances, $commission, $deductions, $net_salary, $worked_days, $total_leave_days, $status);
            
            if ($insert_stmt->execute()) {
                $message = "Payroll record added successfully!";
            } else {
                $error = "Error adding payroll record: " . $connection->error;
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}

// Handle edit request
$edit_payroll = null;
if (isset($_GET['edit']) && (int)$_GET['edit'] > 0) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM payroll WHERE id = ?";
    $edit_stmt = $connection->prepare($edit_query);
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    
    if ($edit_result->num_rows > 0) {
        $edit_payroll = $edit_result->fetch_assoc();
    }
    $edit_stmt->close();
}

// Handle delete request
if (isset($_POST['delete_payroll']) && (int)$_POST['delete_payroll'] > 0) {
    $delete_id = (int)$_POST['delete_payroll'];
    $delete_query = "DELETE FROM payroll WHERE id = ?";
    $delete_stmt = $connection->prepare($delete_query);
    $delete_stmt->bind_param("i", $delete_id);
    
    if ($delete_stmt->execute()) {
        $message = "Payroll record deleted successfully!";
    } else {
        $error = "Error deleting payroll record: " . $connection->error;
    }
    $delete_stmt->close();
}

// Get all employees
$users_query = "SELECT id, full_name, position, department FROM users WHERE role = 'employee' ORDER BY full_name";
$users_result = mysqli_query($connection, $users_query);
$users = [];
while ($row = mysqli_fetch_assoc($users_result)) {
    $users[] = $row;
}

// Get all payroll records
$payroll_query = "SELECT p.*, u.full_name, u.position FROM payroll p JOIN users u ON p.user_id = u.id ORDER BY p.month_year DESC, u.full_name";
$payroll_result = mysqli_query($connection, $payroll_query);
$payroll_records = [];
while ($row = mysqli_fetch_assoc($payroll_result)) {
    $payroll_records[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Payroll Management</title>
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
        .form-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .form-group {
            margin-bottom: 15px;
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
        .salary-breakdown {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .breakdown-item {
            text-align: center;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 4px;
            font-size: 0.9em;
        }
        .breakdown-value {
            font-size: 1.1em;
            font-weight: bold;
            color: #667eea;
        }
        .breakdown-label {
            color: #666;
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Back to Dashboard</a>
        
        <h1>Admin Payroll Management</h1>
        
        <?php if (!empty($message)): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="form-section">
            <h2><?php echo $edit_payroll ? 'Edit Payroll Record' : 'Add Payroll Record'; ?></h2>
            <form method="POST">
                <?php if ($edit_payroll): ?>
                    <input type="hidden" name="payroll_id" value="<?php echo $edit_payroll['id']; ?>">
                <?php endif; ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="user_id">Employee *</label>
                        <select id="user_id" name="user_id" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo ($edit_payroll && $edit_payroll['user_id'] == $user['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($user['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="month_year">Month/Year *</label>
                        <input type="month" id="month_year" name="month_year" required value="<?php echo $edit_payroll ? $edit_payroll['month_year'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="basic_salary">Basic Salary (RM) *</label>
                        <input type="number" id="basic_salary" name="basic_salary" step="0.01" min="0" required value="<?php echo $edit_payroll ? $edit_payroll['basic_salary'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="allowances">Allowances (RM)</label>
                        <input type="number" id="allowances" name="allowances" step="0.01" min="0" value="<?php echo $edit_payroll ? $edit_payroll['allowances'] : '0'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="commission">Commission (RM)</label>
                        <input type="number" id="commission" name="commission" step="0.01" min="0" value="<?php echo $edit_payroll ? $edit_payroll['commission'] : '0'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="deductions">Deductions (RM)</label>
                        <input type="number" id="deductions" name="deductions" step="0.01" min="0" value="<?php echo $edit_payroll ? $edit_payroll['deductions'] : '0'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="worked_days">Worked Days</label>
                        <input type="number" id="worked_days" name="worked_days" min="0" value="<?php echo $edit_payroll ? $edit_payroll['worked_days'] : '0'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="total_leave_days">Leave Days</label>
                        <input type="number" id="total_leave_days" name="total_leave_days" min="0" value="<?php echo $edit_payroll ? $edit_payroll['total_leave_days'] : '0'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="draft" <?php echo ($edit_payroll && $edit_payroll['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                            <option value="processed" <?php echo ($edit_payroll && $edit_payroll['status'] == 'processed') ? 'selected' : ''; ?>>Processed</option>
                            <option value="paid" <?php echo ($edit_payroll && $edit_payroll['status'] == 'paid') ? 'selected' : ''; ?>>Paid</option>
                        </select>
                    </div>
                </div>
                
                <?php if ($edit_payroll): ?>
                    <button type="submit" name="update_payroll" class="btn" style="background: #28a745;">Update Payroll Record</button>
                    <a href="admin_payroll_management.php" class="btn" style="background: #6c757d; text-decoration: none; display: inline-block; margin-left: 10px;">Cancel</a>
                <?php else: ?>
                    <button type="submit" name="submit_payroll" class="btn">Save Payroll Record</button>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="section">
            <h2>All Payroll Records</h2>
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Month</th>
                        <th>Basic Salary</th>
                        <th>Allowances</th>
                        <th>Commission</th>
                        <th>Deductions</th>
                        <th>Net Salary</th>
                        <th>Worked Days</th>
                        <th>Leave Days</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($payroll_records) > 0): ?>
                        <?php foreach ($payroll_records as $payroll): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payroll['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($payroll['month_year']); ?></td>
                                <td>RM <?php echo number_format($payroll['basic_salary'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['allowances'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['commission'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['deductions'], 2); ?></td>
                                <td><strong>RM <?php echo number_format($payroll['net_salary'], 2); ?></strong></td>
                                <td><?php echo $payroll['worked_days']; ?></td>
                                <td><?php echo $payroll['total_leave_days']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $payroll['status']; ?>">
                                        <?php echo ucfirst($payroll['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?edit=<?php echo $payroll['id']; ?>" class="btn" style="padding: 5px 10px; font-size: 0.8em; background: #ffc107; color: #212529;">Edit</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this payroll record?');">
                                        <input type="hidden" name="delete_payroll" value="<?php echo $payroll['id']; ?>">
                                        <button type="submit" class="btn" style="padding: 5px 10px; font-size: 0.8em; background: #dc3545; color: white; border: none; cursor: pointer;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11">No payroll records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>