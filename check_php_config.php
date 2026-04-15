<?php
echo "<h2>PHP Configuration for File Uploads</h2>\n";

echo "<h3>Key Upload Settings:</h3>\n";
echo "<ul>\n";
echo "<li><strong>file_uploads:</strong> " . (ini_get('file_uploads') ? 'Enabled' : 'Disabled') . "</li>\n";
echo "<li><strong>upload_max_filesize:</strong> " . ini_get('upload_max_filesize') . "</li>\n";
echo "<li><strong>post_max_size:</strong> " . ini_get('post_max_size') . "</li>\n";
echo "<li><strong>max_execution_time:</strong> " . ini_get('max_execution_time') . "</li>\n";
echo "<li><strong>max_input_time:</strong> " . ini_get('max_input_time') . "</li>\n";
echo "<li><strong>memory_limit:</strong> " . ini_get('memory_limit') . "</li>\n";
echo "</ul>\n";

echo "<h3>Form for Testing Upload:</h3>\n";
echo '<form method="POST" enctype="multipart/form-data">' . "\n";
echo '  <input type="file" name="test_upload" accept="image/*"><br><br>' . "\n";
echo '  <input type="submit" value="Test Upload">' . "\n";
echo '</form>' . "\n";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_upload'])) {
    echo "<h3>Upload Test Results:</h3>\n";
    echo "<pre>\n";
    print_r($_FILES['test_upload']);
    echo "</pre>\n";
    
    if ($_FILES['test_upload']['error'] === UPLOAD_ERR_OK) {
        echo "<p>File upload successful!</p>\n";
    } else {
        echo "<p>Upload error code: " . $_FILES['test_upload']['error'] . "</p>\n";
    }
}

echo "<h3>Current Working Directory:</h3>\n";
echo getcwd() . "\n";

echo "<h3>Permissions Check:</h3>\n";
$uploadsDir = 'uploads';
$leaveDocsDir = 'uploads/leave_documents';

echo "uploads/ directory writable: " . (is_writable($uploadsDir) ? 'Yes' : 'No') . "<br>\n";
echo "uploads/leave_documents/ directory writable: " . (is_writable($leaveDocsDir) ? 'Yes' : 'No') . "<br>\n";

echo "<h3>Debug Info:</h3>\n";
echo "Request Method: " . $_SERVER['REQUEST_METHOD'] . "<br>\n";
echo "Session ID: " . (session_id() ?: 'None') . "<br>\n";
if (isset($_SESSION['user_id'])) {
    echo "User ID: " . $_SESSION['user_id'] . "<br>\n";
} else {
    echo "User ID: Not set (are you logged in?)<br>\n";
}
?>