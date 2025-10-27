<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// Ensure the user is logged in and is a staff member
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: /SALON/login.php');
    exit;
}

// Function to get the initials from the user's full name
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

// Query to get the staff member's full name based on their email
$staffName = '';
try {
    $stmtName = $pdo->prepare("SELECT fullname FROM users WHERE email = ? LIMIT 1");
    $stmtName->execute([$_SESSION['user_email']]);
    $staffName = $stmtName->fetchColumn() ?: '';
} catch(PDOException $e) {
    $staffName = '';
}

// Retrieve confirmed bookings for the logged in staff only based on their email
$stmt = $pdo->prepare("
    SELECT b.id, b.booking_date, r.name AS service_name, r.price, u.fullname AS staff_name
    FROM bookings b
    JOIN resources r ON b.service_id = r.id
    JOIN users u ON b.staff_id = u.id
    WHERE b.status = 'confirmed'
      AND u.email = ?
    ORDER BY b.booking_date DESC
");
$stmt->execute([$_SESSION['user_email']]);
$confirmedBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total revenue for the staff's confirmed bookings
$totalRevenue = 0;
foreach ($confirmedBookings as $booking) {
    $totalRevenue += $booking['price'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Reports - Earnings</title>
  <style>
    /***********************************************
     * Reset and Base Styles
     ***********************************************/
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Arial, sans-serif;
    }
    body {
      background-color: #f8f9fa;
    }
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
    .right-nav {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .profile-circle {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background-color: #1a73e8;
      cursor: default;
      border: 2px solid #dcdcdc;
      transition: transform 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 500;
      color: white;
    }
    .profile-circle:hover {
      transform: scale(1.0);
    }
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
      text-decoration: none;
    }
    .nav-item.active {
      background-color: rgba(255, 255, 255, 0.2);
    }
    /* Main Content */
    .content {
      margin-top: 70px;
      padding: 24px;
      transition: margin-left 0.3s;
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
    /* Ledger Table Styles */
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 16px;
    }
    th, td {
      padding: 12px 8px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    th {
      background-color: #f2f2f2;
    }
    .total {
      font-weight: bold;
      font-size: 18px;
      margin-top: 16px;
      text-align: right;
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <button class="menu-button" id="menuButton">☰</button>
    <div class="right-nav">
      <div class="profile-circle"><?= get_user_initials(); ?></div>
    </div>
  </nav>

  <!-- Side Navigation Drawer -->
  <div class="nav-drawer" id="sideDrawer">
    <a href="home.php" class="nav-item">Home</a>
    <a href="calendar.php" class="nav-item">Calendar</a>
    <a href="appointments.php" class="nav-item">Appointments</a>
    <a href="reports.php" class="nav-item active">Reports</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="content">
    <div class="dashboard-section">
      <!-- Instead of staff email, show staffName -->
      <h2 class="section-title">Earnings Ledger for <?= htmlspecialchars($staffName); ?></h2>
      <div class="reports-layout">
        <!-- Ledger Table -->
        <div class="reports-main-box" style="width:100%; background-color:#fff; padding:16px;">
          <?php if (count($confirmedBookings) > 0): ?>
            <table>
              <thead>
                <tr>
                  <th>Appointment ID</th>
                  <th>Booking Date</th>
                  <th>Service</th>
                  <th>Staff</th>
                  <th>Price (₱)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($confirmedBookings as $booking): ?>
                  <tr>
                    <td><?= htmlspecialchars($booking['id']) ?></td>
                    <td><?= date('M d, Y h:i A', strtotime($booking['booking_date'])) ?></td>
                    <td><?= htmlspecialchars($booking['service_name']) ?></td>
                    <td><?= htmlspecialchars($booking['staff_name']) ?></td>
                    <td><?= number_format($booking['price'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <div class="total">Total Revenue: ₱<?= number_format($totalRevenue, 2) ?></div>
          <?php else: ?>
            <p>No approved appointments found for your account.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Toggle Navigation Drawer
    document.addEventListener("DOMContentLoaded", function() {
      const menuButton = document.querySelector(".menu-button");
      const navDrawer = document.getElementById("sideDrawer");

      menuButton.addEventListener("click", function(e) {
        e.stopPropagation();
        navDrawer.classList.toggle("active");
      });

      document.addEventListener("click", function(e) {
        if (!e.target.closest("#sideDrawer") && !e.target.closest(".menu-button")) {
          navDrawer.classList.remove("active");
        }
      });
    });
  </script>
</body>
</html>
