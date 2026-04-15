<?php
require_once 'config.php';

echo "<h2>Checking Upload Issue</h2>\n";

// Check if uploads/leave_documents directory exists
if (!is_dir('uploads/leave_documents')) {
    echo "<p style='color:red;'>❌ uploads/leave_documents directory does not exist!</p>\n";
    // Create it
    mkdir('uploads/leave_documents', 0777, true);
    echo "<p>✅ Created uploads/leave_documents directory</p>\n";
} else {
    echo "<p>✅ uploads/leave_documents directory exists</p>\n";
}

// Check files in the directory
$files = array_diff(scandir('uploads/leave_documents'), array('.', '..'));
echo "<p>Files in uploads/leave_documents: " . count($files) . "</p>\n";
foreach ($files as $file) {
    $filepath = 'uploads/leave_documents/' . $file;
    $size = filesize($filepath);
    $modified = date('Y-m-d H:i:s', filemtime($filepath));
    echo "- $file (Size: " . number_format($size) . " bytes, Modified: $modified)<br>\n";
}

// Check database structure
echo "<h3>Database Structure Check</h3>\n";
$tableCheckQuery = "SHOW COLUMNS FROM leave_applications LIKE 'leave_document'";
$result = mysqli_query($connection, $tableCheckQuery);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<p>✅ leave_document column exists in leave_applications table</p>\n";
} else {
    echo "<p style='color:red;'>❌ leave_document column does not exist in leave_applications table!</p>\n";
    // Try to create the column
    $alterSql = "ALTER TABLE leave_applications ADD COLUMN leave_document VARCHAR(255) DEFAULT NULL";
    if (mysqli_query($connection, $alterSql)) {
        echo "<p>✅ Added leave_document column to leave_applications table</p>\n";
    } else {
        echo "<p style='color:red;'>❌ Error adding leave_document column: " . mysqli_error($connection) . "</p>\n";
    }
}

// Check recent leave applications
echo "<h3>Recent Leave Applications</h3>\n";
$query = "SELECT id, user_id, leave_type, start_date, end_date, reason, leave_document, status, applied_at FROM leave_applications ORDER BY applied_at DESC LIMIT 10";
$result = mysqli_query($connection, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>\n";
    echo "<tr><th>ID</th><th>User ID</th><th>Type</th><th>Start-End</th><th>Reason</th><th>Photo Path</th><th>Status</th><th>Applied At</th></tr>\n";
    
    while ($row = mysqli_fetch_assoc($result)) {
        $photo_path = $row['leave_document'] ? $row['leave_document'] : '<em style="color: red;">NULL/Empty</em>';
        echo "<tr>\n";
        echo "  <td>{$row['id']}</td>\n";
        echo "  <td>{$row['user_id']}</td>\n";
        echo "  <td>{$row['leave_type']}</td>\n";
        echo "  <td>{$row['start_date']} to {$row['end_date']}</td>\n";
        echo "  <td>" . substr(htmlspecialchars($row['reason']), 0, 20) . (strlen($row['reason']) > 20 ? '...' : '') . "</td>\n";
        echo "  <td>$photo_path</td>\n";
        echo "  <td>{$row['status']}</td>\n";
        echo "  <td>{$row['applied_at']}</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
} else {
    echo "<p>No leave applications found in the database.</p>\n";
}

mysqli_close($connection);
?>