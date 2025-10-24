<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<h2>Form Submission Successful!</h2>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    echo "<p>The registration form IS working. The issue might be with the database or PHP processing.</p>";
    echo "<p><a href='test_register_submit.php'>Test Again</a> | <a href='register.php'>Try Registration Form</a></p>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Registration Form</title>
    <link rel="stylesheet" href="professional_style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2>Test Registration Form</h2>
            <p>This form tests if registration submissions work.</p>
            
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
                
                <button type="submit" class="btn btn-primary">Test Register</button>
            </form>
            
            <p class="text-center">
                <a href="register.php">Normal Registration</a>
            </p>
        </div>
    </div>
</body>
</html>