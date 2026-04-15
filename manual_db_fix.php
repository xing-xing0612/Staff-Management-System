<?php
require_once 'config.php';

echo "<h2>Manual Database Fix for Leave Photos</h2>\n";

// Add leave_document column to leave_applications table if it doesn't exist
$alter_sql = "ALTER TABLE leave_applications ADD COLUMN IF NOT EXISTS leave_document VARCHAR(255) DEFAULT NULL";

if ($connection->query($alter_sql) === TRUE) {
    echo "<p style='color:green;'>✅ Success: Leave document column added successfully or already existed</p>\n";
} else {
    echo "<p style='color:red;'>❌ Error adding leave document column: " . $connection->error . "</p>\n";
}

// Also make sure the directory exists
$upload_dir = 'uploads/leave_documents/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    echo "<p style='color:green;'>✅ Created directory: " . $upload_dir . "</p>\n";
} else {
    echo "<p>✅ Directory already exists: " . $upload_dir . "</p>\n";
}

echo "<h3>Verification:</h3>\n";

// Check if the column exists now
$check_sql = "SHOW COLUMNS FROM leave_applications LIKE 'leave_document'";
$result = $connection->query($check_sql);

if ($result && $result->num_rows > 0) {
    echo "<p style='color:green;'>✅ Column 'leave_document' exists in 'leave_applications' table</p>\n";
    
    // Show the column definition
    $row = $result->fetch_assoc();
    echo "<p>Column details: " . $row['Field'] . " (" . $row['Type'] . ") " . $row['Null'] . " " . $row['Key'] . "</p>\n";
} else {
    echo "<p style='color:red;'>❌ Column 'leave_document' does NOT exist in 'leave_applications' table</p>\n";
}

// Show recent leave applications
echo "<h3>Recent Leave Applications (to verify data):</h3>\n";
$query = "SELECT id, user_id, leave_type, start_date, end_date, reason, leave_document, status, applied_at FROM leave_applications ORDER BY applied_at DESC LIMIT 5";
$result = $connection->query($query);

if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>\n";
    echo "<tr><th>ID</th><th>User ID</th><th>Type</th><th>Start-End</th><th>Reason</th><th>Photo Path</th><th>Status</th></tr>\n";
    
    while ($row = $result->fetch_assoc()) {
        $photo_path = $row['leave_document'] ? $row['leave_document'] : '<em style="color: red;">NULL/Empty</em>';
        echo "<tr>\n";
        echo "  <td>{$row['id']}</td>\n";
        echo "  <td>{$row['user_id']}</td>\n";
        echo "  <td>{$row['leave_type']}</td>\n";
        echo "  <td>{$row['start_date']} to {$row['end_date']}</td>\n";
        echo "  <td>" . substr(htmlspecialchars($row['reason']), 0, 20) . (strlen($row['reason']) > 20 ? '...' : '') . "</td>\n";
        echo "  <td>$photo_path</td>\n";
        echo "  <td>{$row['status']}</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
} else {
    echo "<p>No leave applications found in the database.</p>\n";
}

echo "<h3>Files in uploads/leave_documents directory:</h3>\n";
if (is_dir($upload_dir)) {
    $files = array_diff(scandir($upload_dir), array('.', '..'));
    if (count($files) > 0) {
        echo "<ul>\n";
        foreach ($files as $file) {
            $filepath = $upload_dir . $file;
            $size = filesize($filepath);
            $modified = date('Y-m-d H:i:s', filemtime($filepath));
            echo "<li>$file (Size: " . number_format($size) . " bytes, Modified: $modified)</li>\n";
        }
        echo "</ul>\n";
    } else {
        echo "<p>No files in uploads/leave_documents directory.</p>\n";
    }
} else {
    echo "<p>Directory does not exist.</p>\n";
}

$connection->close();

echo "<h3>Fix complete! Now try submitting a new leave application with a photo.</h3>\n";
?>