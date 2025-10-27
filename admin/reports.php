<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/../db_config.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /SALON/login.php');
    exit;
}

/***********************************************
 * Build Filter Query
 ***********************************************/
$params = [];
$filterClause = "";

if (isset($_GET['filter_date']) && $_GET['filter_date'] !== '') {
    $filterClause .= " AND DATE(b.booking_date) = ?";
    $params[] = $_GET['filter_date'];
}

if (isset($_GET['start_time'], $_GET['end_time']) && $_GET['start_time'] !== '' && $_GET['end_time'] !== '') {
    $filterClause .= " AND TIME(b.booking_date) BETWEEN ? AND ?";
    $params[] = $_GET['start_time'];
    $params[] = $_GET['end_time'];
}

/***********************************************
 * Retrieve Confirmed Bookings for Admin/Staff
 ***********************************************/
$sql = "SELECT b.id, b.booking_date, r.name AS service_name, r.price, u.fullname AS staff_name
        FROM bookings b 
        JOIN resources r ON b.service_id = r.id 
        JOIN users u ON b.staff_id = u.id 
        WHERE b.status = 'confirmed' 
          AND u.role IN ('admin', 'staff')
          $filterClause
        ORDER BY b.booking_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$confirmedBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total revenue
$totalRevenue = 0;
foreach ($confirmedBookings as $booking) {
    $totalRevenue += $booking['price'];
}

/***********************************************
 * Helper Function: Get User Initials
 ***********************************************/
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
        } catch (PDOException $e) {
            return 'AD';
        }
    }
    return 'AD';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reports - Approved Bookings</title>
  <link rel="stylesheet" href="https://pro.fontawesome.com/releases/v6.0.0-beta3/css/all.css">
  <style>
    /* Reset and Base Styles */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Arial, sans-serif;
    }
    body {
      background-color: #f8f9fa;
    }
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
      z-index: 1100;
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
    /* Navigation Drawer (Left) */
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
      z-index: 1050;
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
    }
    .nav-item.active {
      background-color: rgba(255,255,255,0.2);
    }
    /* Profile Dropdown (Right) */
    .profile-drawer {
      position: absolute;
      right: 32px;
      top: 70px;
      background-color: #C061FF;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      border-radius: 8px;
      padding: 16px;
      display: none;
      z-index: 1100;
      min-width: 150px;
      text-align: center;
    }
    .profile-drawer.active {
      display: block;
    }
    .profile-drawer .nav-item {
      border: none;
      padding: 8px 0;
      text-transform: none;
      text-align: center;
    }
    /* Filter Drawer (Right) */
    .filter-drawer {
      position: fixed;
      right: -300px;
      top: 0;
      width: 300px;
      height: 100%;
      background: #C061FF;
      box-shadow: -3px 0 8px rgba(0,0,0,0.1);
      transition: 0.3s;
      z-index: 1100;
      padding: 1rem;
    }
    .filter-drawer.active {
      right: 0;
    }
    .filter-drawer-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 1rem;
    }
    .filter-drawer-header h2 {
      font-size: 18px;
      font-weight: 600;
      color: #fff;
      margin: 0;
    }
    .close-filter {
      background: none;
      border: none;
      font-size: 24px;
      cursor: pointer;
      color: #fff;
    }
    .filter-form {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    .filter-form label {
      font-weight: 600;
      color: #fff;
    }
    .filter-form input[type="date"],
    .filter-form input[type="time"] {
      padding: 0.5rem;
      border: 2px solid #ddd;
      border-radius: 4px;
      font-size: 1rem;
      transition: border-color 0.3s ease;
    }
    .filter-form input[type="date"]:focus,
    .filter-form input[type="time"]:focus {
      border-color: #FFC5D3;
      outline: none;
    }
    .filter-form button {
      background: #28a745;
      color: white;
      padding: 0.5rem 1rem;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 1rem;
      transition: transform 0.2s;
      margin-top: 0.5rem;
    }
    .filter-form button:hover {
      transform: translateY(-2px);
    }
    .remove-filter {
      background: #dc3545;
      color: white;
      padding: 0.5rem 1rem;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 1rem;
      transition: transform 0.2s;
      text-decoration: none;
      margin-top: 0.5rem;
      display: block;
      text-align: center;
    }
    .remove-filter:hover {
      transform: translateY(-2px);
    }
    /* Main Content */
    .content {
      margin-top: 80px;
      padding: 24px;
      background-color: #fff;
      min-height: calc(100vh - 80px);
    }
    .reports-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }
    .reports-header h2 {
      font-size: 20px;
      font-weight: 600;
      color: #202124;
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
  
  <!-- Navigation Drawer (Left) -->
  <div class="nav-drawer" id="navDrawer">
    <a href="dashboard.php" class="nav-item">Dashboard</a>
    <a href="clients.php" class="nav-item">Clients</a>
    <a href="resources.php" class="nav-item">Resources Center</a>
    <a href="reports.php" class="nav-item active">Reports</a>
  </div>
  
  <!-- Profile Dropdown -->
  <div class="profile-drawer" id="profileDrawer">
    <a href="members.php" class="nav-item">Members</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>
  
  <!-- Filter Drawer (Right) -->
  <div class="filter-drawer" id="filterDrawer">
    <div class="filter-drawer-header">
      <h2>Filter Ledger</h2>
      <button class="close-filter" id="closeFilter">&times;</button>
    </div>
    <form class="filter-form" method="GET" action="">
      <label for="filter_date">Date:</label>
      <input type="date" id="filter_date" name="filter_date" value="<?= isset($_GET['filter_date']) ? htmlspecialchars($_GET['filter_date']) : '' ?>">
      
      <label for="start_time">Start Time:</label>
      <input type="time" id="start_time" name="start_time" value="<?= isset($_GET['start_time']) ? htmlspecialchars($_GET['start_time']) : '' ?>">
      
      <label for="end_time">End Time:</label>
      <input type="time" id="end_time" name="end_time" value="<?= isset($_GET['end_time']) ? htmlspecialchars($_GET['end_time']) : '' ?>">
      
      <button type="submit">Apply Filter</button>
      <a href="reports.php" class="remove-filter">Remove Filter</a>
    </form>
  </div>
  
  <!-- Main Content -->
  <div class="content">
    <div class="reports-header">
      <h2>Approved Bookings Ledger</h2>
      <i class="fas fa-filter" id="filterIcon" title="Filter"></i>
    </div>
    <div class="dashboard-section">
      <?php if(count($confirmedBookings) > 0): ?>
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
            <?php foreach($confirmedBookings as $booking): ?>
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
        <p>No approved bookings found for admin/staff users.</p>
      <?php endif; ?>
    </div>
  </div>
  
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      // Toggle Navigation Drawer (Left)
      const menuButton = document.getElementById("menuButton");
      const navDrawer = document.getElementById("navDrawer");
      menuButton.addEventListener("click", function(e) {
        e.stopPropagation();
        navDrawer.classList.toggle("active");
      });
      document.addEventListener("click", function(e) {
        if (!e.target.closest("#navDrawer") && !e.target.closest("#menuButton")) {
          navDrawer.classList.remove("active");
        }
      });
      
      // Toggle Profile Dropdown
      const profileCircle = document.querySelector(".profile-circle");
      const profileDrawer = document.getElementById("profileDrawer");
      profileCircle.addEventListener("click", function(e) {
        e.stopPropagation();
        profileDrawer.classList.toggle("active");
        navDrawer.classList.remove("active");
      });
      document.addEventListener("click", function(e) {
        if (!e.target.closest("#profileDrawer") && !e.target.closest(".profile-circle")) {
          profileDrawer.classList.remove("active");
        }
      });
      
      // Toggle Filter Drawer (Right)
      const filterIcon = document.getElementById("filterIcon");
      const filterDrawer = document.getElementById("filterDrawer");
      const closeFilter = document.getElementById("closeFilter");
      filterIcon.addEventListener("click", function(e) {
        e.stopPropagation();
        filterDrawer.classList.toggle("active");
      });
      closeFilter.addEventListener("click", function(e) {
        e.stopPropagation();
        filterDrawer.classList.remove("active");
      });
      document.addEventListener("click", function(e) {
        if (!e.target.closest("#filterDrawer") && !e.target.closest("#filterIcon")) {
          filterDrawer.classList.remove("active");
        }
      });
    });
  </script>
</body>
</html>
