<?php
session_start();
require_once __DIR__ . '/../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /SALON/login.php');
    exit;
}

function get_total_bookings() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
    return $stmt->fetchColumn();
}

function get_upcoming_appointments() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings 
                           WHERE booking_date >= CURDATE() 
                             AND status IN ('confirmed', 'pending')");
    $stmt->execute();
    return $stmt->fetchColumn();
}

function get_active_staff() {
    global $pdo;
    // Count admin users with active status
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'");
    return $stmt->fetchColumn();
}

function get_recent_bookings() {
    global $pdo;
    // Join users for client and staff; b.service_id now references resources(id)
    $stmt = $pdo->query("SELECT b.*,
                              u.fullname AS client_name,
                              r.name AS service_name,
                              su.fullname AS staff_name
                         FROM bookings b
                         JOIN users u ON b.user_id = u.id
                         JOIN resources r ON b.service_id = r.id
                         LEFT JOIN users su ON b.staff_id = su.id
                         ORDER BY b.booking_date DESC LIMIT 5");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_user_initials() {
    if (isset($_SESSION['user_id'])) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $name = $stmt->fetchColumn();
            $names = explode(' ', $name);
            $initials = '';
            if (!empty($names[0])) {
                $initials .= strtoupper($names[0][0]);
            }
            if (!empty($names[1])) {
                $initials .= strtoupper($names[1][0]);
            }
            return $initials ?: 'AD';
        } catch(PDOException $e) {
            return 'AD';
        }
    }
    return 'AD';
}

// Retrieve recent bookings data
$recentBookings = get_recent_bookings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Home Dashboard</title>
  <style>
    /* Reset & Base Styles */
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
    body { background-color: #f8f9fa; }
    /* Top Navigation */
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
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .menu-button { 
      cursor: pointer; 
      padding: 8px; 
      border: none; 
      background: none; 
      font-size: 24px; 
      color: #000; 
    }
    .dashboard-title {
      font-size: 20px;
      font-weight: 600;
      color: #000;
      margin-left: 16px;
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
    .profile-circle:hover { transform: scale(1.1); }
    /* Navigation Drawer */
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
    .nav-drawer.active { left: 0; }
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
    .nav-item:hover { background-color: rgba(255,255,255,0.1); text-decoration: none; }
    .nav-item.active { background-color: rgba(255,255,255,0.2); }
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
    .profile-drawer.active { display: block; }
    /* Main Content */
    .content { margin-top: 70px; padding: 24px; }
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
    /* Statistics Grid */
    .stats-grid {
      display: grid; 
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 24px;
    }
    .stat-card {
      background: #fff; 
      padding: 20px; 
      border-radius: 8px;
      border-left: 4px solid #C061FF;
    }
    .stat-title { color: #5f6368; font-size: 14px; margin-bottom: 8px; }
    .stat-value { color: #202124; font-size: 24px; font-weight: 600; }
    /* Recent Bookings Table */
    .recent-bookings table {
      width: 100%; 
      border-collapse: collapse; 
      margin-top: 20px;
    }
    .recent-bookings th,
    .recent-bookings td {
      padding: 12px; 
      text-align: left; 
      border-bottom: 1px solid #eee;
    }
    .recent-bookings th { background-color: #f8f9fa; }
    .status-indicator {
      display: inline-block; 
      padding: 4px 8px; 
      border-radius: 12px; 
      font-size: 12px;
    }
    .status-confirmed { background: #e0f7e9; color: #2e7d32; }
    .status-pending { background: #fff4e5; color: #f57c00; }
    .status-cancelled { background: #ffebee; color: #d32f2f; }
    /* Alerts */
    .alert { padding: 12px; margin-bottom: 16px; border-radius: 4px; }
    .alert-success { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
    .alert-error { background-color: #ffebee; color: #d32f2f; border: 1px solid #ffcdd2; }
    /* Responsive */
    @media (max-width: 600px) {
      .search-bar { width: 120px; }
    }
  </style>
</head>
<body>
  <nav class="nav-container">
    <div style="display: flex; align-items: center;">
      <button class="menu-button" id="menuButton">☰</button>
      <span class="dashboard-title">ADMIN DASHBOARD</span>
    </div>
    <div class="profile-circle"><?= get_user_initials() ?></div>
  </nav>

  <!-- Navigation Drawer -->
  <div class="nav-drawer" id="navDrawer">
    <a href="dashboard.php" class="nav-item active">Dashboard</a>
    <a href="clients.php" class="nav-item">Clients</a>
    <a href="resources.php" class="nav-item">Resources Center</a>
    <a href="reports.php" class="nav-item">Reports</a>
  </div>

  <!-- Profile Drawer -->
  <div class="profile-drawer" id="profileDrawer">
    <a href="members.php" class="nav-item">Members</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <div class="content">
    <!-- Dashboard Overview Section -->
    <div class="dashboard-section">
      <h2 class="section-title">Dashboard Overview</h2>
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-title">Total Bookings</div>
          <div class="stat-value"><?= number_format(get_total_bookings()) ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-title">Upcoming</div>
          <div class="stat-value"><?= number_format(get_upcoming_appointments()) ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-title">Active Staff</div>
          <div class="stat-value"><?= number_format(get_active_staff()) ?></div>
        </div>
      </div>
    </div>

    <!-- Recent Bookings Section (No Action Buttons) -->
    <div class="dashboard-section">
      <h2 class="section-title">Recent Bookings</h2>
      <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
      <?php endif; ?>
      <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
      <?php endif; ?>
      <div class="recent-bookings">
        <table>
          <thead>
            <tr>
              <th>Client</th>
              <th>Service</th>
              <th>Date</th>
              <th>Time</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (get_recent_bookings() as $booking): ?>
            <tr>
              <td><?= htmlspecialchars($booking['client_name']) ?></td>
              <td><?= htmlspecialchars($booking['service_name']) ?></td>
              <td><?= date("m/d/Y", strtotime($booking['booking_date'])) ?></td>
              <td><?= date("h:i A", strtotime($booking['booking_date'])) ?></td>
              <td>
                <span class="status-indicator <?= ($booking['status'] === 'pending' ? 'status-pending' : ($booking['status'] === 'confirmed' ? 'status-confirmed' : 'status-cancelled')) ?>">
                  <?= ucfirst($booking['status']) ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const menuButton = document.getElementById('menuButton');
      const navDrawer = document.getElementById('navDrawer');
      const profileCircle = document.querySelector('.profile-circle');
      const profileDrawer = document.getElementById('profileDrawer');

      // Toggle navigation drawer
      menuButton.addEventListener('click', (e) => {
          e.stopPropagation();
          navDrawer.classList.toggle('active');
          if (profileDrawer.classList.contains('active')) {
              profileDrawer.classList.remove('active');
          }
      });

      // Toggle profile drawer
      profileCircle.addEventListener('click', (e) => {
          e.stopPropagation();
          profileDrawer.classList.toggle('active');
          navDrawer.classList.remove('active');
      });

      // Close drawers if clicking outside
      document.addEventListener('click', (e) => {
          if (!e.target.closest('#navDrawer') && !e.target.closest('#menuButton')) {
              navDrawer.classList.remove('active');
          }
          if (!e.target.closest('#profileDrawer') && !e.target.closest('.profile-circle')) {
              profileDrawer.classList.remove('active');
          }
      });
    });
  </script>
</body>
</html>
