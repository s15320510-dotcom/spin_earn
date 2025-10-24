<?php
require_once 'config.php';

// Debug registration form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<h2>Form Data Received:</h2>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    // Process registration
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $referral_code_input = $_POST['referral_code'] ?? '';
    
    echo "<h3>Processing Registration:</h3>";
    echo "Username: " . htmlspecialchars($username) . "<br>";
    echo "Email: " . htmlspecialchars($email) . "<br>";
    echo "Password length: " . strlen($password) . "<br>";
    echo "Confirm password length: " . strlen($confirm_password) . "<br>";
    echo "Referral code: " . htmlspecialchars($referral_code_input) . "<br>";
    
    if ($password !== $confirm_password) {
        echo "<p style='color: red;'>ERROR: Passwords do not match!</p>";
    } elseif (strlen($password) < 6) {
        echo "<p style='color: red;'>ERROR: Password must be at least 6 characters!</p>";
    } else {
        echo "<p style='color: green;'>Validation passed. Ready to register.</p>";
        
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo "<p style='color: red;'>ERROR: Username or email already exists!</p>";
        } else {
            echo "<p style='color: green;'>Username and email are available.</p>";
            
            // Generate unique referral code
            $user_referral_code = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
            echo "Generated referral code: " . $user_referral_code . "<br>";
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            echo "Password hashed successfully.<br>";
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, referral_code) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashed_password, $user_referral_code);
            
            if ($stmt->execute()) {
                echo "<p style='color: green;'>Registration successful!</p>";
                $user_id = $conn->insert_id;
                echo "User ID: " . $user_id . "<br>";
                
                // Also create entry in spins table
                $stmt = $conn->prepare("INSERT INTO spins (user_id) VALUES (?)");
                $stmt->bind_param("i", $user_id);
                if ($stmt->execute()) {
                    echo "<p style='color: green;'>Spins record created successfully.</p>";
                } else {
                    echo "<p style='color: red;'>ERROR creating spins record: " . $stmt->error . "</p>";
                }
            } else {
                echo "<p style='color: red;'>ERROR: Registration failed - " . $stmt->error . "</p>";
            }
        }
    }
    
    echo "<p><a href='debug_register.php'>Try Again</a></p>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Registration - Spin & Earn</title>
    <link rel="stylesheet" href="professional_style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2>Debug Registration Form</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <div class="form-group">
                    <label for="referral_code">Referral Code (Optional)</label>
                    <input type="text" id="referral_code" name="referral_code">
                </div>
                
                <button type="submit" class="btn btn-primary">Debug Register</button>
            </form>
            
            <p class="text-center">
                <a href="register.php">Normal Registration</a> | 
                <a href="login.php">Login</a>
            </p>
        </div>
    </div>
</body>
</html>