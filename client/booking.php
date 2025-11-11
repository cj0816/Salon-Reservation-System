<?php
session_start();
require_once __DIR__ . '/../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header('Location: ../login.php');
    exit;
}

$step = isset($_POST['step']) ? (int)$_POST['step'] : 1;
$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT id, name, price, duration_minutes FROM resources WHERE is_active = true ORDER BY name ASC");
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.fullname, u.expertise
        FROM users u
        WHERE u.role = 'staff' AND u.status = 'active'
        ORDER BY u.fullname ASC
    ");
    $stmt->execute();
    $all_staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['final_confirm'])) {
        $service_id = $_POST['service_id'] ?? null;
        $staff_id = $_POST['staff_id'] ?? null;
        $booking_date = $_POST['booking_date'] ?? null;
        $booking_time = $_POST['booking_time'] ?? null;
        $payment_method = $_POST['payment_method'] ?? null;
        $promo_code = $_POST['promo_code'] ?? null;

        $errors = [];

        if (!$service_id) $errors[] = 'Please select a service';
        if (!$staff_id) $errors[] = 'Please select a staff member';
        if (!$booking_date || !$booking_time) $errors[] = 'Please select date and time';
        if (!$payment_method) $errors[] = 'Please select a payment method';

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT price FROM resources WHERE id = ?");
                $stmt->execute([$service_id]);
                $service = $stmt->fetch(PDO::FETCH_ASSOC);
                $amount = $service['price'] ?? 0;

                $discount = 0;
                if ($promo_code) {
                    $stmt = $pdo->prepare("
                        SELECT discount_percentage, discount_amount FROM promotional_codes
                        WHERE code = ? AND is_active = true
                        AND valid_from <= NOW() AND valid_until > NOW()
                        AND (max_uses IS NULL OR current_uses < max_uses)
                    ");
                    $stmt->execute([$promo_code]);
                    $promo = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($promo) {
                        $discount = $promo['discount_percentage']
                            ? ($amount * $promo['discount_percentage'] / 100)
                            : $promo['discount_amount'];
                    }
                }

                $final_amount = max(0, $amount - $discount);
                $booking_datetime = $booking_date . ' ' . $booking_time;

                $stmt = $pdo->prepare("
                    INSERT INTO bookings (user_id, service_id, staff_id, booking_date, status, payment_status, amount_paid)
                    VALUES (?, ?, ?, ?, 'pending', 'pending', ?)
                ");
                $stmt->execute([$user_id, $service_id, $staff_id, $booking_datetime, $final_amount]);
                $booking_id = $pdo->lastInsertId();

                if ($payment_method !== 'cash') {
                    $stmt = $pdo->prepare("
                        INSERT INTO payment_records (booking_id, amount, payment_method, status)
                        VALUES (?, ?, ?, 'completed')
                    ");
                    $stmt->execute([$booking_id, $final_amount, $payment_method]);

                    $stmt = $pdo->prepare("
                        UPDATE bookings SET payment_status = 'completed' WHERE id = ?
                    ");
                    $stmt->execute([$booking_id]);
                }

                if ($promo) {
                    $stmt = $pdo->prepare("
                        UPDATE promotional_codes SET current_uses = current_uses + 1 WHERE code = ?
                    ");
                    $stmt->execute([$promo_code]);
                }

                $_SESSION['success'] = 'Booking confirmed successfully!';
                header('Location: booking-confirmation.php?id=' . $booking_id);
                exit;
            } catch (PDOException $e) {
                $_SESSION['error'] = 'Error creating booking: ' . $e->getMessage();
            }
        }
    }

} catch (PDOException $e) {
    error_log("Booking page error: " . $e->getMessage());
    $_SESSION['error'] = 'An error occurred. Please try again.';
}

function get_user_initials() {
    global $pdo, $user_id;
    try {
        $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $name = $stmt->fetchColumn();
        $names = explode(' ', trim($name));
        $initials = '';
        foreach ($names as $part) {
            if (!empty($part)) $initials .= strtoupper($part[0]);
        }
        return $initials ?: 'CL';
    } catch (Exception $e) {
        return 'CL';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Appointment - His & Her Salon</title>
  <link rel="stylesheet" href="../design-system.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    body {
      background-color: var(--color-background-alt);
    }

    .navbar {
      background: linear-gradient(90deg, #FFC5D3, #C061FF);
      padding: var(--spacing-md) var(--spacing-lg);
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: fixed;
      width: 100%;
      top: 0;
      z-index: var(--z-fixed);
      box-shadow: var(--shadow-md);
    }

    .navbar-brand {
      font-size: var(--font-size-lg);
      font-weight: var(--font-weight-bold);
      color: white;
      display: flex;
      align-items: center;
      gap: var(--spacing-sm);
    }

    .profile-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.3);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: var(--font-weight-bold);
    }

    .container-booking {
      margin-top: 80px;
      max-width: 1000px;
      margin-left: auto;
      margin-right: auto;
      padding: var(--spacing-lg);
    }

    .step-indicator {
      display: flex;
      gap: var(--spacing-md);
      margin-bottom: var(--spacing-xl);
      justify-content: space-between;
    }

    .step {
      flex: 1;
      display: flex;
      align-items: center;
      gap: var(--spacing-sm);
    }

    .step-number {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--color-border);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: var(--font-weight-bold);
      color: var(--color-text-secondary);
      flex-shrink: 0;
    }

    .step.active .step-number {
      background: var(--color-primary);
      color: white;
    }

    .step.completed .step-number {
      background: var(--color-success);
      color: white;
    }

    .step-label {
      font-size: var(--font-size-sm);
      color: var(--color-text-secondary);
    }

    .step.active .step-label,
    .step.completed .step-label {
      color: var(--color-primary);
      font-weight: var(--font-weight-semibold);
    }

    .booking-form {
      background: white;
      border-radius: var(--radius-lg);
      padding: var(--spacing-xl);
      box-shadow: var(--shadow-md);
    }

    .form-section {
      margin-bottom: var(--spacing-xl);
    }

    .section-title {
      font-size: var(--font-size-lg);
      font-weight: var(--font-weight-semibold);
      margin-bottom: var(--spacing-lg);
      color: var(--color-primary);
    }

    .service-grid, .staff-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: var(--spacing-md);
      margin-bottom: var(--spacing-lg);
    }

    .service-card, .staff-card {
      padding: var(--spacing-md);
      border: 2px solid var(--color-border);
      border-radius: var(--radius-md);
      cursor: pointer;
      transition: all var(--transition-fast);
    }

    .service-card:hover, .staff-card:hover {
      border-color: var(--color-primary);
      box-shadow: var(--shadow-md);
    }

    .service-card.selected, .staff-card.selected {
      border-color: var(--color-primary);
      background: rgba(192, 97, 255, 0.1);
    }

    .service-name, .staff-name {
      font-weight: var(--font-weight-semibold);
      margin-bottom: var(--spacing-sm);
    }

    .service-price {
      color: var(--color-primary);
      font-weight: var(--font-weight-bold);
      font-size: var(--font-size-lg);
    }

    .booking-sidebar {
      position: sticky;
      top: 100px;
      background: rgba(192, 97, 255, 0.05);
      padding: var(--spacing-lg);
      border-radius: var(--radius-lg);
      border-left: 4px solid var(--color-primary);
    }

    .sidebar-title {
      font-weight: var(--font-weight-semibold);
      margin-bottom: var(--spacing-md);
    }

    .summary-item {
      display: flex;
      justify-content: space-between;
      padding: var(--spacing-sm) 0;
      border-bottom: 1px solid var(--color-border-light);
    }

    .summary-item.total {
      font-weight: var(--font-weight-bold);
      border-bottom: 2px solid var(--color-primary);
      margin-top: var(--spacing-md);
      padding-top: var(--spacing-md);
    }

    .calendar-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: var(--spacing-sm);
      margin-bottom: var(--spacing-lg);
    }

    .calendar-day {
      aspect-ratio: 1;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: var(--font-size-sm);
    }

    .calendar-day:hover {
      border-color: var(--color-primary);
    }

    .calendar-day.available {
      background: white;
      color: var(--color-text-primary);
    }

    .calendar-day.selected {
      background: var(--color-primary);
      color: white;
      border-color: var(--color-primary);
    }

    .calendar-day.unavailable {
      background: var(--color-background-alt);
      color: var(--color-text-tertiary);
      cursor: not-allowed;
    }

    .button-group {
      display: flex;
      gap: var(--spacing-md);
      margin-top: var(--spacing-xl);
    }

    .btn-secondary {
      flex: 1;
    }

    .btn-primary {
      flex: 1;
    }

    .alert {
      margin-bottom: var(--spacing-lg);
    }

    .time-slots {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
      gap: var(--spacing-sm);
    }

    .time-slot {
      padding: var(--spacing-md);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-md);
      text-align: center;
      cursor: pointer;
      transition: all var(--transition-fast);
    }

    .time-slot:hover {
      border-color: var(--color-primary);
    }

    .time-slot.selected {
      background: var(--color-primary);
      color: white;
      border-color: var(--color-primary);
    }

    .layout-grid {
      display: grid;
      grid-template-columns: 1fr 300px;
      gap: var(--spacing-lg);
    }

    @media (max-width: 768px) {
      .layout-grid {
        grid-template-columns: 1fr;
      }

      .booking-sidebar {
        position: static;
      }

      .step-indicator {
        flex-wrap: wrap;
      }

      .service-grid, .staff-grid {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
      }
    }
  </style>
</head>
<body>
  <div class="navbar">
    <div class="navbar-brand">
      <i class="fas fa-spa"></i>
      His & Her Salon
    </div>
    <div class="profile-avatar"><?= get_user_initials() ?></div>
  </div>

  <div class="container-booking">
    <div class="step-indicator">
      <div class="step <?= $step >= 1 ? ($step == 1 ? 'active' : 'completed') : '' ?>">
        <div class="step-number">1</div>
        <div class="step-label">Service</div>
      </div>
      <div class="step <?= $step >= 2 ? ($step == 2 ? 'active' : 'completed') : '' ?>">
        <div class="step-number">2</div>
        <div class="step-label">Staff</div>
      </div>
      <div class="step <?= $step >= 3 ? ($step == 3 ? 'active' : 'completed') : '' ?>">
        <div class="step-number">3</div>
        <div class="step-label">Date & Time</div>
      </div>
      <div class="step <?= $step >= 4 ? ($step == 4 ? 'active' : 'completed') : '' ?>">
        <div class="step-number">4</div>
        <div class="step-label">Payment</div>
      </div>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($_SESSION['error']) ?>
      </div>
      <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="layout-grid">
      <form method="POST" id="bookingForm">
        <div class="booking-form">
          <!-- Step 1: Service Selection -->
          <div class="form-section" id="stepService">
            <h2 class="section-title">Select a Service</h2>
            <div class="service-grid">
              <?php foreach ($services as $service): ?>
                <div class="service-card" onclick="selectService(this, <?= htmlspecialchars(json_encode($service)) ?>)">
                  <div class="service-name"><?= htmlspecialchars($service['name']) ?></div>
                  <div style="font-size: var(--font-size-sm); color: var(--color-text-secondary); margin: var(--spacing-sm) 0;">
                    <i class="fas fa-clock"></i> <?= $service['duration_minutes'] ?> mins
                  </div>
                  <div class="service-price">₱<?= number_format($service['price'], 2) ?></div>
                  <input type="hidden" class="service-id" value="<?= $service['id'] ?>">
                </div>
              <?php endforeach; ?>
            </div>
            <input type="hidden" name="service_id" id="serviceInput">
          </div>

          <!-- Step 2: Staff Selection -->
          <div class="form-section" id="stepStaff" style="display: none;">
            <h2 class="section-title">Select Staff Member</h2>
            <div class="staff-grid">
              <?php foreach ($all_staff as $staff): ?>
                <div class="staff-card" onclick="selectStaff(this, <?= htmlspecialchars(json_encode($staff)) ?>)">
                  <div class="staff-name"><?= htmlspecialchars($staff['fullname']) ?></div>
                  <div style="font-size: var(--font-size-sm); color: var(--color-text-secondary);">
                    <i class="fas fa-star" style="color: #f59e0b;"></i>
                    <?= htmlspecialchars($staff['expertise']) ?>
                  </div>
                  <input type="hidden" class="staff-id" value="<?= $staff['id'] ?>">
                </div>
              <?php endforeach; ?>
            </div>
            <input type="hidden" name="staff_id" id="staffInput">
          </div>

          <!-- Step 3: Date & Time Selection -->
          <div class="form-section" id="stepDateTime" style="display: none;">
            <h2 class="section-title">Select Date & Time</h2>
            <div class="form-group">
              <label class="form-label">Date</label>
              <input type="date" name="booking_date" id="bookingDate" class="form-input" min="<?= date('Y-m-d') ?>" required>
            </div>

            <h3 style="font-size: var(--font-size-lg); margin-top: var(--spacing-lg); margin-bottom: var(--spacing-md);">Available Times</h3>
            <div class="time-slots" id="timeSlots">
              <div class="time-slot" onclick="selectTime(this, '09:00')">09:00 AM</div>
              <div class="time-slot" onclick="selectTime(this, '10:00')">10:00 AM</div>
              <div class="time-slot" onclick="selectTime(this, '11:00')">11:00 AM</div>
              <div class="time-slot" onclick="selectTime(this, '12:00')">12:00 PM</div>
              <div class="time-slot" onclick="selectTime(this, '13:00')">1:00 PM</div>
              <div class="time-slot" onclick="selectTime(this, '14:00')">2:00 PM</div>
              <div class="time-slot" onclick="selectTime(this, '15:00')">3:00 PM</div>
              <div class="time-slot" onclick="selectTime(this, '16:00')">4:00 PM</div>
            </div>
            <input type="hidden" name="booking_time" id="bookingTime">
          </div>

          <!-- Step 4: Payment & Confirmation -->
          <div class="form-section" id="stepPayment" style="display: none;">
            <h2 class="section-title">Payment Method & Confirmation</h2>

            <div class="form-group">
              <label class="form-label">Select Payment Method</label>
              <div style="display: flex; gap: var(--spacing-md);">
                <label style="flex: 1;">
                  <input type="radio" name="payment_method" value="cash" checked>
                  <span style="margin-left: var(--spacing-sm); cursor: pointer;">
                    <i class="fas fa-money-bill"></i> Cash at Venue
                  </span>
                </label>
                <label style="flex: 1;">
                  <input type="radio" name="payment_method" value="card">
                  <span style="margin-left: var(--spacing-sm); cursor: pointer;">
                    <i class="fas fa-credit-card"></i> Card
                  </span>
                </label>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Promotional Code (Optional)</label>
              <input type="text" name="promo_code" class="form-input" placeholder="Enter code if you have one">
            </div>

            <button type="submit" name="final_confirm" value="1" class="btn btn-primary" style="width: 100%;">
              <i class="fas fa-check"></i> Confirm Booking
            </button>
          </div>

          <div class="button-group">
            <button type="button" class="btn btn-secondary" id="prevBtn" onclick="previousStep()" style="display: none;">
              <i class="fas fa-chevron-left"></i> Previous
            </button>
            <button type="button" class="btn btn-primary" id="nextBtn" onclick="nextStep()">
              Next <i class="fas fa-chevron-right"></i>
            </button>
          </div>
        </div>
      </form>

      <!-- Booking Summary Sidebar -->
      <div class="booking-sidebar" id="summaryPanel">
        <div class="sidebar-title">Booking Summary</div>

        <div class="summary-item">
          <span>Service:</span>
          <span id="summaryService" style="text-align: right;">Not selected</span>
        </div>
        <div class="summary-item">
          <span>Price:</span>
          <span id="summaryPrice" style="text-align: right; color: var(--color-primary); font-weight: var(--font-weight-semibold);">₱0.00</span>
        </div>

        <div class="summary-item">
          <span>Staff:</span>
          <span id="summaryStaff" style="text-align: right;">Not selected</span>
        </div>

        <div class="summary-item">
          <span>Date:</span>
          <span id="summaryDate" style="text-align: right;">Not selected</span>
        </div>

        <div class="summary-item">
          <span>Time:</span>
          <span id="summaryTime" style="text-align: right;">Not selected</span>
        </div>

        <div class="summary-item total">
          <span>Total:</span>
          <span id="summaryTotal">₱0.00</span>
        </div>
      </div>
    </div>
  </div>

  <script>
    let currentStep = 1;
    let selectedService = null;
    let selectedStaff = null;
    let selectedDate = null;
    let selectedTime = null;

    function selectService(element, service) {
      document.querySelectorAll('.service-card').forEach(e => e.classList.remove('selected'));
      element.classList.add('selected');
      selectedService = service;
      document.getElementById('serviceInput').value = service.id;
      updateSummary();
    }

    function selectStaff(element, staff) {
      document.querySelectorAll('.staff-card').forEach(e => e.classList.remove('selected'));
      element.classList.add('selected');
      selectedStaff = staff;
      document.getElementById('staffInput').value = staff.id;
      updateSummary();
    }

    function selectTime(element, time) {
      document.querySelectorAll('.time-slot').forEach(e => e.classList.remove('selected'));
      element.classList.add('selected');
      selectedTime = time;
      document.getElementById('bookingTime').value = time;
      updateSummary();
    }

    function updateSummary() {
      if (selectedService) {
        document.getElementById('summaryService').textContent = selectedService.name;
        document.getElementById('summaryPrice').textContent = '₱' + parseFloat(selectedService.price).toFixed(2);
        document.getElementById('summaryTotal').textContent = '₱' + parseFloat(selectedService.price).toFixed(2);
      }
      if (selectedStaff) {
        document.getElementById('summaryStaff').textContent = selectedStaff.fullname;
      }
      if (selectedDate) {
        document.getElementById('summaryDate').textContent = new Date(selectedDate).toLocaleDateString();
      }
      if (selectedTime) {
        document.getElementById('summaryTime').textContent = selectedTime;
      }
    }

    document.getElementById('bookingDate').addEventListener('change', function() {
      selectedDate = this.value;
      updateSummary();
    });

    function nextStep() {
      if (currentStep === 1 && !selectedService) {
        alert('Please select a service');
        return;
      }
      if (currentStep === 2 && !selectedStaff) {
        alert('Please select a staff member');
        return;
      }
      if (currentStep === 3 && (!selectedDate || !selectedTime)) {
        alert('Please select a date and time');
        return;
      }

      if (currentStep < 4) {
        showStep(currentStep + 1);
      }
    }

    function previousStep() {
      if (currentStep > 1) {
        showStep(currentStep - 1);
      }
    }

    function showStep(step) {
      document.querySelectorAll('.form-section').forEach(e => e.style.display = 'none');
      document.getElementById('stepService').style.display = step === 1 ? 'block' : 'none';
      document.getElementById('stepStaff').style.display = step === 2 ? 'block' : 'none';
      document.getElementById('stepDateTime').style.display = step === 3 ? 'block' : 'none';
      document.getElementById('stepPayment').style.display = step === 4 ? 'block' : 'none';

      document.getElementById('prevBtn').style.display = step > 1 ? 'block' : 'none';
      document.getElementById('nextBtn').style.display = step < 4 ? 'block' : 'none';

      currentStep = step;
    }

    showStep(1);
  </script>
</body>
</html>
