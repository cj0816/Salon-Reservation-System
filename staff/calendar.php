<?php
session_start();
require_once __DIR__ . '/../db_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$staff_id = $_SESSION['user_id'];
$message = '';

// Use the same logic as home.php to get user initials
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

// Get user initials using the function above
$initials = get_user_initials();

// Process delete request for availability
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_availability'])) {
    $delete_id = $_POST['availability_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM availability WHERE id = ? AND staff_id = ?");
        $stmt->execute([$delete_id, $staff_id]);
        $message = "Availability deleted successfully.";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Process form submission for updating availability
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_availability'])) {
    $date = DateTime::createFromFormat('Y-m-d', $_POST['date']);
    $time = DateTime::createFromFormat('H:i', $_POST['time']);
    
    if ($date && $time) {
        $formatted_date = $date->format('F j');
        $formatted_time = $time->format('g:i A');
        $available = isset($_POST['available']) ? 1 : 0;

        try {
            $stmt = $pdo->prepare("INSERT INTO availability 
                (staff_id, month, day, time, available) 
                VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $staff_id,
                $date->format('F'),
                $date->format('j'),
                $formatted_time,
                $available
            ]);
            $message = "Availability updated for {$formatted_date} at {$formatted_time}";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    } else {
        $message = "Invalid date or time format";
    }
}

// Get existing availability
$stmt = $pdo->prepare("SELECT * FROM availability 
                      WHERE staff_id = ? 
                      ORDER BY created_at DESC");
$stmt->execute([$staff_id]);
$availability = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Salon Reservation System - Calendar</title>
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
    /* Top Navigation (Gradient Bar) */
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
    .right-nav {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    /* Updated Profile Circle: not clickable */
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
    /* Navigation Drawer (Purple) */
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
    .main-content {
      margin-top: 80px; /* account for fixed top nav */
      padding: 20px;
    }
    /* Availability Form Styles */
    .availability-form {
      max-width: 600px;
      margin: 1rem auto;
      padding: 2rem;
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .form-group {
      margin-bottom: 1.5rem;
      display: grid;
      gap: 0.5rem;
    }
    label {
      font-weight: 600;
      color: #333;
    }
    input[type="date"],
    input[type="time"] {
      padding: 0.8rem;
      border: 2px solid #ddd;
      border-radius: 8px;
      font-size: 1rem;
      transition: border-color 0.3s ease;
    }
    input[type="date"]:focus,
    input[type="time"]:focus {
      border-color: #C061FF;
      outline: none;
    }
    .availability-toggle {
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    .toggle-switch {
      position: relative;
      display: inline-block;
      width: 60px;
      height: 34px;
    }
    .toggle-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    .toggle-slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 34px;
    }
    .toggle-slider:before {
      position: absolute;
      content: "";
      height: 26px;
      width: 26px;
      left: 4px;
      bottom: 4px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }
    input:checked + .toggle-slider {
      background-color: #C061FF;
    }
    input:checked + .toggle-slider:before {
      transform: translateX(26px);
    }
    .submit-btn {
      background: #C061FF;
      color: white;
      padding: 1rem 2rem;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-size: 1rem;
      transition: transform 0.2s;
    }
    .submit-btn:hover {
      transform: translateY(-2px);
    }
    .availability-list {
      margin-top: 2rem;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .availability-item {
      padding: 1rem;
      border-bottom: 1px solid #eee;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .availability-item:last-child {
      border-bottom: none;
    }
    .status-indicator {
      display: inline-block;
      padding: 0.25rem 0.75rem;
      border-radius: 20px;
      font-weight: 500;
    }
    .available {
      background: #e0ffe0;
      color: #2e7d32;
    }
    .unavailable {
      background: #FFC5D3;
      color: #c62828;
    }
    .message {
      max-width: 600px;
      margin: 1rem auto;
      padding: 0.75rem;
      background: #d9edf7;
      border: 1px solid #bce8f1;
      border-radius: 8px;
      color: #31708f;
    }
    .delete-btn {
      background: #c62828;
      color: white;
      border: none;
      padding: 0.5rem 1rem;
      border-radius: 4px;
      cursor: pointer;
      font-size: 0.9rem;
      transition: background 0.2s;
    }
    .delete-btn:hover {
      background: #a11b1b;
    }
    .delete-form {
      margin: 0;
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <button class="menu-button" id="menuBtn">☰</button>
    <div class="right-nav">
      <div class="profile-circle"><?= $initials ?></div>
    </div>
  </nav>

  <!-- Navigation Drawer -->
  <div class="nav-drawer" id="navDrawer">
    <a href="home.php" class="nav-item">Dashboard</a>
    <a href="calendar.php" class="nav-item active">Calendar</a>
    <a href="appointments.php?staff_id=<?= $staff_id ?>" class="nav-item">Appointments</a>
    <a href="reports.php" class="nav-item">Reports</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <!-- Main Content -->
  <main class="main-content">
    <h2>Manage Your Availability</h2>
    
    <?php if ($message): ?>
      <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form class="availability-form" method="POST">
      <div class="form-group">
        <label>Date</label>
        <input type="date" name="date" required 
               min="<?= date('Y-m-d') ?>" 
               value="<?= date('Y-m-d') ?>">
      </div>

      <div class="form-group">
        <label>Time Slot</label>
        <input type="time" name="time" required 
               min="09:00" max="16:00" step="1800">
      </div>

      <div class="form-group">
        <label>Availability Status</label>
        <div class="availability-toggle">
          <div class="toggle-switch">
            <input type="checkbox" name="available" checked>
            <span class="toggle-slider"></span>
          </div>
          <span>Mark as Available</span>
        </div>
      </div>

      <button type="submit" name="submit_availability" class="submit-btn">
        Save Availability
      </button>
    </form>

    <div class="availability-list">
      <?php if (count($availability) > 0): ?>
        <?php foreach ($availability as $entry): ?>
          <div class="availability-item">
            <div>
              <strong><?= htmlspecialchars($entry['month']) ?> <?= $entry['day'] ?></strong>
              <span>at <?= htmlspecialchars($entry['time']) ?></span>
              <span class="status-indicator <?= $entry['available'] ? 'available' : 'unavailable' ?>">
                <?= $entry['available'] ? 'Available' : 'Unavailable' ?>
              </span>
            </div>
            <form class="delete-form" method="POST" onsubmit="return confirm('Are you sure you want to delete this entry?');">
              <input type="hidden" name="availability_id" value="<?= $entry['id'] ?>">
              <button type="submit" name="delete_availability" class="delete-btn">Delete</button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="no-data">No availability entries found</div>
      <?php endif; ?>
    </div>
  </main>

  <script>
    // Toggle Navigation Drawer
    const menuBtn = document.getElementById('menuBtn');
    const navDrawer = document.getElementById('navDrawer');
    menuBtn.addEventListener('click', () => {
      navDrawer.classList.toggle('active');
    });
    window.addEventListener('click', (e) => {
      if (!e.target.closest('#navDrawer') && !e.target.closest('#menuBtn')) {
        navDrawer.classList.remove('active');
      }
    });
  </script>
</body>
</html>
