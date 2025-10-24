<?php
require_once 'config.php';

echo "<h2>Referral System Test</h2>";

// Check if referral system is working
echo "<h3>Current Users with Referral Codes:</h3>";
$result = $conn->query("SELECT username, referral_code, points FROM users LIMIT 5");
if ($result && $result->num_rows > 0) {
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li><strong>" . $row['username'] . "</strong> - Code: " . $row['referral_code'] . " - Points: " . $row['points'] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>No users found.</p>";
}

echo "<h3>Test Referral Link:</h3>";
echo "<p>You can test the referral system by visiting:</p>";
echo "<p><a href='register.php?ref=TEST123'>register.php?ref=TEST123</a></p>";

echo "<h3>Database Structure:</h3>";
echo "<p>Users table should have these referral-related columns:</p>";
echo "<ul>";
echo "<li>referral_code (unique code for each user)</li>";
echo "<li>referred_by (code of the person who referred this user)</li>";
echo "<li>points (user's point balance)</li>";
echo "</ul>";

// Check if columns exist
$columns = $conn->query("SHOW COLUMNS FROM users LIKE '%referral%'");
if ($columns && $columns->num_rows > 0) {
    echo "<p style='color: green;'><strong>✓ Referral columns exist in users table</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Referral columns missing from users table</strong></p>";
}

$pointsColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'points'");
if ($pointsColumn && $pointsColumn->num_rows > 0) {
    echo "<p style='color: green;'><strong>✓ Points column exists in users table</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Points column missing from users table</strong></p>";
}
?>