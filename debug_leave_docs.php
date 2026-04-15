<?php
require_once 'config.php';

echo "Leave Applications Debug Info:\n";
echo "================================\n";

// Query to get leave applications with document info
$query = "SELECT id, user_id, leave_type, start_date, end_date, reason, leave_document, status, applied_at FROM leave_applications ORDER BY applied_at DESC LIMIT 10";
$result = mysqli_query($connection, $query);

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo "ID: " . $row['id'] . "\n";
        echo "User ID: " . $row['user_id'] . "\n";
        echo "Type: " . $row['leave_type'] . "\n";
        echo "Dates: " . $row['start_date'] . " to " . $row['end_date'] . "\n";
        echo "Reason: " . substr($row['reason'], 0, 50) . (strlen($row['reason']) > 50 ? '...' : '') . "\n";
        echo "Document: " . ($row['leave_document'] ? $row['leave_document'] : 'NULL/Empty') . "\n";
        echo "Status: " . $row['status'] . "\n";
        echo "Applied At: " . $row['applied_at'] . "\n";
        echo "---\n";
    }
} else {
    echo "No leave applications found in the database.\n";
}

echo "\nFiles in uploads directory:\n";
echo "===========================\n";

if (is_dir('uploads')) {
    $files = array_diff(scandir('uploads'), array('.', '..'));
    foreach ($files as $file) {
        $file_path = 'uploads/' . $file;
        $size = filesize($file_path);
        $modified = date('Y-m-d H:i:s', filemtime($file_path));
        echo "- $file (Size: " . number_format($size) . " bytes, Modified: $modified)\n";
    }
} else {
    echo "Uploads directory does not exist.\n";
}

mysqli_close($connection);
?>