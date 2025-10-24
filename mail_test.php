<?php
// Test if mail function is working
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $to = $_POST['email'] ?? '';
    $subject = "Test Email from Spin & Earn";
    $message = "This is a test email to confirm that the mail function is working correctly.\n\n";
    $message .= "If you received this email, it means the forgot password feature should work.\n\n";
    $message .= "Thank you!";
    
    $headers = "From: noreply@spinandearn.com\r\n";
    $headers .= "Reply-To: noreply@spinandearn.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    echo "<h2>Mail Test Results</h2>";
    
    if (mail($to, $subject, $message, $headers)) {
        echo "<div class='alert alert-success'>Email sent successfully to: " . htmlspecialchars($to) . "</div>";
        echo "<p>Please check your inbox (and spam folder) for the test email.</p>";
    } else {
        echo "<div class='alert alert-error'>Failed to send email. This indicates that the mail function is not configured correctly on your server.</p>";
        echo "<p>Common issues:</p>";
        echo "<ul>";
        echo "<li>PHP mail function is not configured</li>";
        echo "<li>SMTP settings are missing</li>";
        echo "<li>Sendmail is not installed or configured</li>";
        echo "<li>Firewall is blocking outgoing mail</li>";
        echo "</ul>";
        echo "<p>To fix this, you would need to:</p>";
        echo "<ol>";
        echo "<li>Install and configure a mail server like Sendmail or configure SMTP</li>";
        echo "<li>Use a library like PHPMailer for more reliable email sending</li>";
        echo "<li>Check your server's php.ini configuration for mail settings</li>";
        echo "</ol>";
    }
    
    echo "<p><a href='mail_test.php'>Test Again</a> | <a href='login.php'>Back to Login</a></p>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mail Test - Spin & Earn</title>
    <link rel="stylesheet" href="professional_style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2>Mail Function Test</h2>
            <p>Test if the server can send emails (required for forgot password feature).</p>
            
            <form method="POST">
                <div class="form-group">
                    <label for="email">Your Email Address</label>
                    <input type="email" id="email" name="email" required placeholder="Enter your email to receive test message">
                </div>
                
                <button type="submit" class="btn btn-primary">Send Test Email</button>
            </form>
            
            <div class="alert alert-info" style="margin-top: 20px;">
                <p><strong>Note:</strong> If this test fails, the forgot password feature will not work until mail is properly configured on your server.</p>
            </div>
        </div>
    </div>
</body>
</html>