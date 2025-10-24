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
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $referral_code_input = $_POST['referral_code'] ?? '';
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check if username or email already exists
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $checkStmt->bind_param("ss", $username, $email);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Username or email already exists.";
            $checkStmt->close();
        } else {
            $checkStmt->close();
            // Generate unique referral code
            $user_referral_code = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Check if referral code is valid
            $referred_by = null;
            if (!empty($referral_code_input)) {
                $referralStmt = $conn->prepare("SELECT id, points FROM users WHERE referral_code = ?");
                $referralStmt->bind_param("s", $referral_code_input);
                $referralStmt->execute();
                $referral_result = $referralStmt->get_result();
                
                if ($referral_result->num_rows > 0) {
                    $referrer = $referral_result->fetch_assoc();
                    $referred_by = $referral_code_input;
                    $referralStmt->close();
                    
                    // Award referral points to referrer
                    $new_referrer_points = $referrer['points'] + $referral_points;
                    $updateStmt = $conn->prepare("UPDATE users SET points = ? WHERE referral_code = ?");
                    $updateStmt->bind_param("is", $new_referrer_points, $referral_code_input);
                    $updateStmt->execute();
                    $updateStmt->close();
                    
                    // Record referral transaction
                    $transactionStmt = $conn->prepare("INSERT INTO transactions (user_id, amount, transaction_type, points_earned) VALUES (?, ?, 'referral', ?)");
                    $transaction_amount = $referral_points * $point_value;
                    $transactionStmt->bind_param("idi", $referrer['id'], $transaction_amount, $referral_points);
                    $transactionStmt->execute();
                    $transactionStmt->close();
                } else {
                    $referralStmt->close();
                }
            }
            
            // Insert user
            $insertStmt = $conn->prepare("INSERT INTO users (username, email, password, referral_code, referred_by) VALUES (?, ?, ?, ?, ?)");
            $insertStmt->bind_param("sssss", $username, $email, $hashed_password, $user_referral_code, $referred_by);
            
            if ($insertStmt->execute()) {
                // Also create entry in spins table
                $user_id = $conn->insert_id;
                $spinsStmt = $conn->prepare("INSERT INTO spins (user_id) VALUES (?)");
                $spinsStmt->bind_param("i", $user_id);
                $spinsStmt->execute();
                $spinsStmt->close();
                
                $success = "Registration successful! You can now login.";
            } else {
                $error = "Registration failed. Please try again.";
            }
            $insertStmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Spin & Earn</title>
    <link rel="stylesheet" href="professional_style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2>Create Account</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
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
                Already have an account? <a href="login.php">Login here</a>
            </p>
        </div>
    </div>
</body>
</html>