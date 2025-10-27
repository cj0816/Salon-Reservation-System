<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// Ensure the user is logged in and is a staff member.
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: /SALON/login.php');
    exit;
}

// Retrieve total bookings for this staff member
function get_total_bookings_staff($staff_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE staff_id = ?");
    $stmt->execute([$staff_id]);
    return $stmt->fetchColumn();
}

// Retrieve upcoming appointments for this staff member
function get_upcoming_appointments_staff($staff_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE staff_id = ? AND booking_date >= CURDATE() AND status IN ('confirmed', 'pending')");
    $stmt->execute([$staff_id]);
    return $stmt->fetchColumn();
}

// Retrieve recent bookings assigned to this staff member
function get_recent_bookings_staff($staff_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT b.*, u.fullname AS client_name, r.name AS service_name
                           FROM bookings b
                           JOIN users u ON b.user_id = u.id
                           JOIN resources r ON b.service_id = r.id
                           WHERE b.staff_id = ?
                           ORDER BY b.booking_date DESC LIMIT 5");
    $stmt->execute([$staff_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get the initials of the logged-in user for the profile circle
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
            return $initials ?: 'ST';
        } catch(PDOException $e) {
            return 'ST';
        }
    }
    return 'ST';
}

$staff_id = $_SESSION['user_id'];
$totalBookings       = get_total_bookings_staff($staff_id);
$upcomingAppointments = get_upcoming_appointments_staff($staff_id);
$recentBookings      = get_recent_bookings_staff($staff_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Staff Dashboard</title>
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
    .profile-circle {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background-color: #1a73e8;
      /* No pointer cursor so it appears not clickable */
      cursor: default;
      border: 2px solid #dcdcdc;
      transition: transform 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 500;
      color: white;
    }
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
    .nav-item:hover {
      background-color: rgba(255,255,255,0.1);
      text-decoration: none;
    }
    .nav-item.active {
      background-color: rgba(255,255,255,0.2);
    }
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
    /* Recent Appointments Table */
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
    .alert {
      padding: 12px;
      margin-bottom: 16px;
      border-radius: 4px;
    }
    .alert-success { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
    .alert-error { background-color: #ffebee; color: #d32f2f; border: 1px solid #ffcdd2; }
  </style>
</head>
<body>
  <nav class="nav-container">
    <button class="menu-button" id="menuButton">☰</button>
    <!-- Profile circle is displayed, but not clickable -->
    <div class="profile-circle"><?= get_user_initials() ?></div>
  </nav>

  <!-- Navigation Drawer -->
  <div class="nav-drawer" id="navDrawer">
    <a href="home.php" class="nav-item active">Dashboard</a>
    <a href="calendar.php" class="nav-item">Calendar</a>
    <a href="appointments.php" class="nav-item">Appointments</a>
    <a href="reports.php" class="nav-item">Reports</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <div class="content">
    <!-- Dashboard Overview Section -->
    <div class="dashboard-section">
      <h2 class="section-title">Dashboard Overview</h2>
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-title">Total Appointments</div>
          <div class="stat-value"><?= number_format(get_total_bookings_staff($staff_id)) ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-title">Upcoming Appointments</div>
          <div class="stat-value"><?= number_format(get_upcoming_appointments_staff($staff_id)) ?></div>
        </div>
      </div>
    </div>

    <!-- Recent Appointments Section -->
    <div class="dashboard-section">
      <h2 class="section-title">Recent Appointments</h2>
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
            <?php foreach ($recentBookings as $booking): ?>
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

      // Toggle navigation drawer
      menuButton.addEventListener('click', (e) => {
          e.stopPropagation();
          navDrawer.classList.toggle('active');
      });

      // Close drawer if clicking outside
      document.addEventListener('click', (e) => {
          if (!e.target.closest('#navDrawer') && !e.target.closest('#menuButton')) {
              navDrawer.classList.remove('active');
          }
      });
    });
  </script>
</body>
</html>
