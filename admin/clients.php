<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// Redirect if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /SALON/login.php');
    exit;
}

// Function to retrieve the user initials
function get_user_initials() {
    if (isset($_SESSION['user_id'])) {
        global $pdo;
        try {
            // Retrieve the full name of the logged-in user from the database
            $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $name = $stmt->fetchColumn();

            if ($name) {
                // Remove extra spaces and split the name by space
                $nameParts = explode(' ', trim($name));
                $initials = '';
                // Loop through each part of the name and take the first letter
                foreach ($nameParts as $part) {
                    if (!empty($part)) {
                        $initials .= strtoupper($part[0]);
                    }
                }
                return $initials;
            }
        } catch (PDOException $e) {
            // Optionally log error
            return 'AD';
        }
    }
    // Return default initials if user is not logged in or error occurred
    return 'AD';
}

// Handle form submissions for block, unblock, or delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Ensure client_ids is set and is an array
    $client_ids = isset($_POST['client_ids']) ? $_POST['client_ids'] : [];
    if (!empty($client_ids)) {
        // Sanitize IDs (convert to integers)
        $ids = array_map('intval', $client_ids);
        // Create comma-separated list for SQL
        $in = implode(',', $ids);

        if ($_POST['action'] === 'block') {
            $stmt = $pdo->prepare("UPDATE users SET blocked = 1 WHERE id IN ($in) AND role = 'client'");
            $stmt->execute();
            $_SESSION['success'] = "Selected client(s) have been blocked.";
        } elseif ($_POST['action'] === 'unblock') {
            $stmt = $pdo->prepare("UPDATE users SET blocked = 0 WHERE id IN ($in) AND role = 'client'");
            $stmt->execute();
            $_SESSION['success'] = "Selected client(s) have been unblocked.";
        } elseif ($_POST['action'] === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id IN ($in) AND role = 'client'");
            $stmt->execute();
            $_SESSION['success'] = "Selected client(s) have been deleted.";
        }
    } else {
        $_SESSION['error'] = "Please select at least one client.";
    }
    header("Location: clients.php");
    exit;
}

// Retrieve all client users from the database (role = 'client')
$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'client' ORDER BY fullname ASC");
$stmt->execute();
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Clients</title>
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
    /* Navigation Container */
    .nav-container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 24px;
      background: linear-gradient(90deg, #FFC5D3, #C061FF);
      position: fixed;
      width: 100%;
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
    /* Right-side container for search and profile */
    .right-nav {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .search-bar {
      background-color:#444444;
      border: none;
      padding: 5px 10px;
      border-radius: 20px;
      width: 200px;
      color: #fff;
    }
    .search-bar::placeholder {
      color: #fff;
    }
    .profile-circle {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background-color: #1a73e8;
      cursor: pointer;
      border: 2px solid #dcdcdc;
      transition: transform 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 500;
      color: white;
    }
    .profile-circle:hover {
      transform: scale(1.1);
    }
    /* Navigation Drawer */
    .nav-drawer {
      position: fixed;
      left: -250px;
      top: 0;
      width: 250px;
      height: 100%;
      background-color: #C061FF;
      box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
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
      border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }
    .nav-item:hover {
      background-color: rgba(255, 255, 255, 0.1);
    }
    .nav-item.active {
      background-color: rgba(255, 255, 255, 0.2);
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
    /* Content */
    .content {
      margin-top: 70px;
      padding: 24px;
    }
    .dashboard-section {
      background: #fff;
      border-radius: 8px;
      padding: 24px;
      margin-bottom: 24px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    .section-title {
      color: #202124;
      margin-bottom: 20px;
      font-size: 20px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    /* Header for Clients Page */
    .header {
      padding: 10px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
    }
    /* Action Buttons */
    .action-buttons {
      margin-bottom: 16px;
    }
    .action-buttons button {
      margin-right: 8px;
      padding: 8px 16px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      min-width: 80px;
    }
    .btn-primary {
      background-color: #1a73e8;
      color: #fff;
    }
    .btn-unblock {
      background-color: #4caf50;
      color: #fff;
    }
    .btn-danger {
      background-color: #dc3545;
      color: #fff;
    }
    /* Client List */
    .client-list {
      list-style: none;
    }
    .client-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px 8px;
      border-bottom: 1px solid #eee;
    }
    .client-item:last-child {
      border-bottom: none;
    }
    .client-name {
      font-size: 16px;
      color: #202124;
    }
    .client-email {
      font-size: 14px;
      color: #555;
    }
    /* Blocked client */
    .client-item.blocked {
      background-color: #f9c74f;
    }
    .alert {
      padding: 12px;
      margin-bottom: 16px;
      border-radius: 4px;
    }
    .alert-success {
      background-color: #e8f5e9;
      color: #2e7d32;
      border: 1px solid #c8e6c9;
    }
    .alert-error {
      background-color: #ffebee;
      color: #d32f2f;
      border: 1px solid #ffcdd2;
    }
  </style>
</head>
<body>
  <nav class="nav-container">
    <button class="menu-button">☰</button>
    <div class="right-nav">
      <input type="text" class="search-bar" placeholder="Search">
      <!-- Use the get_user_initials() function to display the initials -->
      <div class="profile-circle"><?= get_user_initials() ?></div>
    </div>
  </nav>
  <!-- Main Navigation Drawer -->
  <div class="nav-drawer">
    <a href="dashboard.php" class="nav-item">Dashboard</a>
    <a href="clients.php" class="nav-item active">Clients</a>
    <a href="resources.php" class="nav-item">Resources</a>
    <a href="reports.php" class="nav-item">Reports</a>
  </div>
  <!-- Profile Drawer -->
  <div class="profile-drawer">
    <a href="members.php" class="nav-item">Members</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>
  <div class="content">
    <div class="dashboard-section">
      <div class="header">
        <h2 class="section-title">Clients Page</h2>
      </div>
      <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
      <?php endif; ?>
      <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
      <?php endif; ?>
      <!-- Form to handle block, unblock, and delete actions -->
      <form method="POST">
        <div class="action-buttons">
          <button type="submit" name="action" value="block" class="btn-primary">BLOCK</button>
          <button type="submit" name="action" value="unblock" class="btn-unblock">UNBLOCK</button>
          <button type="submit" name="action" value="delete" class="btn-danger">DELETE</button>
        </div>
        <ul class="client-list">
          <?php foreach ($clients as $client): ?>
          <li class="client-item <?= $client['blocked'] ? 'blocked' : '' ?>">
            <div>
              <span class="client-name"><?= htmlspecialchars($client['fullname']) ?></span>
              <br>
              <span class="client-email"><?= htmlspecialchars($client['email']) ?></span>
            </div>
            <input type="checkbox" class="client-checkbox" name="client_ids[]" value="<?= $client['id'] ?>">
          </li>
          <?php endforeach; ?>
        </ul>
      </form>
    </div>
  </div>
  <script>
    // Navigation and Profile Drawer Toggle
    const menuButton = document.querySelector('.menu-button');
    const navDrawer = document.querySelector('.nav-drawer');
    const profileCircle = document.querySelector('.profile-circle');
    const profileDrawer = document.querySelector('.profile-drawer');

    menuButton.addEventListener('click', () => {
      navDrawer.classList.toggle('active');
      profileDrawer.classList.remove('active');
    });

    profileCircle.addEventListener('click', (e) => {
      e.stopPropagation();
      profileDrawer.classList.toggle('active');
      navDrawer.classList.remove('active');
    });

    window.addEventListener('click', (e) => {
      if (!e.target.closest('.nav-drawer') && !e.target.closest('.menu-button')) {
        navDrawer.classList.remove('active');
      }
      if (!e.target.closest('.profile-drawer') && !e.target.closest('.profile-circle')) {
        profileDrawer.classList.remove('active');
      }
    });

    profileDrawer.addEventListener('click', (e) => {
      e.stopPropagation();
    });

    // Search Bar Functionality
    const searchInput = document.querySelector('.search-bar');
    searchInput.addEventListener('input', function() {
      const filter = this.value.toLowerCase();
      const clientItems = document.querySelectorAll('.client-item');
      clientItems.forEach(item => {
        const name = item.querySelector('.client-name').textContent.toLowerCase();
        item.style.display = name.indexOf(filter) > -1 ? "" : "none";
      });
    });
  </script>
</body>
</html>
