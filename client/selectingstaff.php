<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// For client view, ensure user is logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Expect the chosen resource's expertise via a GET parameter, e.g., ?expertise=Haircut
$expertise = isset($_GET['expertise']) ? trim($_GET['expertise']) : '';
if (empty($expertise)) {
    $_SESSION['error'] = "No resource expertise specified.";
    header("Location: services.php");
    exit;
}

// Process form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selectedStaff'])) {
    $selectedStaff = $_POST['selectedStaff'];
    // Query available slots for the selected staff.
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM availability WHERE staff_id = ? AND available = 1");
    $stmt->execute([$selectedStaff]);
    $availableCount = $stmt->fetchColumn();
    
    if ($availableCount > 0) {
        // Store the selected staff ID in session and redirect to selectdate.php.
        $_SESSION['selectedStaff'] = $selectedStaff;
        header('Location: selectdate.php?staff_id=' . urlencode($selectedStaff));
        exit;
    } else {
        // If no available slots, set a flag to show the modal.
        $_SESSION['noAvailability'] = true;
        header("Location: selectingstaff.php?expertise=" . urlencode($expertise));
        exit;
    }
}

// Retrieve staff members from the database with role 'staff' that match the chosen expertise.
$stmt = $pdo->prepare("SELECT id, fullname, expertise FROM users WHERE role = 'staff' AND expertise = ? ORDER BY fullname ASC");
$stmt->execute([$expertise]);
$staffMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if the no availability flag is set.
$noAvailability = false;
if (isset($_SESSION['noAvailability'])) {
    $noAvailability = true;
    unset($_SESSION['noAvailability']);
}

// Helper function to compute initials from a fullname.
function getInitials($name) {
    $names = explode(' ', $name);
    $initials = '';
    if (!empty($names[0])) {
        $initials .= strtoupper($names[0][0]);
    }
    if (!empty($names[1])) {
        $initials .= strtoupper($names[1][0]);
    }
    return $initials ?: 'ST';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Selecting Staff</title>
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
    /* Top Navigation (Pink bar) */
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
    .nav-right {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .back-btn, .close-page {
      background: none;
      border: none;
      font-size: 24px;
      cursor: pointer;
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
    /* Main Content */
    .content {
      margin-top: 70px; /* space for fixed top nav */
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
      font-size: 22px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    /* Staff Grid (3 columns) */
    .staff-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 24px;
    }
    .staff-card {
      background-color: #FFC5D3;
      border-radius: 8px;
      padding: 20px;
      display: flex;
      flex-direction: column;
      align-items: center;
      cursor: pointer;
      transition: border-color 0.2s;
      border: 2px solid transparent;
    }
    .staff-card.selected {
      border-color: #C061FF;
    }
    .staff-circle {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      background-color: #1a73e8;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 24px;
      margin-bottom: 12px;
    }
    .staff-name {
      font-size: 16px;
      font-weight: 600;
      color: #202124;
    }
    .staff-expertise {
      font-size: 14px;
      color: #555;
      margin-top: 4px;
    }
    .confirm-btn {
      margin: 24px 0 0 auto;
      display: block;
      background-color: #28a745;
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 12px 20px;
      font-weight: 600;
      cursor: pointer;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-size: 14px;
      max-width: 200px;
    }
    .confirm-btn:hover {
      background-color: #218838;
    }
    /* Modal Popup for No Available Slots */
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      align-items: center;
      justify-content: center;
      z-index: 2000;
    }
    .modal.active {
      display: flex;
    }
    .modal-content {
      background: #fff;
      padding: 20px;
      border-radius: 8px;
      text-align: center;
      max-width: 90%;
    }
    .modal-content p {
      margin-bottom: 20px;
      font-size: 16px;
      color: #333;
    }
    .modal-content button {
      padding: 10px 16px;
      border: none;
      border-radius: 8px;
      background-color: #28a745;
      color: #fff;
      cursor: pointer;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-size: 14px;
    }
    .modal-content button:hover {
      background-color: #218838;
    }
    /* Responsive Adjustments */
    @media (max-width: 800px) {
      .staff-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (max-width: 500px) {
      .staff-card {
        padding: 16px;
      }
      .staff-circle {
        width: 50px;
        height: 50px;
        font-size: 20px;
      }
      .staff-name {
        font-size: 14px;
      }
      .staff-expertise {
        font-size: 12px;
      }
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <button class="menu-button" onclick="toggleSideDrawer()">☰</button>
    <div class="nav-right">
      <button class="back-btn" onclick="window.history.back();">←</button>
      <button class="close-page" onclick="window.location.href='services.php';">X</button>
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
      <h2 class="section-title">Select Staff</h2>
      <!-- Staff Grid -->
      <div class="staff-grid" id="staffGrid">
        <?php foreach ($staffMembers as $staff): ?>
          <div class="staff-card" data-id="<?= $staff['id'] ?>">
            <div class="staff-circle"><?= getInitials($staff['fullname']) ?></div>
            <div class="staff-name"><?= htmlspecialchars($staff['fullname']) ?></div>
            <div class="staff-expertise"><?= htmlspecialchars($staff['expertise']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <!-- Hidden form to submit the selected staff -->
    <form id="staffForm" method="POST" action="selectingstaff.php?expertise=<?= urlencode($expertise) ?>" style="display: none;">

      <input type="hidden" name="selectedStaff" id="selectedStaffInput" />
    </form>
    <button class="confirm-btn" id="confirmBtn">Confirm</button>
  </div>
  
  <!-- Modal Popup for No Available Slots -->
  <div class="modal" id="noAvailabilityModal">
    <div class="modal-content">
      <p>No available slots found for the selected staff.</p>
      <button id="modalConfirmBtn">OK</button>
    </div>
  </div>
  
  <script>
    function toggleSideDrawer() {
      const sideDrawer = document.getElementById('sideDrawer');
      sideDrawer.classList.toggle('active');
    }
    
    // Staff selection logic.
    const staffCards = document.querySelectorAll('.staff-card');
    const confirmBtn = document.getElementById('confirmBtn');
    
    staffCards.forEach(card => {
      card.addEventListener('click', () => {
        staffCards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
      });
    });
    
    // On confirm, check if a staff is selected and submit the form.
    confirmBtn.addEventListener('click', () => {
      let selectedId = null;
      staffCards.forEach(card => {
        if (card.classList.contains('selected')) {
          selectedId = card.getAttribute('data-id');
        }
      });
      if (!selectedId) {
        alert("No staff selected!");
      } else {
        document.getElementById('selectedStaffInput').value = selectedId;
        document.getElementById('staffForm').submit();
      }
    });
    
    // If the noAvailability flag is set, show the modal popup.
    <?php if ($noAvailability): ?>
      const modal = document.getElementById('noAvailabilityModal');
      modal.classList.add('active');
      document.getElementById('modalConfirmBtn').addEventListener('click', () => {
        // Redirect back to staff selection with the current expertise parameter.
        window.location.href = 'selectingstaff.php?expertise=<?= urlencode($expertise) ?>';
      });
    <?php endif; ?>
    
    // Optional: Close side drawer if clicking outside.
    window.addEventListener('click', (e) => {
      const sideDrawer = document.getElementById('sideDrawer');
      if (!e.target.closest('#sideDrawer') && !e.target.closest('.menu-button')) {
        sideDrawer.classList.remove('active');
      }
    });
  </script>
</body>
</html>
