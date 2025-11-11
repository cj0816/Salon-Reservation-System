<?php
session_start();
require_once __DIR__ . '/../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header('Location: ../login.php');
    exit;
}

$booking_id = $_GET['id'] ?? null;

if (!$booking_id) {
    header('Location: booking.php');
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            b.id,
            b.booking_date,
            b.status,
            b.amount_paid,
            r.name as service_name,
            r.duration_minutes,
            u.fullname as staff_name
        FROM bookings b
        JOIN resources r ON b.service_id = r.id
        JOIN users u ON b.staff_id = u.id
        WHERE b.id = ? AND b.user_id = ?
    ");
    $stmt->execute([$booking_id, $_SESSION['user_id']]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        header('Location: booking.php');
        exit;
    }

} catch (PDOException $e) {
    error_log("Booking confirmation error: " . $e->getMessage());
    $_SESSION['error'] = 'Could not load booking details';
    header('Location: booking.php');
    exit;
}

function get_user_initials() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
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
  <title>Booking Confirmed - His & Her Salon</title>
  <link rel="stylesheet" href="../design-system.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    body {
      background: linear-gradient(135deg, #FFC5D3 0%, #C061FF 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: var(--spacing-lg);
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

    .confirmation-card {
      background: white;
      border-radius: var(--radius-xl);
      box-shadow: var(--shadow-xl);
      max-width: 500px;
      width: 100%;
      text-align: center;
      padding: var(--spacing-3xl) var(--spacing-2xl);
      margin-top: 60px;
    }

    .success-icon {
      width: 80px;
      height: 80px;
      background: rgba(16, 185, 129, 0.1);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto var(--spacing-lg);
      font-size: 2.5rem;
      color: var(--color-success);
    }

    .confirmation-title {
      font-size: var(--font-size-2xl);
      font-weight: var(--font-weight-bold);
      color: var(--color-text-primary);
      margin-bottom: var(--spacing-md);
    }

    .confirmation-subtitle {
      color: var(--color-text-secondary);
      margin-bottom: var(--spacing-xl);
    }

    .booking-details {
      background: var(--color-background-alt);
      border-radius: var(--radius-lg);
      padding: var(--spacing-lg);
      text-align: left;
      margin: var(--spacing-xl) 0;
    }

    .detail-row {
      display: flex;
      justify-content: space-between;
      padding: var(--spacing-md) 0;
      border-bottom: 1px solid var(--color-border);
    }

    .detail-row:last-child {
      border-bottom: none;
    }

    .detail-label {
      color: var(--color-text-secondary);
      font-weight: var(--font-weight-medium);
    }

    .detail-value {
      color: var(--color-text-primary);
      font-weight: var(--font-weight-semibold);
    }

    .confirmation-number {
      background: rgba(192, 97, 255, 0.1);
      padding: var(--spacing-md);
      border-radius: var(--radius-md);
      margin: var(--spacing-lg) 0;
      font-family: var(--font-family-mono);
      color: var(--color-primary);
    }

    .button-group {
      display: flex;
      gap: var(--spacing-md);
      margin-top: var(--spacing-xl);
    }

    .button-group .btn {
      flex: 1;
    }

    .next-steps {
      background: rgba(59, 130, 246, 0.1);
      border-left: 4px solid #3b82f6;
      padding: var(--spacing-lg);
      border-radius: var(--radius-md);
      margin-top: var(--spacing-xl);
      text-align: left;
    }

    .next-steps h4 {
      color: #3b82f6;
      margin-bottom: var(--spacing-md);
    }

    .next-steps ol {
      margin-left: var(--spacing-lg);
      color: var(--color-text-secondary);
      line-height: var(--line-height-relaxed);
    }

    .next-steps li {
      margin-bottom: var(--spacing-sm);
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

  <div class="confirmation-card">
    <div class="success-icon">
      <i class="fas fa-check"></i>
    </div>

    <h1 class="confirmation-title">Booking Confirmed!</h1>
    <p class="confirmation-subtitle">Your appointment has been successfully booked</p>

    <div class="confirmation-number">
      Confirmation #<?= str_pad($booking['id'], 8, '0', STR_PAD_LEFT) ?>
    </div>

    <div class="booking-details">
      <div class="detail-row">
        <span class="detail-label">Service</span>
        <span class="detail-value"><?= htmlspecialchars($booking['service_name']) ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Staff Member</span>
        <span class="detail-value"><?= htmlspecialchars($booking['staff_name']) ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Date & Time</span>
        <span class="detail-value">
          <?= date('M d, Y \a\t h:i A', strtotime($booking['booking_date'])) ?>
        </span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Duration</span>
        <span class="detail-value"><?= $booking['duration_minutes'] ?> minutes</span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Amount</span>
        <span class="detail-value" style="color: var(--color-primary); font-size: var(--font-size-lg);">
          ₱<?= number_format($booking['amount_paid'], 2) ?>
        </span>
      </div>
    </div>

    <div class="next-steps">
      <h4><i class="fas fa-info-circle"></i> What's Next?</h4>
      <ol>
        <li>You'll receive a confirmation email with booking details</li>
        <li>Arrive 10 minutes early on your appointment day</li>
        <li>You can reschedule or cancel up to 24 hours before</li>
        <li>After your appointment, you can leave a review</li>
      </ol>
    </div>

    <div class="button-group">
      <a href="history.php" class="btn btn-outline">
        <i class="fas fa-history"></i> View Bookings
      </a>
      <a href="booking.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Book Again
      </a>
    </div>
  </div>
</body>
</html>
