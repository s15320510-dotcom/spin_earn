<?php
require_once 'config.php';

$error = '';
$success = '';
$email_sent = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    
    if (empty($email)) {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists in database
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Generate a random password
            $new_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*'), 0, 10);
            
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update user's password in database
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user['id']);
            $stmt->execute();
            
            // Send email with new password (in a real application, you would send a reset link)
            $to = $email;
            $subject = "Password Reset - Spin & Earn";
            $message = "Hello " . $user['username'] . ",\n\n";
            $message .= "Your password has been reset. Your new password is: " . $new_password . "\n\n";
            $message .= "Please login with this password and change it immediately in your account settings.\n\n";
            $message .= "Thank you for using Spin & Earn!\n";
            
            // In a real application, you would use a proper email library like PHPMailer
            // For now, we'll just simulate the email sending
            $headers = "From: noreply@spinandearn.com\r\n";
            $headers .= "Reply-To: noreply@spinandearn.com\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            if (mail($to, $subject, $message, $headers)) {
                $success = "A new password has been sent to your email address.";
                $email_sent = true;
            } else {
                $error = "Failed to send email. Please try again.";
            }
        } else {
            // For security reasons, we don't reveal if the email exists or not
            $success = "If your email is registered with us, you will receive a password reset email shortly.";
            $email_sent = true;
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
                <?php if ($email_sent): ?>
                    <p class="text-center">
                        <a href="login.php" class="btn btn-primary">Back to Login</a>
                    </p>
                <?php endif; ?>
            <?php else: ?>
                <p>Enter your email address and we'll send you a new password.</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Send New Password</button>
                </form>
                
                <p class="text-center">
                    <a href="login.php">Back to Login</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>