<?php
require_once 'config.php';

echo "Running database update to add leave_document column...\n";

// Add leave_document column to leave_applications table if it doesn't exist
$alter_sql = "ALTER TABLE leave_applications ADD COLUMN IF NOT EXISTS leave_document VARCHAR(255) DEFAULT NULL";

if ($connection->query($alter_sql) === TRUE) {
    echo "✅ Leave document column added successfully or already existed\n";
} else {
    echo "❌ Error adding leave document column: " . $connection->error . "\n";
}

// Also make sure the directory exists
$upload_dir = 'uploads/leave_documents/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    echo "✅ Created directory: " . $upload_dir . "\n";
} else {
    echo "✅ Directory already exists: " . $upload_dir . "\n";
}

echo "\nDatabase update completed!\n";
?>