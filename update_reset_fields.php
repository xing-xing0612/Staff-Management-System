<?php
require_once 'config.php';

echo "<h2>Updating Database for Password Reset Functionality</h2>\n";

// Add reset_token column to users table if it doesn't exist
$alter_sql1 = "ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) DEFAULT NULL";
if ($connection->query($alter_sql1) === TRUE) {
    echo "✅ Reset token column added successfully or already exists<br>\n";
} else {
    echo "❌ Error adding reset token column: " . $connection->error . "<br>\n";
}

// Add reset_expires column to users table if it doesn't exist
$alter_sql2 = "ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_expires DATETIME DEFAULT NULL";
if ($connection->query($alter_sql2) === TRUE) {
    echo "✅ Reset expires column added successfully or already exists<br>\n";
} else {
    echo "❌ Error adding reset expires column: " . $connection->error . "<br>\n";
}

echo "<h3>Update Complete!</h3>\n";
echo "<p>Database is now ready for password reset functionality.</p>\n";
?>