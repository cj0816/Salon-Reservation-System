<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once __DIR__ . '/../db_config.php';

// Process final confirmation when the hidden form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['final_confirm'])) {
    // Get the client user ID from session.
    $user_id = $_SESSION['user_id'];
    
    // Get the selected staff ID from session.
    $staff_id = isset($_SESSION['selectedStaff']) ? $_SESSION['selectedStaff'] : null;
    
    // Get the selected services (array of service names) from session.
    // For simplicity, we'll use the first selected service to determine the service_id.
    $service_id = 0;
    if (!empty($_SESSION['selectedServices'])) {
        $serviceName = $_SESSION['selectedServices'][0];
        // Lookup the service ID from the resources table.
        $stmt = $pdo->prepare("SELECT id FROM resources WHERE name = ?");
        $stmt->execute([$serviceName]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($service) {
            $service_id = $service['id'];
        }
    }
    
    // Get the selected availabilities (array of IDs) from session.
    // We'll use the first selected availability for the booking date.
    $booking_date = date("Y-m-d H:i:s"); // Fallback to current datetime.
    if (!empty($_SESSION['selectedAvailabilities'])) {
        $availId = $_SESSION['selectedAvailabilities'][0];
        $stmt = $pdo->prepare("SELECT month, day, time FROM availability WHERE id = ?");
        $stmt->execute([$availId]);
        $avail = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($avail) {
            // Convert month name to a month number.
            $monthNum = date('m', strtotime($avail['month']));
            $day = $avail['day'];
            $timeStr = date('H:i:s', strtotime($avail['time']));
            $year = date("Y"); // Use current year.
            $booking_date = "$year-$monthNum-$day $timeStr";
        }
    }
    
    // Insert the booking into the bookings table with status set to 'pending'.
    $stmt = $pdo->prepare("INSERT INTO bookings (user_id, service_id, staff_id, booking_date, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $service_id, $staff_id, $booking_date, 'pending']);
    
    // --- Update Availability Table ---
    // Mark each selected availability as booked by setting available = 0.
    if (!empty($_SESSION['selectedAvailabilities'])) {
        // Create placeholders for the IN clause.
        $placeholders = implode(',', array_fill(0, count($_SESSION['selectedAvailabilities']), '?'));
        $updateQuery = "UPDATE availability SET available = 0 WHERE id IN ($placeholders)";
        $stmtUpdate = $pdo->prepare($updateQuery);
        $stmtUpdate->execute($_SESSION['selectedAvailabilities']);
    }
    
    // Clear booking-related session data to start a new session.
    unset($_SESSION['selectedServices']);
    unset($_SESSION['selectedStaff']);
    unset($_SESSION['selectedAvailabilities']);
    unset($_SESSION['totalPrice']);
    
    header("Location: services.php");
    exit;
}

// --- Retrieve session data for display (Review) ---

// Selected services (an array of service names).
$selectedServices = isset($_SESSION['selectedServices']) ? $_SESSION['selectedServices'] : [];

// Calculate total price by summing the prices from the resources table,
// but only for unique services.
$totalPrice = 0;
$uniqueServices = array_unique($selectedServices);
$servicesWithPrice = []; // Store service name and price

if (!empty($uniqueServices)) {
    foreach ($uniqueServices as $serviceName) {
        // Fetch price from the resources table.
        $stmt = $pdo->prepare("SELECT price FROM resources WHERE name = ?");
        $stmt->execute([$serviceName]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($service) {
            $servicesWithPrice[$serviceName] = $service['price'];
            $totalPrice += $service['price'];
        }
    }
}

// Store the calculated total price in session.
$_SESSION['totalPrice'] = $totalPrice;

// Selected staff (ID) is stored in session; look up the staff name.
$selectedStaffId = isset($_SESSION['selectedStaff']) ? $_SESSION['selectedStaff'] : null;
$selectedStaffName = '';
if ($selectedStaffId) {
    $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
    $stmt->execute([$selectedStaffId]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($staff) {
        $selectedStaffName = $staff['fullname'];
    }
}

// Selected availabilities (IDs) from session.
$selectedAvailabilitiesIds = isset($_SESSION['selectedAvailabilities']) ? $_SESSION['selectedAvailabilities'] : [];
$selectedAvailabilitiesDisplay = [];
if (!empty($selectedAvailabilitiesIds)) {
    $placeholders = implode(',', array_fill(0, count($selectedAvailabilitiesIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM availability WHERE id IN ($placeholders)");
    $stmt->execute($selectedAvailabilitiesIds);
    $availabilities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $currentYear = date("Y");
    foreach ($availabilities as $availability) {
        $selectedAvailabilitiesDisplay[] = "{$availability['month']} {$availability['day']}, {$currentYear} ({$availability['time']})";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Checkout</title>
  <style>
    /* Reset and Base Styles */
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
    .menu-button { cursor: pointer; padding: 8px; border: none; background: none; font-size: 24px; color: #000; }
    .nav-right { display: flex; align-items: center; gap: 8px; }
    .back-btn, .close-page { background: none; border: none; font-size: 24px; cursor: pointer; color: #000; }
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
    /* Main Content */
    .content { margin-top: 70px; padding: 24px; }
    .checkout-container {
      background-color: #fff;
      border-radius: 8px;
      padding: 24px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
      position: relative;
    }
    /* Header Row */
    .checkout-table-header {
      background-color: rgba(255,197,211,1);
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      font-weight: 600;
      color: #000;
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 8px;
      font-size: 14px;
    }
    /* Data Row */
    .checkout-table-row {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      font-size: 14px;
      color: #000;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 24px;
    }
    .services-list { list-style: disc; padding-left: 20px; }
    .divider { width: 100%; height: 1px; background-color: #ccc; margin: 16px 0; }
    .total-label { color: #000; font-size: 16px; font-weight: 500; margin-bottom: 16px; }
    .payment-label { color: #000; font-size: 14px; font-weight: 600; margin-bottom: 8px; text-transform: uppercase; }
    .payment-row {
      background-color: rgba(255,197,211,1);
      border: 1px solid #000;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-radius: 8px;
      padding: 12px;
      margin-bottom: 24px;
    }
    .payment-left {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 16px;
      color: #000;
    }
    .payment-icon {
      width: 24px;
      height: 24px;
      background-color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 4px;
      font-weight: 600;
    }
    .payment-checkbox { width: 20px; height: 20px; cursor: pointer; }
    /* Buttons */
    .confirm-btn,
    .review-btn {
      position: absolute;
      bottom: 24px;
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
    }
    .confirm-btn:hover { background-color: #218838; }
    .review-btn {
      right: 160px;
      background-color: #f06292;
    }
    .review-btn:hover { background-color: #ec407a; }
    .confirm-btn { right: 24px; }
    /* Modal Popup */
    .modal {
      display: none;
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 300px;
      background-color: #ccc;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
      z-index: 2000;
      padding: 16px;
    }
    .modal.active { display: block; }
    .modal-header { display: flex; justify-content: flex-end; margin-bottom: 8px; }
    .close-modal-btn { background: none; border: none; font-size: 16px; cursor: pointer; color: #000; }
    .modal-content { margin-top: 8px; font-size: 14px; color: #000; }
    .modal-list { list-style: disc; padding-left: 20px; margin: 12px 0; }
    .ok-btn {
      display: block;
      margin: 0 auto;
      background-color: #28a745;
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 8px 16px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      text-transform: uppercase;
    }
    .ok-btn:hover { background-color: #218838; }
    /* Responsive */
    @media (max-width: 600px) {
      .checkout-table-header,
      .checkout-table-row { grid-template-columns: 1fr; row-gap: 8px; }
      .services-list { padding-left: 16px; }
      .review-btn { right: 120px; bottom: 16px; }
      .confirm-btn { bottom: 16px; right: 16px; }
      .modal { width: 260px; }
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <button class="menu-button">☰</button>
    <div class="nav-right">
      <button class="back-btn" onclick="window.history.back();">←</button>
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
    <div class="checkout-container">
      <!-- Header Row -->
      <div class="checkout-table-header">
        <div>Services</div>
        <div>Staff</div>
        <div>Date & Time</div>
      </div>
      <!-- Data Row -->
      <div class="checkout-table-row">
        <!-- Services Column -->
        <div>
          <ul class="services-list">
            <?php if (!empty($servicesWithPrice)): ?>
              <?php foreach ($servicesWithPrice as $serviceName => $price): ?>
                <li><?= htmlspecialchars($serviceName) ?> - ₱<?= number_format($price, 2) ?></li>
              <?php endforeach; ?>
            <?php else: ?>
              <li>No services selected.</li>
            <?php endif; ?>
          </ul>
        </div>
        <!-- Staff Column -->
        <div>
          <?= $selectedStaffName ? htmlspecialchars($selectedStaffName) : 'No staff selected.'; ?>
        </div>
        <!-- Date & Time Column -->
        <div>
          <?php if (!empty($selectedAvailabilitiesDisplay)): ?>
            <?= implode('<br />', array_map('htmlspecialchars', $selectedAvailabilitiesDisplay)); ?>
          <?php else: ?>
            No date/time selected.
          <?php endif; ?>
        </div>
      </div>

      <div class="divider"></div>
      <div class="total-label">Total: <span id="totalPrice">₱<?= number_format($totalPrice, 2) ?></span></div>
      <div class="divider"></div>

      <div class="payment-label">Payment Method</div>
      <div class="payment-row">
        <div class="payment-left">
          <div class="payment-icon">$</div>
          <span>Pay At Venue</span>
        </div>
        <input type="checkbox" class="payment-checkbox" id="payVenue" />
      </div>
      
      <!-- Hidden form for final confirmation -->
      <form id="finalForm" method="POST" action="checkout.php" style="display:none;">
        <input type="hidden" name="final_confirm" value="1" />
      </form>
    </div>
    <button class="review-btn" id="reviewBtn">Review</button>
    <button class="confirm-btn" id="confirmBtn">CONFIRM</button>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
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
      const reviewBtn = document.getElementById('reviewBtn');
      const selectionModal = document.getElementById('selectionModal');
      const closeModalBtn = document.getElementById('closeModalBtn');
      const okModalBtn = document.getElementById('okModalBtn');
      const modalSelectionList = document.getElementById('modalSelectionList');

      function populateModalList() {
        modalSelectionList.innerHTML = '';
        // Services
        const servicesLi = document.createElement('li');
        servicesLi.textContent = 'Services: <?= implode(", ", array_map("htmlspecialchars", $selectedServices)); ?>';
        modalSelectionList.appendChild(servicesLi);
        // Staff
        const staffLi = document.createElement('li');
        staffLi.textContent = 'Staff: <?= htmlspecialchars($selectedStaffName); ?>';
        modalSelectionList.appendChild(staffLi);
        // Date & Time
        const dateLi = document.createElement('li');
        dateLi.textContent = 'Date & Time: <?= implode(", ", array_map("htmlspecialchars", $selectedAvailabilitiesDisplay)); ?>';
        modalSelectionList.appendChild(dateLi);
        // Total
        const totalLi = document.createElement('li');
        totalLi.textContent = 'Total: ₱<?= number_format($totalPrice, 2); ?>';
        modalSelectionList.appendChild(totalLi);
      }

      // Open modal on "Review" button click.
      reviewBtn.addEventListener('click', () => {
        populateModalList();
        selectionModal.classList.add('active');
      });

      // Close modal.
      if (closeModalBtn) {
        closeModalBtn.addEventListener('click', () => {
          selectionModal.classList.remove('active');
        });
      }
      if (okModalBtn) {
        okModalBtn.addEventListener('click', () => {
          selectionModal.classList.remove('active');
        });
      }
      window.addEventListener('click', (e) => {
        if (e.target === selectionModal) {
          selectionModal.classList.remove('active');
        }
      });

      /***********************************************
       * Confirm Button Logic
       ***********************************************/
      const confirmBtn = document.getElementById('confirmBtn');
      const payVenueCheckbox = document.getElementById('payVenue');

      confirmBtn.addEventListener('click', () => {
        if (!payVenueCheckbox.checked) {
          alert("No payment method selected!");
        } else {
          // Submit the hidden final confirmation form to process booking insertion and update availability.
          document.getElementById('finalForm').submit();
        }
      });
    });
  </script>
  
  <!-- Modal Popup for Review (Optional) -->
  <div class="modal" id="selectionModal">
    <div class="modal-header">
      <button class="close-modal-btn" id="closeModalBtn">✖</button>
    </div>
    <div class="modal-content">
      <h3>Review Selections</h3>
      <ul class="modal-list" id="modalSelectionList"></ul>
      <button class="ok-btn" id="okModalBtn">OK</button>
    </div>
  </div>
</body>
</html>
