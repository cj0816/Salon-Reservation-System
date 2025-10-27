<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once __DIR__ . '/../db_config.php';

// Ensure a client is logged in.
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Retrieve only bookings created by the logged‑in user.
$stmt = $pdo->prepare("
    SELECT b.*, 
           r.name AS service_name,
           DATE_FORMAT(b.booking_date, '%m/%d/%Y') AS booking_date_formatted,
           DATE_FORMAT(b.booking_date, '%h:%i %p') AS booking_time_formatted,
           CASE 
               WHEN b.status = 'pending' THEN 'status-pending'
               WHEN b.status = 'confirmed' THEN 'status-approved'
               WHEN b.status = 'cancelled' THEN 'status-canceled'
               ELSE ''
           END AS status_class
    FROM bookings b 
    JOIN resources r ON b.service_id = r.id 
    WHERE b.user_id = ? 
    ORDER BY b.booking_date DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>History</title>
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
    /* Top Navigation (Pink Bar) */
    .nav-container {
      display: flex;
      align-items: center;
      gap: 16px;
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
    .nav-title {
      font-size: 18px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #000;
    }
    /* Side Navigation Drawer (Purple) */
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
    .section-title {
      color: #202124;
      margin-bottom: 20px;
      font-size: 20px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    /* Reservation List & Status */
    .reservation-list {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }
    .reservation-item {
      background-color: #FFC5D3;
      border-radius: 8px;
      padding: 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    .reservation-details {
      font-size: 16px;
      color: #000;
    }
    .status-badge {
      padding: 6px 12px;
      border-radius: 4px;
      color: #fff;
      font-size: 14px;
      font-weight: 600;
      text-transform: uppercase;
    }
    .status-pending {
      background-color: #ffa500;
    }
    .status-approved {
      background-color: #28a745;
    }
    .status-canceled {
      background-color: #dc3545;
    }
    /* Responsive Adjustments */
    @media (max-width: 600px) {
      .reservation-item {
        flex-direction: column;
        align-items: flex-start;
      }
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <button class="menu-button">☰</button>
  </nav>

  <!-- Side Navigation Drawer -->
  <div class="nav-drawer" id="sideDrawer">
    <a href="profile.php" class="nav-item">Profile</a>
    <a href="services.php" class="nav-item">Services</a>
    <a href="history.php" class="nav-item active">History</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="content">
    <div class="dashboard-section">
      <h2 class="section-title">Your Reservations</h2>
      <div class="reservation-list">
        <?php if (!empty($bookings)): ?>
          <?php foreach ($bookings as $booking): ?>
            <div class="reservation-item">
              <div class="reservation-details">
                <strong>Reservation #<?= htmlspecialchars($booking['id']) ?></strong><br />
                Service: <?= htmlspecialchars($booking['service_name']) ?><br />
                Date: <?= htmlspecialchars($booking['booking_date_formatted']) ?><br />
                Time: <?= htmlspecialchars($booking['booking_time_formatted']) ?>
              </div>
              <div class="status-badge <?= $booking['status_class'] ?>">
                <?= ucfirst($booking['status']) ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p>No reservations found.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script>
    // Toggle side navigation drawer.
    const menuButton = document.querySelector('.menu-button');
    const sideDrawer = document.getElementById('sideDrawer');
    menuButton.addEventListener('click', () => {
      sideDrawer.classList.toggle('active');
    });
    window.addEventListener('click', (e) => {
      if (!e.target.closest('#sideDrawer') && !e.target.closest('.menu-button')) {
        sideDrawer.classList.remove('active');
      }
    });
  </script>
</body>
</html>
