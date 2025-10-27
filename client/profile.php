<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// Redirect if not logged in as client
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header('Location: /SALON/login.php');
    exit;
}

// Fetch current user data (only email needed for view)
$user = [];
try {
    $stmt = $pdo->prepare("SELECT fullname, email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error loading profile: " . $e->getMessage();
}

// Handle form submission: update password only
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = trim($_POST['password']);

    try {
        if (empty($password)) {
            throw new Exception("Please enter a new password");
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
        $stmt->execute([
            'password' => $hashedPassword,
            'id' => $_SESSION['user_id']
        ]);

        $_SESSION['success'] = "Password updated successfully";
        header("Location: profile.php");
        exit;
    } catch(Exception $e) {
        $_SESSION['error'] = $e->getMessage();
        header("Location: profile.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Profile - Update Password</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Arial, sans-serif;
    }
    body {
      background-color: #f8f9fa;
    }
    /* Top Navigation (Pink Bar) */
    .nav-container {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 12px 24px;
      background: linear-gradient(90deg, #FFC5D3, #C061FF);
      width: 100%;
      position: fixed;
      top: 0;
      z-index: 1000;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    .menu-button {
      cursor: pointer;
      padding: 8px;
      border: none;
      background: none;
      font-size: 24px;
      color: #000;
    }
    .nav-title {
      font-size: 18px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #000;
    }
    /* Side Navigation Drawer */
    .nav-drawer {
      position: fixed;
      left: -250px;
      top: 0;
      width: 250px;
      height: 100%;
      background-color: #C061FF;
      box-shadow: 2px 0 8px rgba(0,0,0,0.1);
      transition: 0.3s;
      padding-top: 70px;
      z-index: 999;
    }
    .nav-drawer.active {
      left: 0;
    }
    .nav-item {
      display: block;
      padding: 14px 24px;
      color: #fff;
      text-decoration: none;
      cursor: pointer;
      transition: 0.2s;
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 1px solid rgba(255,255,255,0.2);
    }
    .nav-item:hover {
      background-color: rgba(255,255,255,0.1);
      text-decoration: none;
    }
    .nav-item.active {
      background-color: rgba(255,255,255,0.2);
    }
    /* Profile Drawer */
    .profile-drawer {
      position: absolute;
      right: 32px;
      top: 70px;
      background-color: #C061FF;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      border-radius: 8px;
      padding: 16px;
      display: none;
      z-index: 1000;
    }
    .profile-drawer.active {
      display: block;
    }
    /* Main Content */
    .content {
      margin-top: 70px;
      padding: 24px;
    }
    .dashboard-section {
      background: #fff;
      border-radius: 8px;
      padding: 24px;
      margin-bottom: 24px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .section-title {
      color: #202124;
      margin-bottom: 20px;
      font-size: 20px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .profile-form {
      display: flex;
      flex-direction: column;
      gap: 16px;
      max-width: 400px;
    }
    .form-row {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .form-row .label {
      flex: 0 0 120px;
      font-weight: 500;
      color: #202124;
    }
    .form-row .input {
      flex: 1;
      padding: 12px;
      border: none;
      border-radius: 8px;
      background-color: #eee;
      font-size: 14px;
      outline: none;
    }
    .input[readonly] {
      background-color: #ddd;
      cursor: not-allowed;
    }
    .password-wrapper {
      position: relative;
      display: flex;
      align-items: center;
      width: 100%;
    }
    .eye-btn {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      font-size: 16px;
      cursor: pointer;
      color: #666;
    }
    .eye-btn:hover {
      color: #333;
    }
    .save-btn {
      align-self: flex-end;
      background-color: #28a745;
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 10px 20px;
      font-size: 14px;
      cursor: pointer;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .save-btn:hover {
      background-color: #218838;
    }
    .alert {
      padding: 12px;
      margin-bottom: 16px;
      border-radius: 4px;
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
    @media (max-width: 600px) {
      .form-row {
        flex-direction: column;
        align-items: flex-start;
      }
      .form-row .label {
        flex: none;
      }
      .save-btn {
        align-self: stretch;
      }
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <div style="display: flex; align-items: center;">
      <button class="menu-button" id="menuButton">☰</button>
    </div>
  </nav>

  <!-- Navigation Drawer -->
  <div class="nav-drawer" id="sideDrawer">
    <a href="profile.php" class="nav-item active">Profile</a>
    <a href="services.php" class="nav-item">Services</a>
    <a href="history.php" class="nav-item">History</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="content">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="dashboard-section">
      <h2 class="section-title">Profile</h2>
      <form class="profile-form" method="POST">
        <!-- View-only Name -->
        <div class="form-row">
          <label class="label" for="name">Name:</label>
          <input type="text" id="name" class="input" 
                 value="<?= htmlspecialchars($user['fullname'] ?? '') ?>" readonly>
        </div>
        <!-- View-only Email -->
        <div class="form-row">
          <label class="label" for="email">Email:</label>
          <input type="email" id="email" class="input"
                 value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly>
        </div>
        <!-- New Password -->
        <div class="form-row">
          <label class="label" for="password">New Password:</label>
          <div class="password-wrapper">
            <input type="password" id="password" name="password" class="input" placeholder="Enter new password">
            <button type="button" class="eye-btn" id="togglePassword">👁</button>
          </div>
        </div>
        <button type="submit" class="save-btn">Save</button>
      </form>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle side navigation
        const menuButton = document.getElementById('menuButton');
        const sideDrawer = document.getElementById('sideDrawer');
        if (menuButton && sideDrawer) {
            menuButton.addEventListener('click', (e) => {
                e.stopPropagation();
                sideDrawer.classList.toggle('active');
            });
        }
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#sideDrawer') && !e.target.closest('#menuButton')) {
                sideDrawer.classList.remove('active');
            }
        });
        
        // Password toggle functionality
        const togglePassword = document.getElementById('togglePassword');
        if (togglePassword) {
            togglePassword.addEventListener('click', function() {
                const passwordField = document.getElementById('password');
                const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordField.setAttribute('type', type);
            });
        }
    });
  </script>
</body>
</html>
