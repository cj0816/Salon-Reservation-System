<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// Redirect if not staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: /SALON/login.php');
    exit;
}

// Function to get user initials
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

// Handle appointment actions (approve/decline)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $bookingId = $_POST['booking_id'];
        try {
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
            $stmt->execute([$bookingId]);
            $_SESSION['success'] = "Appointment approved.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating appointment: " . $e->getMessage();
        }
        header("Location: appointments.php");
        exit;
    } elseif (isset($_POST['decline_appointment'])) {
        $bookingId = $_POST['booking_id'];
        try {
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            $stmt->execute([$bookingId]);
            $_SESSION['success'] = "Appointment declined.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error declining appointment: " . $e->getMessage();
        }
        header("Location: appointments.php");
        exit;
    }
}

// --- Build Query with Optional Date and Time Filter ---
$params = [];
$filterClause = "";

// Date Filter
if (isset($_GET['filter_date']) && $_GET['filter_date'] !== '') {
    $filterClause .= " AND DATE(b.booking_date) = ?";
    $params[] = $_GET['filter_date'];
}

// Time Filter
if (isset($_GET['start_time'], $_GET['end_time']) && $_GET['start_time'] !== '' && $_GET['end_time'] !== '') {
    $filterClause .= " AND TIME(b.booking_date) BETWEEN ? AND ?";
    $params[] = $_GET['start_time'];
    $params[] = $_GET['end_time'];
}

// Restrict the query to only bookings assigned to the logged in staff
$sql = "
    SELECT b.*,
           u.fullname AS client_name,
           r.name AS service_name,
           su.fullname AS staff_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN resources r ON b.service_id = r.id
    LEFT JOIN users su ON b.staff_id = su.id
    WHERE b.staff_id = ? $filterClause
    ORDER BY b.booking_date ASC
";

// Merge the staff_id (from session) with any filter parameters
$params = array_merge([$_SESSION['user_id']], $params);

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Appointments</title>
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
    /* Right Nav: Filter Icon & Profile Circle */
    .right-nav {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .fa-filter {
      font-size: 24px;
      cursor: pointer;
      color: #333;
      transition: 0.2s;
    }
    .fa-filter:hover {
      transform: scale(1.1);
      color: #C061FF;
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
    /* Heading + Filter Icon Row */
    .appointments-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }
    .appointments-header h2 {
      font-size: 20px;
      font-weight: 600;
      color: #202124;
      text-transform: uppercase;
      letter-spacing: 0.5px;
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
      z-index: 1000;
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
    /* Table Styling */
    table {
      width: 100%;
      border-collapse: collapse;
      position: relative;
      margin-top: 1rem;
    }
    th, td {
      padding: 8px;
      text-align: left;
      border-bottom: 1px solid #eee;
    }
    th {
      border-bottom: 2px solid #ddd;
    }
    tbody tr {
      background-color: #fff;
    }
    /* Flex container for status column */
    .status-col {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .action-btn {
      border: none;
      border-radius: 50%;
      width: 30px;
      height: 30px;
      font-size: 18px;
      cursor: pointer;
      margin-left: 8px;
    }
    .check-btn {
      background-color: #28a745;
      color: white;
    }
    .decline-btn {
      background-color: #dc3545;
      color: white;
    }
    /* Status Styles */
    .appointment-status {
      font-weight: bold;
      margin-right: 8px;
    }
    .status-pending {
      color: #ff9800;
    }
    .status-approved {
      color: #4caf50;
    }
    /* Alert Messages */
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
  <!-- Top Nav -->
  <nav class="nav-container">
    <button class="menu-button" id="menuButton">☰</button>
    <div class="right-nav">
      <div class="profile-circle"><?= get_user_initials(); ?></div>
    </div>
  </nav>
  
  <!-- Navigation Drawer (Left) -->
  <div class="nav-drawer" id="navDrawer">
    <a href="home.php" class="nav-item">Dashboard</a>
    <a href="calendar.php" class="nav-item">Calendar</a>
    <a href="appointments.php" class="nav-item active">Appointments</a>
    <a href="reports.php" class="nav-item">Reports</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>
  
  <!-- Filter Drawer (Right) -->
  <div class="filter-drawer" id="filterDrawer">
    <div class="filter-drawer-header">
      <h2>Filter Appointments</h2>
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
      <a href="appointments.php" class="remove-filter">Remove Filter</a>
    </form>
  </div>
  
  <div class="content">
    <main class="main-content">
      <!-- Heading and Filter Icon on the same line -->
      <div class="appointments-header">
        <h2>Your Appointments</h2>
        <i class="fas fa-filter" id="filterIcon" title="Filter"></i>
      </div>
      
      <div class="dashboard-section">
        <h2 class="section-title">Appointments</h2>
        
        <?php if(isset($_SESSION['success'])): ?>
          <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
          <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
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
            <?php foreach ($appointments as $booking): ?>
            <tr>
              <td><?= htmlspecialchars($booking['client_name']) ?></td>
              <td><?= htmlspecialchars($booking['service_name']) ?></td>
              <td><?= date("m/d/Y", strtotime($booking['booking_date'])) ?></td>
              <td><?= date("h:i A", strtotime($booking['booking_date'])) ?></td>
              <td class="status-col">
                <span class="appointment-status <?= ($booking['status'] === 'pending' ? 'status-pending' : ($booking['status'] === 'confirmed' ? 'status-approved' : '')) ?>">
                  <?= ucfirst($booking['status']) ?>
                </span>
                <div>
                  <?php if ($booking['status'] === 'pending'): ?>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                      <button type="submit" name="update_status" class="action-btn check-btn">✔</button>
                    </form>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to decline this appointment?');">
                      <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                      <button type="submit" name="decline_appointment" class="action-btn decline-btn">✖</button>
                    </form>
                  <?php else: ?>
                    <button class="action-btn check-btn" disabled style="opacity: 0.5;">✔</button>
                    <button class="action-btn decline-btn" disabled style="opacity: 0.5;">✖</button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
  
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const menuButton = document.getElementById("menuButton");
      const navDrawer = document.getElementById("navDrawer");
      const filterIcon = document.getElementById("filterIcon");
      const filterDrawer = document.getElementById("filterDrawer");
      const closeFilter = document.getElementById("closeFilter");
      
      // Toggle navigation drawer (left)
      menuButton.addEventListener("click", function(e) {
        e.stopPropagation();
        navDrawer.classList.toggle("active");
      });
      document.addEventListener("click", function(e) {
        if (!e.target.closest("#navDrawer") && !e.target.closest("#menuButton")) {
          navDrawer.classList.remove("active");
        }
      });
      
      // Toggle filter drawer (right)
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
