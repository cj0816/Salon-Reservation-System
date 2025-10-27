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
  <title>His & Her Salon - Register</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    integrity="sha512-+0F5sT3kBv2WwMStnqV3H4qLbb4QqvUu8sX9TQ8d7+13mZcA5T/7b+S3eq1KHw9LMR6uDPq1MZf8Kpc7nyNf0w=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: "Segoe UI", Arial, sans-serif;
      background: linear-gradient(to right, #FFC5D3, #C061FF);
      color: #333;
      min-height: 100vh;
    }
    a { text-decoration: none; color: #c061ff; }
    .split-container { display: flex; min-height: 100vh; }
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
    .register-box {
      width: 100%;
      max-width: 400px;
      background-color: #fff; 
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      padding: 24px;
      position: relative;
    }
    .register-box h2 {
      font-size: 24px;
      margin-bottom: 16px;
      color: #000;
    }
    .register-box p {
      font-size: 14px;
      color: #666;
      margin-bottom: 24px;
    }
    .form-group { margin-bottom: 16px; position: relative; }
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

    /* 👁 Eye icon styling */
    .toggle-password {
      position: absolute;
      right: 12px;
      top: 38px;
      transform: translateY(-50%);
      cursor: pointer;
      color: #888;
    }
    .toggle-password:hover {
      color: #c061ff;
    }

    .register-button {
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
    .register-button:hover { background-color: #a73de0; }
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
    .links {
      margin-top: 16px;
      display: flex;
      justify-content: flex-end;
      font-size: 14px;
    }
    .links a {
      color: #c061ff;
      margin-left: 8px;
    }
    .links a:hover { color: #a73de0; }
    @media (max-width: 768px) {
      .split-container { flex-direction: column; }
      .left-panel {
        border-right: none;
        border-bottom: 1px solid rgba(255,255,255,0.3);
        padding: 40px 0;
      }
      .right-panel { border-left: none; }
    }
  </style>
</head>
<body>
  <div class="split-container">
    <!-- Left Panel -->
    <div class="left-panel">
      <div class="logo-image"></div>
      <div class="salon-text">His & Her Salon</div>
    </div>

    <!-- Right Panel -->
    <div class="right-panel">
      <div class="register-box">
        <h2>Create an account</h2>
        <p>Already have an account? <a href="login.php">Login</a></p>

        <form action="register_process.php" method="POST">
          <div class="form-group">
            <label for="fullname">Full Name</label>
            <input type="text" id="fullname" name="fullname" required />
          </div>
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required />
          </div>
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required />
            <i class="fa-solid fa-eye toggle-password" id="togglePassword"></i>
          </div>
          <input type="hidden" name="role" value="client">
          <button type="submit" class="register-button">Create Account</button>
        </form>
      </div>
    </div>
  </div>

  <script>
    // 👁 Password toggle
    const togglePassword = document.getElementById("togglePassword");
    const passwordInput = document.getElementById("password");

    togglePassword.addEventListener("click", () => {
      const type = passwordInput.type === "password" ? "text" : "password";
      passwordInput.type = type;
      togglePassword.classList.toggle("fa-eye-slash");
    });
  </script>
</body>
</html>
