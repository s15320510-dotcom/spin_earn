<?php
require_once 'config.php';

echo "<h2>Database Connection Test</h2>";

// Test database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    echo "<p style='color: green;'>Database connection successful!</p>";
}

// Test if tables exist
$tables = ['users', 'spins', 'transactions', 'withdrawals', 'daily_bonuses'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "<p style='color: green;'>Table '$table' exists.</p>";
    } else {
        echo "<p style='color: red;'>Table '$table' does not exist.</p>";
    }
}

// Test inserting a user
echo "<h3>Test User Insertion</h3>";
$username = 'testuser_' . time();
$email = 'test' . time() . '@example.com';
$password = password_hash('testpassword', PASSWORD_DEFAULT);
$referral_code = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);

$stmt = $conn->prepare("INSERT INTO users (username, email, password, referral_code) VALUES (?, ?, ?, ?)");
if ($stmt) {
    $stmt->bind_param("ssss", $username, $email, $password, $referral_code);
    if ($stmt->execute()) {
        echo "<p style='color: green;'>Test user inserted successfully!</p>";
        $user_id = $conn->insert_id;
        echo "<p>User ID: $user_id</p>";
        
        // Test inserting spins record
        $stmt2 = $conn->prepare("INSERT INTO spins (user_id) VALUES (?)");
        if ($stmt2) {
            $stmt2->bind_param("i", $user_id);
            if ($stmt2->execute()) {
                echo "<p style='color: green;'>Spins record inserted successfully!</p>";
            } else {
                echo "<p style='color: red;'>Error inserting spins record: " . $stmt2->error . "</p>";
            }
            $stmt2->close();
        }
    } else {
        echo "<p style='color: red;'>Error inserting test user: " . $stmt->error . "</p>";
    }
    $stmt->close();
} else {
    echo "<p style='color: red;'>Error preparing statement: " . $conn->error . "</p>";
}

echo "<p><a href='register.php'>Try Registration Form</a></p>";
?>