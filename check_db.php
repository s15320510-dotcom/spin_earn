<?php
require_once 'config.php';

echo "<h2>Database Structure Check</h2>";

// Check if the reset_token column exists
$query = "SHOW COLUMNS FROM users LIKE 'reset_token'";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<p style='color: green;'><strong>reset_token column exists</strong></p>";
} else {
    echo "<p style='color: red;'><strong>reset_token column does NOT exist</strong></p>";
}

// Check if the reset_token_expires column exists
$query = "SHOW COLUMNS FROM users LIKE 'reset_token_expires'";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<p style='color: green;'><strong>reset_token_expires column exists</strong></p>";
} else {
    echo "<p style='color: red;'><strong>reset_token_expires column does NOT exist</strong></p>";
}

// Show all columns in users table
echo "<h3>All columns in users table:</h3>";
$result = $conn->query("SHOW COLUMNS FROM users");
if ($result) {
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li><strong>" . $row['Field'] . "</strong> (" . $row['Type'] . ")</li>";
    }
    echo "</ul>";
}

// Try to add the missing columns if they don't exist
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_token'");
if (!$result || $result->num_rows == 0) {
    $alterQuery = "ALTER TABLE users ADD COLUMN reset_token VARCHAR(64)";
    if ($conn->query($alterQuery)) {
        echo "<p style='color: green;'><strong>Successfully added reset_token column</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>Failed to add reset_token column: " . $conn->error . "</strong></p>";
    }
}

$result = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_token_expires'");
if (!$result || $result->num_rows == 0) {
    $alterQuery = "ALTER TABLE users ADD COLUMN reset_token_expires DATETIME";
    if ($conn->query($alterQuery)) {
        echo "<p style='color: green;'><strong>Successfully added reset_token_expires column</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>Failed to add reset_token_expires column: " . $conn->error . "</strong></p>";
    }
}
?>