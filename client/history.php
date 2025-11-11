<?php
session_start();
require_once __DIR__ . '/../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all';

try {
    $where_clause = "b.user_id = ?";
    $params = [$user_id];

    if ($filter === 'upcoming') {
        $where_clause .= " AND b.booking_date >= NOW() AND b.status != 'cancelled'";
    } elseif ($filter === 'completed') {
        $where_clause .= " AND b.booking_date < NOW() AND b.status = 'completed'";
    } elseif ($filter === 'cancelled') {
        $where_clause .= " AND b.status = 'cancelled'";
    }

    $stmt = $pdo->prepare("
        SELECT
            b.id,
            b.booking_date,
            b.status,
            b.amount_paid,
            b.notes,
            r.name as service_name,
            r.price,
            r.duration_minutes,
            u.fullname as staff_name,
            sr.rating,
            sr.comment
        FROM bookings b
        JOIN resources r ON b.service_id = r.id
        JOIN users u ON b.staff_id = u.id
        LEFT JOIN service_ratings sr ON b.id = sr.booking_id
        WHERE $where_clause
        ORDER BY b.booking_date DESC
    ");
    $stmt->execute($params);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("History page error: " . $e->getMessage());
    $_SESSION['error'] = 'Could not load booking history';
    $bookings = [];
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

function get_status_badge($status) {
    $colors = [
        'pending' => ['badge-warning', 'Pending'],
        'confirmed' => ['badge-primary', 'Confirmed'],
        'completed' => ['badge-success', 'Completed'],
        'cancelled' => ['badge-error', 'Cancelled'],
        'no_show' => ['badge-error', 'No Show']
    ];
    $badge = $colors[$status] ?? ['badge-primary', ucfirst($status)];
    return '<span class="badge ' . $badge[0] . '">' . $badge[1] . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking History - His & Her Salon</title>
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

    .container-history {
      margin-top: 80px;
      max-width: 1000px;
      margin-left: auto;
      margin-right: auto;
      padding: var(--spacing-lg);
    }

    .page-title {
      font-size: var(--font-size-3xl);
      font-weight: var(--font-weight-bold);
      margin-bottom: var(--spacing-xl);
      color: var(--color-text-primary);
    }

    .filter-tabs {
      display: flex;
      gap: var(--spacing-md);
      margin-bottom: var(--spacing-xl);
      border-bottom: 2px solid var(--color-border);
    }

    .filter-tab {
      padding: var(--spacing-md) var(--spacing-lg);
      background: none;
      border: none;
      cursor: pointer;
      font-size: var(--font-size-base);
      color: var(--color-text-secondary);
      transition: all var(--transition-fast);
      position: relative;
    }

    .filter-tab.active {
      color: var(--color-primary);
      font-weight: var(--font-weight-semibold);
    }

    .filter-tab.active::after {
      content: '';
      position: absolute;
      bottom: -2px;
      left: 0;
      right: 0;
      height: 2px;
      background: var(--color-primary);
    }

    .booking-card {
      background: white;
      border-radius: var(--radius-lg);
      padding: var(--spacing-lg);
      margin-bottom: var(--spacing-lg);
      box-shadow: var(--shadow-sm);
      border-left: 4px solid var(--color-primary);
    }

    .booking-header {
      display: flex;
      justify-content: space-between;
      margin-bottom: var(--spacing-lg);
    }

    .booking-title {
      font-weight: var(--font-weight-semibold);
      margin-bottom: var(--spacing-sm);
    }

    .booking-date {
      color: var(--color-text-secondary);
      font-size: var(--font-size-sm);
    }

    .booking-details {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: var(--spacing-lg);
      margin-bottom: var(--spacing-lg);
    }

    .detail-item {
      font-size: var(--font-size-sm);
      color: var(--color-text-secondary);
    }

    .detail-value {
      font-weight: var(--font-weight-semibold);
      color: var(--color-text-primary);
    }

    .empty-state {
      text-align: center;
      padding: var(--spacing-3xl) var(--spacing-lg);
      background: white;
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm);
    }

    @media (max-width: 768px) {
      .booking-header {
        flex-direction: column;
      }

      .booking-details {
        grid-template-columns: 1fr;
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
  </div>

  <div class="container-history">
    <h1 class="page-title">Booking History</h1>

    <div class="filter-tabs">
      <button class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>" onclick="location.href='history.php?filter=all'">
        All
      </button>
      <button class="filter-tab <?= $filter === 'upcoming' ? 'active' : '' ?>" onclick="location.href='history.php?filter=upcoming'">
        Upcoming
      </button>
      <button class="filter-tab <?= $filter === 'completed' ? 'active' : '' ?>" onclick="location.href='history.php?filter=completed'">
        Completed
      </button>
      <button class="filter-tab <?= $filter === 'cancelled' ? 'active' : '' ?>" onclick="location.href='history.php?filter=cancelled'">
        Cancelled
      </button>
    </div>

    <?php if (empty($bookings)): ?>
      <div class="empty-state">
        <p>No bookings found in this category</p>
      </div>
    <?php else: ?>
      <?php foreach ($bookings as $booking): ?>
        <div class="booking-card">
          <div class="booking-header">
            <div>
              <div class="booking-title"><?= htmlspecialchars($booking['service_name']) ?></div>
              <div class="booking-date"><?= date('F d, Y \a\t h:i A', strtotime($booking['booking_date'])) ?></div>
            </div>
            <div><?= get_status_badge($booking['status']) ?></div>
          </div>

          <div class="booking-details">
            <div class="detail-item">
              Staff: <div class="detail-value"><?= htmlspecialchars($booking['staff_name']) ?></div>
            </div>
            <div class="detail-item">
              Duration: <div class="detail-value"><?= $booking['duration_minutes'] ?> min</div>
            </div>
            <div class="detail-item">
              Amount: <div class="detail-value">₱<?= number_format($booking['amount_paid'] ?? $booking['price'], 2) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</body>
</html>
