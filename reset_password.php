<?php
require_once 'config.php';

$error = '';
$success = '';
$token_valid = false;
$token = '';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $token_hash = hash("sha256", $token);
    
    // Check if token exists and is not expired
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE reset_token = ? AND reset_token_expires > NOW()");
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $token_valid = true;
        $user = $result->fetch_assoc();
    } else {
        $error = "Invalid or expired reset link.";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $token_valid) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($password) || empty($confirm_password)) {
        $error = "Both password fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Hash the new password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update user's password and clear reset token
        $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE reset_token = ?");
        $stmt->bind_param("ss", $hashed_password, $token_hash);
        $stmt->execute();
        
        $success = "Your password has been reset successfully. You can now login with your new password.";
        $token_valid = false; // Hide the form after successful reset
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Spin & Earn</title>
    <link rel="stylesheet" href="professional_style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2>Reset Your Password</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <p class="text-center">
                    <a href="login.php" class="btn btn-primary">Login</a>
                </p>
            <?php elseif ($token_valid): ?>
                <p>Enter your new password below.</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Reset Password</button>
                </form>
                
                <p class="text-center">
                    <a href="login.php">Back to Login</a>
                </p>
            <?php else: ?>
                <div class="alert alert-error"><?php echo $error ?: "Invalid reset link."; ?></div>
                <p class="text-center">
                    <a href="request_reset.php" class="btn btn-primary">Request New Reset Link</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>