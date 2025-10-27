<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - Salon</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Segoe UI", Arial, sans-serif; }
        body { background: linear-gradient(to right, #FFC5D3, #C061FF); color: #333; min-height: 100vh; }
        .container { display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .form-box { background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { font-size: 24px; margin-bottom: 16px; color: #000; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 14px; color: #333; }
        .form-group input { width: 100%; padding: 12px; font-size: 14px; border: 1px solid #ccc; border-radius: 4px; }
        .button { width: 100%; padding: 12px; font-size: 16px; border: none; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.5px; background-color: #c061ff; color: #fff; cursor: pointer; }
        .button:hover { background-color: #a73de0; }
        .links { margin-top: 16px; display: flex; justify-content: space-between; font-size: 14px; }
        .links a { color: #c061ff; text-decoration: none; }
        .links a:hover { color: #a73de0; }
        .alert { padding: 12px; margin-bottom: 16px; border-radius: 4px; font-size: 14px; }
        .alert-error { background-color: #ffebee; color: #d32f2f; border: 1px solid #ffcdd2; }
        .alert-success { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
    </style>
</head>
<body>
<div class="container">
    <div class="form-box">
        <h2>Reset Password</h2>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); endif; ?>
        <form action="reset_password_process.php" method="POST">
            <div class="form-group">
                <label for="otp">OTP</label>
                <input type="text" name="otp" id="otp" required>
            </div>
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" name="password" id="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" required>
            </div>
            <button type="submit" class="button">Reset Password</button>
        </form>
        <div class="links">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
</div>
</body>
</html>
