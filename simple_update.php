<?php
/**
 * Simple update script to ensure uploads directory exists for leave documents
 */

require_once 'config.php';

echo "<h2>Simple Leave Document Upload Setup</h2>\n";

// Ensure uploads directory exists
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
    echo "✓ Created uploads directory<br>\n";
} else {
    echo "✓ uploads directory already exists<br>\n";
}

echo "<h3>Setup Complete!</h3>\n";
echo "<p>Leave documents will now be saved to the uploads directory.</p>\n";
?>