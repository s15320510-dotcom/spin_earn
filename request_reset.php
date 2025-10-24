<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    
    if (empty($email)) {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists in database
        $checkStmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
        if ($checkStmt) {
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                
                // Generate a unique reset token
                $reset_token = bin2hex(random_bytes(32));
                $reset_token_hash = hash("sha256", $reset_token);
                $expires = date("Y-m-d H:i:s", time() + 3600); // Token expires in 1 hour
                
                // Store token in database
                $updateStmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
                if ($updateStmt) {
                    $updateStmt->bind_param("ssi", $reset_token_hash, $expires, $user['id']);
                    if ($updateStmt->execute()) {
                        // Send reset link via email
                        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/reset_password.php?token=" . $reset_token;
                        
                        $to = $email;
                        $subject = "Password Reset - Spin & Earn";
                        $message = "Hello " . $user['username'] . ",\n\n";
                        $message .= "You have requested to reset your password. Click the link below to reset your password:\n\n";
                        $message .= $reset_link . "\n\n";
                        $message .= "This link will expire in 1 hour.\n\n";
                        $message .= "If you did not request this password reset, please ignore this email.\n\n";
                        $message .= "Thank you for using Spin & Earn!\n";
                        
                        $headers = "From: noreply@spinandearn.com\r\n";
                        $headers .= "Reply-To: noreply@spinandearn.com\r\n";
                        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
                        
                        // For local development, we'll just display the link
                        // In production, you would use mail() or a library like PHPMailer
                        // Suppress mail warnings in local development
                        if (@mail($to, $subject, $message, $headers)) {
                            $success = "A password reset link has been sent to your email address.";
                        } else {
                            // For local development, show the link directly
                            $success = "For local development: Click this link to reset your password: <a href='" . $reset_link . "'>" . $reset_link . "</a>";
                        }
                    } else {
                        $error = "Failed to update reset token. Please try again.";
                    }
                    $updateStmt->close();
                } else {
                    $error = "Database error. Please try again later.";
                }
            } else {
                // For security reasons, we don't reveal if the email exists or not
                $success = "If your email is registered with us, you will receive a password reset link shortly.";
            }
            $checkStmt->close();
        } else {
            $error = "Database connection error. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Spin & Earn</title>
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
                    <a href="login.php" class="btn btn-primary">Back to Login</a>
                </p>
            <?php else: ?>
                <p>Enter your email address and we'll send you a password reset link.</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Send Reset Link</button>
                </form>
                
                <p class="text-center">
                    <a href="login.php">Back to Login</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>