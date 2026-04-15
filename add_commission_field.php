<?php
// Script to add commission field to payroll table
require_once 'config.php';

echo "<h2>Adding Commission Field to Payroll Table</h2>";

// Add commission column to payroll table
$alter_query = "ALTER TABLE payroll ADD COLUMN commission DECIMAL(10,2) DEFAULT 0.00 AFTER allowances";

if (mysqli_query($connection, $alter_query)) {
    echo "<p style='color: green;'>✅ Commission field added successfully to payroll table!</p>";
    echo "<p>Column added after 'allowances' field with default value 0.00</p>";
} else {
    if (strpos(mysqli_error($connection), 'Duplicate column name') !== false) {
        echo "<p style='color: orange;'>⚠️ Commission field already exists in payroll table</p>";
    } else {
        echo "<p style='color: red;'>❌ Error adding commission field: " . mysqli_error($connection) . "</p>";
    }
}

// Verify the table structure
echo "<h3>Current Payroll Table Structure:</h3>";
$describe_query = "DESCRIBE payroll";
$result = mysqli_query($connection, $describe_query);

if ($result) {
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

mysqli_close($connection);
?>