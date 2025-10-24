<?php
require_once 'config.php';

$error = '';
$success = '';
$referral_code = '';

// Check if referred by someone
if (isset($_GET['ref'])) {
    $referral_code = $_GET['ref'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<div style='background: #f0f0f0; padding: 15px; margin: 15px 0; border-radius: 5px;'>";
    echo "<h3>DEBUG: Form Data Received</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    echo "</div>";
    
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $referral_code_input = $_POST['referral_code'] ?? '';
    
    echo "<div style='background: #e8f4f8; padding: 15px; margin: 15px 0; border-radius: 5px;'>";
    echo "<h3>DEBUG: Processing Registration</h3>";
    echo "Username: " . htmlspecialchars($username) . "<br>";
    echo "Email: " . htmlspecialchars($email) . "<br>";
    echo "Password length: " . strlen($password) . "<br>";
    echo "Confirm password length: " . strlen($confirm_password) . "<br>";
    echo "Referral code: " . htmlspecialchars($referral_code_input) . "<br>";
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
        echo "<p style='color: red;'>ERROR: " . $error . "</p>";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
        echo "<p style='color: red;'>ERROR: " . $error . "</p>";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
        echo "<p style='color: red;'>ERROR: " . $error . "</p>";
    } else {
        echo "<p style='color: green;'>Validation passed. Ready to register.</p>";
        
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        echo "<p>Checking if user exists... Found " . $result->num_rows . " matching records.</p>";
        
        if ($result->num_rows > 0) {
            $error = "Username or email already exists.";
            echo "<p style='color: red;'>ERROR: " . $error . "</p>";
        } else {
            echo "<p style='color: green;'>Username and email are available.</p>";
            
            // Generate unique referral code
            $user_referral_code = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
            echo "Generated referral code: " . $user_referral_code . "<br>";
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            echo "Password hashed successfully.<br>";
            
            // Check if referral code is valid
            $referred_by = null;
            if (!empty($referral_code_input)) {
                echo "Checking referral code: " . htmlspecialchars($referral_code_input) . "<br>";
                $stmt = $conn->prepare("SELECT id, points FROM users WHERE referral_code = ?");
                $stmt->bind_param("s", $referral_code_input);
                $stmt->execute();
                $referral_result = $stmt->get_result();
                
                if ($referral_result->num_rows > 0) {
                    $referrer = $referral_result->fetch_assoc();
                    $referred_by = $referral_code_input;
                    echo "<p style='color: green;'>Valid referral code. Referrer ID: " . $referrer['id'] . "</p>";
                    
                    // Award referral points to referrer
                    $new_referrer_points = $referrer['points'] + $referral_points;
                    $stmt = $conn->prepare("UPDATE users SET points = ? WHERE referral_code = ?");
                    $stmt->bind_param("is", $new_referrer_points, $referral_code_input);
                    if ($stmt->execute()) {
                        echo "<p style='color: green;'>Referral points awarded successfully.</p>";
                    } else {
                        echo "<p style='color: red;'>ERROR awarding referral points: " . $stmt->error . "</p>";
                    }
                    
                    // Record referral transaction
                    $stmt = $conn->prepare("INSERT INTO transactions (user_id, amount, transaction_type, points_earned) VALUES (?, ?, 'referral', ?)");
                    $transaction_amount = $referral_points * $point_value;
                    $stmt->bind_param("idi", $referrer['id'], $transaction_amount, $referral_points);
                    if ($stmt->execute()) {
                        echo "<p style='color: green;'>Referral transaction recorded.</p>";
                    } else {
                        echo "<p style='color: red;'>ERROR recording referral transaction: " . $stmt->error . "</p>";
                    }
                } else {
                    echo "<p style='color: orange;'>Invalid referral code provided.</p>";
                }
            }
            
            // Insert user
            echo "Inserting user into database...<br>";
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, referral_code, referred_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $email, $hashed_password, $user_referral_code, $referred_by);
            
            if ($stmt->execute()) {
                echo "<p style='color: green;'>User inserted successfully!</p>";
                $user_id = $conn->insert_id;
                echo "User ID: " . $user_id . "<br>";
                
                // Also create entry in spins table
                $stmt = $conn->prepare("INSERT INTO spins (user_id) VALUES (?)");
                $stmt->bind_param("i", $user_id);
                if ($stmt->execute()) {
                    echo "<p style='color: green;'>Spins record created successfully.</p>";
                    $success = "Registration successful! You can now login.";
                } else {
                    echo "<p style='color: red;'>ERROR creating spins record: " . $stmt->error . "</p>";
                    $error = "Registration failed. Please try again.";
                }
            } else {
                echo "<p style='color: red;'>ERROR: Registration failed - " . $stmt->error . "</p>";
                $error = "Registration failed. Please try again.";
            }
        }
    }
    echo "</div>";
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
            <p style="color: #666; font-size: 0.9em;">This is a debug version that shows detailed information about the registration process.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <p class="text-center">
                    <a href="login.php" class="btn btn-primary">Login Now</a>
                </p>
            <?php endif; ?>
            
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
                    <input type="text" id="referral_code" name="referral_code" value="<?php echo htmlspecialchars($referral_code); ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">Register</button>
            </form>
            
            <p class="text-center">
                <a href="register.php">Normal Registration</a> | 
                <a href="login.php">Login</a>
            </p>
        </div>
    </div>
</body>
</html>