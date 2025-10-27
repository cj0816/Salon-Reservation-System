<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/db_config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>His &amp; Her Salon - Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Segoe UI", Arial, sans-serif;
    }
    body {
      background: linear-gradient(to right, #FFC5D3, #C061FF);
      color: #333;
      min-height: 100vh;
    }
    a {
      text-decoration: none;
      color: #c061ff;
    }
    .split-container {
      display: flex;
      min-height: 100vh; 
    }
    .left-panel, .right-panel {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
    }
    .left-panel {
      flex-direction: column;
      border-right: 1px solid rgba(255,255,255,0.3);
    }
    .logo-image {
      width: 500px;
      height: 500px;
      background: url('images/logo.png') center/cover no-repeat;
      border-radius: 50%;
      margin-bottom: 24px;
    }
    .salon-text {
      font-size: 24px;
      font-weight: bold;
      font-family: cinzel decorative;
      color: #000;
      text-transform: uppercase;
    }
    .right-panel {
      flex-direction: column;
      justify-content: center;
      max-width: 500px;
      margin: 0 auto;
      border-left: 1px solid rgba(255,255,255,0.3);
    }
    .login-box {
      width: 100%;
      max-width: 400px;
      background-color: #fff; 
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      padding: 24px;
    }
    .login-box h2 {
      font-size: 24px;
      margin-bottom: 16px;
      color: #000;
    }
    .login-box p {
      font-size: 14px;
      color: #666;
      margin-bottom: 24px;
    }
    .alert {
      padding: 12px;
      margin-bottom: 16px;
      border-radius: 4px;
      font-size: 14px;
    }
    .alert-error {
      background-color: #ffebee;
      color: #d32f2f;
      border: 1px solid #ffcdd2;
    }
    .alert-success {
      background-color: #e8f5e9;
      color: #2e7d32;
      border: 1px solid #c8e6c9;
    }
    .form-group {
      margin-bottom: 16px;
      position: relative;
    }
    .form-group label {
      display: block;
      font-size: 14px;
      margin-bottom: 6px;
      color: #333;
    }
    .form-group input {
      width: 100%;
      padding: 12px;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 4px;
    }
    /* Eye icon styling */
    .toggle-password {
      position: absolute;
      right: 12px;
      top: 38px;
      cursor: pointer;
      font-size: 18px;
      color: #888;
    }
    .login-button {
      background-color: #c061ff;
      color: #fff;
      border: none;
      padding: 12px;
      font-size: 16px;
      border-radius: 4px;
      width: 100%;
      cursor: pointer;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .login-button:hover {
      background-color: #a73de0;
    }
    .links {
      margin-top: 16px;
      display: flex;
      justify-content: space-between;
      font-size: 14px;
    }
    .links a {
      color: #c061ff;
    }
    .links a:hover {
      color: #a73de0;
    }
    .modal {
      display: none;
      position: fixed; 
      z-index: 10000; 
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto; 
      background-color: rgba(0,0,0,0.4);
    }
    .modal-content {
      background-color: #fff;
      margin: 15% auto; 
      padding: 20px;
      border: 1px solid #888;
      width: 80%;
      max-width: 400px;
      border-radius: 8px;
      text-align: center;
    }
    .close {
      color: #aaa;
      float: right;
      font-size: 24px;
      font-weight: bold;
      cursor: pointer;
    }
    @media (max-width: 768px) {
      .split-container {
        flex-direction: column;
      }
      .left-panel {
        border-right: none;
        border-bottom: 1px solid rgba(255,255,255,0.3);
        padding: 40px 0;
      }
      .right-panel {
        border-left: none;
      }
    }
  </style>
  <!-- Font Awesome for eye icon -->
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</head>
<body>
  <div class="split-container">
    <div class="left-panel">
      <div class="logo-image"></div>
      <div class="salon-text">His &amp; Her Salon</div>
    </div>

    <div class="right-panel">
      <div class="login-box">
        <h2>Welcome Back</h2>
        <p>Please login to your account</p>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <form action="login_process.php" method="POST">
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required/>
          </div>
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required/>
            <i class="fas fa-eye toggle-password" id="togglePassword"></i>
          </div>
          <button type="submit" class="login-button">Log In</button>
          <div class="links">
            <a href="register.php">Create an Account</a>
            <a href="forgot_password.php">Forgot Password?</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div id="blockedModal" class="modal">
    <div class="modal-content">
      <span class="close" id="closeModal">&times;</span>
      <h3>Account Blocked</h3>
      <p>Your account has been blocked. <br>Please contact support for further assistance.</p>
    </div>
  </div>

  <script>
    const blockedModal = document.getElementById('blockedModal');
    const closeModal = document.getElementById('closeModal');
    closeModal.addEventListener('click', () => blockedModal.style.display = 'none');
    window.addEventListener('click', (e) => { if (e.target === blockedModal) blockedModal.style.display = 'none'; });
    <?php if (isset($_SESSION['blocked'])): ?>
      blockedModal.style.display = 'block';
      <?php unset($_SESSION['blocked']); ?>
    <?php endif; ?>

    // Eye icon toggle
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    togglePassword.addEventListener('click', () => {
      const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordInput.setAttribute('type', type);
      togglePassword.classList.toggle('fa-eye-slash');
    });

    console.log("Login page loaded");
  </script>
</body>
</html>
