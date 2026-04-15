<?php
/**
 * Script to update leave document upload path to use new uploads2 directory
 * This script ensures backward compatibility with existing uploads
 */

require_once 'config.php';

echo "<h2>Updating Leave Document Upload Path Settings</h2>\n";

// Check if uploads2 directory exists
if (!file_exists('uploads2')) {
    mkdir('uploads2', 0777, true);
    echo "✓ Created uploads2 directory<br>\n";
} else {
    echo "✓ uploads2 directory already exists<br>\n";
}

// Check if uploads2/leave_documents directory exists
if (!file_exists('uploads2/leave_documents')) {
    mkdir('uploads2/leave_documents', 0777, true);
    echo "✓ Created uploads2/leave_documents directory<br>\n";
} else {
    echo "✓ uploads2/leave_documents directory already exists<br>\n";
}

// Copy existing leave documents from old to new location if they exist
$oldDir = 'uploads/leave_documents/';
$newDir = 'uploads2/leave_documents/';

if (is_dir($oldDir)) {
    $files = scandir($oldDir);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..' && !is_dir($oldDir . $file)) {
            $oldFilePath = $oldDir . $file;
            $newFilePath = $newDir . $file;
            
            // Only copy if the file doesn't already exist in the new location
            if (!file_exists($newFilePath)) {
                if (copy($oldFilePath, $newFilePath)) {
                    echo "✓ Copied $file to new directory<br>\n";
                } else {
                    echo "✗ Failed to copy $file to new directory<br>\n";
                }
            } else {
                echo "- $file already exists in new directory<br>\n";
            }
        }
    }
} else {
    echo "ℹ️  Old leave documents directory does not exist<br>\n";
}

echo "<h3>Migration Complete!</h3>\n";
echo "<p>New leave documents will now be saved to the uploads2/leave_documents directory.</p>\n";
echo "<p>Existing documents are maintained for backward compatibility.</p>\n";
?>