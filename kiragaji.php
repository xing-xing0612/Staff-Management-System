<?php
session_start();

// Prevent caching of this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'config.php';

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// For admin users, allow viewing all payroll records
$payroll_data = [];
$users_list = [];

if ($role === 'admin') {
    // Get all users
    $users_query = "SELECT id, full_name, position, department FROM users WHERE role = 'employee' ORDER BY full_name";
    $users_result = mysqli_query($connection, $users_query);
    while ($user = mysqli_fetch_assoc($users_result)) {
        $users_list[] = $user;
    }
    
    // Get payroll data for all employees
    $month_filter = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    $user_filter = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    
    $payroll_query = "SELECT p.*, u.full_name, u.position 
                      FROM payroll p 
                      JOIN users u ON p.user_id = u.id 
                      WHERE p.month_year = '$month_filter'";
    
    if ($user_filter > 0) {
        $payroll_query .= " AND p.user_id = $user_filter";
    }
    
    $payroll_query .= " ORDER BY u.full_name";
    
    $payroll_result = mysqli_query($connection, $payroll_query);
    while ($row = mysqli_fetch_assoc($payroll_result)) {
        $payroll_data[] = $row;
    }
} else {
    // For regular users, only show their own payroll
    $month_filter = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    
    $payroll_query = "SELECT p.*, u.full_name, u.position 
                      FROM payroll p 
                      JOIN users u ON p.user_id = u.id 
                      WHERE p.user_id = $user_id AND p.month_year = '$month_filter'";
    
    $payroll_result = mysqli_query($connection, $payroll_query);
    while ($row = mysqli_fetch_assoc($payroll_result)) {
        $payroll_data[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kiragaji (Payroll Management)</title>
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
        .payroll-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .salary-breakdown {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .breakdown-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .breakdown-value {
            font-size: 1.5em;
            font-weight: bold;
            color: #667eea;
        }
        .breakdown-label {
            font-size: 0.9em;
            color: #666;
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
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Back to Dashboard</a>
        
        <h1>Kiragaji (Payroll Management)</h1>
        
        <?php if ($role === 'admin'): ?>
        <div class="filter-form">
            <form method="GET">
                <div class="form-row">
                    <div class="form-group">
                        <label for="month">Select Month:</label>
                        <input type="month" id="month" name="month" value="<?php echo $month_filter; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="user_id">Select Employee (Optional):</label>
                        <select id="user_id" name="user_id">
                            <option value="0">All Employees</option>
                            <?php foreach ($users_list as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo (isset($_GET['user_id']) && $_GET['user_id'] == $user['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn">Filter</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="section">
            <h2>Payroll Summary for <?php echo date('F Y', strtotime($month_filter)); ?></h2>
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Position</th>
                        <th>Basic Salary</th>
                        <th>Allowances</th>
                        <th>Deductions</th>
                        <th>Net Salary</th>
                        <th>Worked Days</th>
                        <th>Leave Days</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($payroll_data) > 0): ?>
                        <?php foreach ($payroll_data as $payroll): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payroll['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($payroll['position']); ?></td>
                                <td>RM <?php echo number_format($payroll['basic_salary'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['allowances'], 2); ?></td>
                                <td>RM <?php echo number_format($payroll['deductions'], 2); ?></td>
                                <td><strong>RM <?php echo number_format($payroll['net_salary'], 2); ?></strong></td>
                                <td><?php echo $payroll['worked_days']; ?></td>
                                <td><?php echo $payroll['total_leave_days']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $payroll['status']; ?>">
                                        <?php echo ucfirst($payroll['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">No payroll records found for the selected criteria.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="filter-form">
            <form method="GET">
                <div class="form-row">
                    <div class="form-group">
                        <label for="month">Select Month:</label>
                        <input type="month" id="month" name="month" value="<?php echo $month_filter; ?>">
                    </div>
                    
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn">Show My Payroll</button>
                    </div>
                </div>
            </form>
        </div>
        
        <?php if (count($payroll_data) > 0): ?>
            <?php foreach ($payroll_data as $payroll): ?>
            <div class="section">
                <h2>Payroll Details for <?php echo date('F Y', strtotime($payroll['month_year'])); ?></h2>
                
                <div class="payroll-card">
                    <h3>Employee Information</h3>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($payroll['full_name']); ?></p>
                    <p><strong>Position:</strong> <?php echo htmlspecialchars($payroll['position']); ?></p>
                    <p><strong>Period:</strong> <?php echo date('F Y', strtotime($payroll['month_year'])); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="status-badge status-<?php echo $payroll['status']; ?>">
                            <?php echo ucfirst($payroll['status']); ?>
                        </span>
                    </p>
                </div>
                
                <h3>Salary Breakdown</h3>
                <div class="salary-breakdown">
                    <div class="breakdown-item">
                        <div class="breakdown-value">RM <?php echo number_format($payroll['basic_salary'], 2); ?></div>
                        <div class="breakdown-label">Basic Salary</div>
                    </div>
                    <div class="breakdown-item">
                        <div class="breakdown-value">RM <?php echo number_format($payroll['allowances'], 2); ?></div>
                        <div class="breakdown-label">Allowances</div>
                    </div>
                    <div class="breakdown-item">
                        <div class="breakdown-value">RM <?php echo number_format($payroll['deductions'], 2); ?></div>
                        <div class="breakdown-label">Deductions</div>
                    </div>
                    <div class="breakdown-item">
                        <div class="breakdown-value"><strong>RM <?php echo number_format($payroll['net_salary'], 2); ?></strong></div>
                        <div class="breakdown-label">Net Salary</div>
                    </div>
                </div>
                
                <h3>Attendance Summary</h3>
                <div class="salary-breakdown">
                    <div class="breakdown-item">
                        <div class="breakdown-value"><?php echo $payroll['worked_days']; ?></div>
                        <div class="breakdown-label">Worked Days</div>
                    </div>
                    <div class="breakdown-item">
                        <div class="breakdown-value"><?php echo $payroll['total_leave_days']; ?></div>
                        <div class="breakdown-label">Leave Days</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
        <div class="section">
            <h2>Payroll Information</h2>
            <p>No payroll records found for <?php echo date('F Y', strtotime($month_filter)); ?>.</p>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>