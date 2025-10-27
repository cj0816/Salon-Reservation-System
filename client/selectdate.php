<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// Ensure a staff is selected; otherwise, redirect back.
if (!isset($_GET['staff_id'])) {
    header("Location: selectingstaff.php");
    exit();
}

$staff_id = $_GET['staff_id'];

// Optionally, retrieve expertise for redirection.
$expertiseRedirect = isset($_GET['expertise']) ? trim($_GET['expertise']) : '';

// Process form submission: store selected availability IDs in session and redirect to checkout.php.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selected_availabilities'])) {
    $_SESSION['selectedAvailabilities'] = $_POST['selected_availabilities'];
    header("Location: checkout.php");
    exit();
}

// Query only those availability slots that are marked available
// and that do NOT have a corresponding booking.
$query = "
    SELECT a.*
    FROM availability a
    LEFT JOIN bookings b 
        ON a.staff_id = b.staff_id
        AND MONTHNAME(b.booking_date) = a.month
        AND DAY(b.booking_date) = a.day
        AND DATE_FORMAT(b.booking_date, '%l:%i %p') = a.time
    WHERE a.staff_id = ?
      AND a.available = 1
      AND b.id IS NULL
    ORDER BY FIELD(a.month, 'January','February','March','April','May','June','July','August','September','October','November','December'),
             a.day, a.time ASC
";
$stmt = $pdo->prepare($query);
$stmt->execute([$staff_id]);
$availabilities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// For display purposes, assume the current year.
$currentYear = date("Y");

// Flag indicating if there are any available slots.
$hasAvailability = (count($availabilities) > 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Select Date</title>
  <style>
    /* Reset and Base Styles */
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
    body { background-color: #f8f9fa; }
    /* Top Navigation (Pink Bar) */
    .nav-container {
      display: flex; align-items: center; justify-content: space-between;
      padding: 12px 24px; background: linear-gradient(90deg, #FFC5D3, #C061FF);
      position: fixed; width: 100%; top: 0; z-index: 1000; 
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .menu-button { cursor: pointer; padding: 8px; border: none; background: none; font-size: 24px; color: #000; }
    .nav-right { display: flex; align-items: center; gap: 8px; }
    .back-btn, .close-page { background: none; border: none; font-size: 24px; cursor: pointer; color: #000; }
    /* Side Navigation Drawer */
    .nav-drawer {
      position: fixed; left: -250px; top: 0; width: 250px; height: 100%;
      background-color: #C061FF; box-shadow: 2px 0 8px rgba(0,0,0,0.1);
      transition: 0.3s; padding-top: 70px; z-index: 999;
    }
    .nav-drawer.active { left: 0; }
    .nav-item {
      display: block; padding: 14px 24px; color: #fff; text-decoration: none;
      cursor: pointer; transition: 0.2s; font-size: 14px; text-transform: uppercase;
      letter-spacing: 0.5px; border-bottom: 1px solid rgba(255,255,255,0.2);
    }
    .nav-item:hover { background-color: rgba(255,255,255,0.1); text-decoration: none; }
    .nav-item.active { background-color: rgba(255,255,255,0.2); }
    /* Content */
    .content { margin-top: 70px; padding: 24px; }
    .dashboard-section {
      background-color: #fff; border-radius: 8px; padding: 24px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05); position: relative;
    }
    .section-title {
      color: #202124; margin-bottom: 20px; font-size: 20px; font-weight: 600;
      text-transform: uppercase; letter-spacing: 0.5px;
    }
    /* Date List Items */
    .date-list { display: flex; flex-direction: column; gap: 8px; }
    .date-item {
      background-color: #fff; border: 1px solid #C061FF; border-radius: 8px;
      display: flex; justify-content: space-between; align-items: center;
      padding: 12px; font-size: 16px; color: #000;
    }
    .date-item input[type="checkbox"] { width: 20px; height: 20px; cursor: pointer; }
    /* Confirm Button */
    .confirm-btn {
      display: block; margin: 24px auto 0; background-color: #28a745; color: #fff;
      border: none; border-radius: 8px; padding: 10px 16px; font-weight: 600;
      cursor: pointer; text-transform: uppercase; letter-spacing: 0.5px; font-size: 14px;
    }
    .confirm-btn:hover { background-color: #218838; }
    /* Modal Popup for No Available Slots */
    .modal {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0,0,0,0.5);
      align-items: center; justify-content: center;
      z-index: 2000;
    }
    .modal.active { display: flex; }
    .modal-content {
      background: #fff; padding: 20px; border-radius: 8px;
      text-align: center; max-width: 90%;
    }
    .modal-content p {
      margin-bottom: 20px; font-size: 16px; color: #333;
    }
    .modal-content button {
      padding: 10px 16px; border: none; border-radius: 8px;
      background-color: #28a745; color: #fff; cursor: pointer;
      text-transform: uppercase; letter-spacing: 0.5px; font-size: 14px;
    }
    .modal-content button:hover { background-color: #218838; }
    /* Responsive */
    @media (max-width: 600px) {
      .date-item { font-size: 14px; }
      .date-item input[type="checkbox"] { width: 18px; height: 18px; }
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <button class="menu-button">☰</button>
    <div class="nav-right">
      <button class="back-btn" onclick="window.location.href='selectingstaff.php?expertise=<?= urlencode($expertiseRedirect) ?>';">←</button>
      <button class="close-page" onclick="window.location.href='services.php';">✖</button>
    </div>
  </nav>

  <!-- Side Navigation Drawer -->
  <div class="nav-drawer" id="sideDrawer">
    <a href="profile.php" class="nav-item">Profile</a>
    <a href="services.php" class="nav-item">Services</a>
    <a href="history.php" class="nav-item">History</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="content">
    <div class="dashboard-section">
      <h2 class="section-title">Select Date</h2>
      <?php if ($hasAvailability): ?>
      <form method="POST" action="selectdate.php?staff_id=<?= urlencode($staff_id) ?>&expertise=<?= urlencode($expertiseRedirect) ?>">
        <div class="date-list">
          <?php foreach ($availabilities as $availability): 
            // Format a display string for each availability.
            $displayDate = htmlspecialchars("{$availability['month']} {$availability['day']}, {$currentYear} ({$availability['time']})");
          ?>
            <div class="date-item">
              <span><?= $displayDate ?></span>
              <input type="checkbox" name="selected_availabilities[]" value="<?= $availability['id'] ?>" id="avail<?= $availability['id'] ?>" />
            </div>
          <?php endforeach; ?>
        </div>
        <button type="submit" class="confirm-btn">Confirm</button>
      </form>
      <?php else: ?>
        <!-- No available slots; a message is shown (modal will appear) -->
        <p>No available dates found for this staff.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Modal Popup for No Available Slots -->
  <div class="modal" id="noAvailabilityModal">
    <div class="modal-content">
      <p>There are no longer available date and time slots for the selected staff.</p>
      <button id="modalConfirmBtn">OK</button>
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

    // If no availability exists, show the modal popup.
    <?php if (!$hasAvailability): ?>
      const modal = document.getElementById('noAvailabilityModal');
      modal.classList.add('active');
      document.getElementById('modalConfirmBtn').addEventListener('click', () => {
        // Redirect back to the staff selection page preserving expertise.
        window.location.href = 'selectingstaff.php?expertise=<?= urlencode($expertiseRedirect) ?>';
      });
    <?php endif; ?>
  </script>
</body>
</html>
