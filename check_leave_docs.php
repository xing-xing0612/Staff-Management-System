<?php
/**
 * Script to check leave document entries in the database
 */

require_once 'config.php';

echo "<h2>Checking Leave Document Entries</h2>\n";

// Query to get leave applications with document info
$query = "SELECT id, user_id, leave_type, start_date, end_date, reason, leave_document, status, applied_at FROM leave_applications ORDER BY applied_at DESC LIMIT 10";
$result = mysqli_query($connection, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
    echo "<tr><th>ID</th><th>User ID</th><th>Type</th><th>Dates</th><th>Reason</th><th>Document</th><th>Status</th><th>Applied At</th></tr>\n";
    
    while ($row = mysqli_fetch_assoc($result)) {
        $doc_display = $row['leave_document'] ? $row['leave_document'] : '<em>No Document</em>';
        $status_class = $row['status'] == 'approved' ? 'style="background-color:#d4edda"' : 
                       ($row['status'] == 'rejected' ? 'style="background-color:#f8d7da"' : 'style="background-color:#fff3cd"');
        
        echo "<tr>\n";
        echo "  <td>{$row['id']}</td>\n";
        echo "  <td>{$row['user_id']}</td>\n";
        echo "  <td>{$row['leave_type']}</td>\n";
        echo "  <td>{$row['start_date']} to {$row['end_date']}</td>\n";
        echo "  <td>" . substr(htmlspecialchars($row['reason']), 0, 30) . (strlen($row['reason']) > 30 ? '...' : '') . "</td>\n";
        echo "  <td>$doc_display</td>\n";
        echo "  <td {$status_class}>{$row['status']}</td>\n";
        echo "  <td>{$row['applied_at']}</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
} else {
    echo "<p>No leave applications found in the database.</p>\n";
}

// Check if uploads directory exists
echo "<h3>Uploads Directory Status</h3>\n";
if (is_dir('uploads')) {
    echo "<p>✓ uploads directory exists</p>\n";
    
    // Count files in uploads
    $files = array_diff(scandir('uploads'), array('.', '..'));
    echo "<p>Files in uploads directory: " . count($files) . "</p>\n";
    
    if (count($files) > 0) {
        echo "<ul>\n";
        foreach ($files as $file) {
            $file_path = 'uploads/' . $file;
            $size = filesize($file_path);
            echo "<li>{$file} (" . number_format($size) . " bytes)</li>\n";
        }
        echo "</ul>\n";
    }
} else {
    echo "<p>✗ uploads directory does not exist</p>\n";
}

mysqli_close($connection);
?>