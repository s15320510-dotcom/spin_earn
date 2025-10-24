<?php
require_once 'config.php';

echo "<h2>Database Connection Test</h2>";

// Test database connection
if ($conn->connect_error) {
    echo "<div class='alert alert-error'>Connection failed: " . $conn->connect_error . "</div>";
} else {
    echo "<div class='alert alert-success'>Database connection successful!</div>";
}

// Test if required tables exist
$tables = ['users', 'spins', 'transactions', 'withdrawals', 'daily_bonuses'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "<div class='alert alert-success'>Table '$table' exists.</div>";
    } else {
        echo "<div class='alert alert-error'>Table '$table' does not exist.</div>";
    }
}

// Test inserting a test user
echo "<h3>Test User Registration</h3>";
$username = 'testuser_' . time();
$email = 'test' . time() . '@example.com';
$password = password_hash('testpassword', PASSWORD_DEFAULT);
$referral_code = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);

echo "<p>Attempting to insert test user:</p>";
echo "<ul>";
echo "<li>Username: " . htmlspecialchars($username) . "</li>";
echo "<li>Email: " . htmlspecialchars($email) . "</li>";
echo "<li>Referral Code: " . $referral_code . "</li>";
echo "</ul>";

$stmt = $conn->prepare("INSERT INTO users (username, email, password, referral_code) VALUES (?, ?, ?, ?)");
if ($stmt) {
    $stmt->bind_param("ssss", $username, $email, $password, $referral_code);
    if ($stmt->execute()) {
        echo "<div class='alert alert-success'>Test user inserted successfully!</div>";
        $user_id = $conn->insert_id;
        echo "<p>User ID: $user_id</p>";
        
        // Test inserting spins record
        $stmt2 = $conn->prepare("INSERT INTO spins (user_id) VALUES (?)");
        if ($stmt2) {
            $stmt2->bind_param("i", $user_id);
            if ($stmt2->execute()) {
                echo "<div class='alert alert-success'>Spins record inserted successfully!</div>";
                echo "<p style='color: green; font-weight: bold;'>Database is working correctly. Registration should work!</p>";
            } else {
                echo "<div class='alert alert-error'>Error inserting spins record: " . $stmt2->error . "</div>";
            }
            $stmt2->close();
        }
    } else {
        echo "<div class='alert alert-error'>Error inserting test user: " . $stmt->error . "</div>";
        echo "<p style='color: red; font-weight: bold;'>Database issue detected. This is likely why registration is not working.</p>";
    }
    $stmt->close();
} else {
    echo "<div class='alert alert-error'>Error preparing statement: " . $conn->error . "</div>";
}

echo "<p><a href='register.php' class='btn btn-primary'>Try Registration Form</a></p>";
?>