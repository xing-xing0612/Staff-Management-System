<?php
session_start();
require_once 'config.php';

echo "<h2>Upload Debug Information</h2>\n";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color:red;'>❌ User is not logged in. Please log in first.</p>\n";
    echo "<p><a href='login.php'>Go to Login Page</a></p>\n";
    exit;
}

echo "<p>✅ User is logged in (ID: {$_SESSION['user_id']})</p>\n";

// Check directory permissions
$uploadsDir = 'uploads';
$leaveDocsDir = 'uploads/leave_documents';

if (!file_exists($uploadsDir)) {
    mkdir($uploadsDir, 0777, true);
    echo "<p>✅ Created uploads directory</p>\n";
} else {
    echo "<p>✅ uploads directory exists</p>\n";
}

if (!file_exists($leaveDocsDir)) {
    mkdir($leaveDocsDir, 0777, true);
    echo "<p>✅ Created uploads/leave_documents directory</p>\n";
} else {
    echo "<p>✅ uploads/leave_documents directory exists</p>\n";
}

echo "<p>uploads/ directory writable: " . (is_writable($uploadsDir) ? 'Yes' : 'No') . "</p>\n";
echo "<p>uploads/leave_documents/ directory writable: " . (is_writable($leaveDocsDir) ? 'Yes' : 'No') . "</p>\n";

// Check database structure
echo "<h3>Database Check:</h3>\n";
$checkSql = "SHOW COLUMNS FROM leave_applications LIKE 'leave_document'";
$result = $connection->query($checkSql);

if ($result && $result->num_rows > 0) {
    echo "<p>✅ leave_document column exists in leave_applications table</p>\n";
} else {
    echo "<p style='color:red;'>❌ leave_document column does NOT exist in leave_applications table</p>\n";
    // Try to create it
    $alterSql = "ALTER TABLE leave_applications ADD COLUMN IF NOT EXISTS leave_document VARCHAR(255) DEFAULT NULL";
    if ($connection->query($alterSql)) {
        echo "<p>✅ Attempted to add leave_document column</p>\n";
    } else {
        echo "<p style='color:red;'>❌ Failed to add leave_document column: " . $connection->error . "</p>\n";
    }
}

// Show recent leave applications
echo "<h3>Recent Leave Applications:</h3>\n";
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

// Show files in uploads/leave_documents
echo "<h3>Files in uploads/leave_documents directory:</h3>\n";
if (is_dir($leaveDocsDir)) {
    $files = array_diff(scandir($leaveDocsDir), array('.', '..'));
    if (count($files) > 0) {
        echo "<ul>\n";
        foreach ($files as $file) {
            $filepath = $leaveDocsDir . '/' . $file;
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

echo "<h3>PHP Upload Settings:</h3>\n";
echo "<ul>\n";
echo "<li><strong>file_uploads:</strong> " . (ini_get('file_uploads') ? 'Enabled' : 'Disabled') . "</li>\n";
echo "<li><strong>upload_max_filesize:</strong> " . ini_get('upload_max_filesize') . "</li>\n";
echo "<li><strong>post_max_size:</strong> " . ini_get('post_max_size') . "</li>\n";
echo "</ul>\n";

echo "<h3>Test Form for Photo Upload:</h3>\n";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h4>Post Data Received:</h4>\n";
    echo "<pre>\n";
    echo "POST data:\n";
    print_r($_POST);
    echo "\nFILES data:\n";
    print_r($_FILES);
    echo "</pre>\n";
    
    // Try manual insert for testing
    if (isset($_FILES['test_photo']) && $_FILES['test_photo']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['test_photo']['size'] > 0 && $_FILES['test_photo']['tmp_name'] !== '') {
            $allowed = ['jpg', 'jpeg', 'png'];
            $filename = $_FILES['test_photo']['name'];
            $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($filetype, $allowed)) {
                $new_filename = 'debug_photo_' . $_SESSION['user_id'] . '_' . date('Ymd_His') . '.' . $filetype;
                $target_file = 'uploads/leave_documents/' . $new_filename;
                
                if (move_uploaded_file($_FILES['test_photo']['tmp_name'], $target_file)) {
                    echo "<p>✅ Successfully moved file to: $target_file</p>\n";
                    
                    // Try to insert into database
                    $stmt = $connection->prepare("INSERT INTO leave_applications (user_id, leave_type, start_date, end_date, reason, leave_document) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("isssss", $_SESSION['user_id'], $leave_type, $start_date, $end_date, $reason, $target_file);
                    
                    $leave_type = 'Debug Test';
                    $start_date = date('Y-m-d');
                    $end_date = date('Y-m-d');
                    $reason = 'Debug test upload';
                    
                    if ($stmt->execute()) {
                        echo "<p>✅ Successfully inserted record into database</p>\n";
                    } else {
                        echo "<p style='color:red;'>❌ Failed to insert into database: " . $connection->error . "</p>\n";
                    }
                    $stmt->close();
                } else {
                    echo "<p style='color:red;'>❌ Failed to move uploaded file</p>\n";
                }
            } else {
                echo "<p style='color:red;'>❌ Invalid file type: $filetype</p>\n";
            }
        } else {
            echo "<p style='color:red;'>❌ Invalid file upload</p>\n";
        }
    }
}

echo '<form method="POST" enctype="multipart/form-data">' . "\n";
echo '  <label>Test Photo Upload:</label><br>' . "\n";
echo '  <input type="file" name="test_photo" accept="image/*"><br><br>' . "\n";
echo '  <input type="submit" value="Test Upload">' . "\n";
echo '</form>' . "\n";

$connection->close();
?>