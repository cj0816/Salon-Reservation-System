<?php
session_start();
require_once __DIR__ . '/../db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /login.php');
    exit;
}

$time_range = $_GET['range'] ?? 'month';
$time_filters = [
    'day' => 'TODAY',
    'week' => '7 DAYS',
    'month' => '30 DAYS',
    'quarter' => '90 DAYS',
    'year' => '365 DAYS'
];

try {
    $date_filter = match($time_range) {
        'day' => "DATE(b.booking_date) = CURDATE()",
        'week' => "b.booking_date >= NOW() - INTERVAL '7 days'",
        'month' => "b.booking_date >= NOW() - INTERVAL '30 days'",
        'quarter' => "b.booking_date >= NOW() - INTERVAL '90 days'",
        'year' => "b.booking_date >= NOW() - INTERVAL '365 days'",
        default => "b.booking_date >= NOW() - INTERVAL '30 days'"
    };

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_bookings,
            COUNT(CASE WHEN b.status = 'confirmed' THEN 1 END) as confirmed,
            COUNT(CASE WHEN b.status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN b.status = 'completed' THEN 1 END) as completed,
            SUM(COALESCE(pr.amount, 0)) as total_revenue
        FROM bookings b
        LEFT JOIN payment_records pr ON b.id = pr.booking_id
        WHERE $date_filter
    ");
    $stmt->execute();
    $overview = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT
            r.name,
            COUNT(*) as count,
            ROUND(100.0 * COUNT(*) / SUM(COUNT(*)) OVER (), 1) as percentage
        FROM bookings b
        JOIN resources r ON b.service_id = r.id
        WHERE $date_filter
        GROUP BY r.id, r.name
        ORDER BY count DESC
        LIMIT 10
    ");
    $stmt->execute();
    $top_services = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT
            DATE(b.booking_date) as booking_day,
            COUNT(*) as bookings,
            SUM(COALESCE(pr.amount, 0)) as revenue
        FROM bookings b
        LEFT JOIN payment_records pr ON b.id = pr.booking_id
        WHERE $date_filter
        GROUP BY DATE(b.booking_date)
        ORDER BY booking_day
    ");
    $stmt->execute();
    $daily_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT
            u.id,
            u.fullname,
            COUNT(b.id) as appointments,
            AVG(COALESCE(sr.rating, 0)) as avg_rating,
            SUM(COALESCE(pr.amount, 0)) as revenue
        FROM users u
        LEFT JOIN bookings b ON u.id = b.staff_id AND $date_filter
        LEFT JOIN service_ratings sr ON b.id = sr.booking_id
        LEFT JOIN payment_records pr ON b.id = pr.booking_id
        WHERE u.role = 'staff'
        GROUP BY u.id, u.fullname
        ORDER BY appointments DESC
        LIMIT 5
    ");
    $stmt->execute();
    $top_staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT
            COUNT(DISTINCT user_id) as total_clients,
            COUNT(DISTINCT CASE WHEN b.created_at >= NOW() - INTERVAL '30 days' THEN b.user_id END) as new_clients,
            COUNT(DISTINCT CASE WHEN DATE(b.booking_date) < CURDATE() AND b.status = 'completed' THEN b.user_id END) as repeat_clients
        FROM bookings b
        WHERE $date_filter
    ");
    $stmt->execute();
    $client_metrics = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Dashboard query error: " . $e->getMessage());
    $overview = ['total_bookings' => 0, 'confirmed' => 0, 'pending' => 0, 'completed' => 0, 'total_revenue' => 0];
    $top_services = [];
    $daily_data = [];
    $top_staff = [];
    $client_metrics = ['total_clients' => 0, 'new_clients' => 0, 'repeat_clients' => 0];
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
            if (!empty($part)) {
                $initials .= strtoupper($part[0]);
            }
        }
        return $initials ?: 'AD';
    } catch (PDOException $e) {
        return 'AD';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - Salon Management</title>
  <link rel="stylesheet" href="../design-system.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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

    .navbar-right {
      display: flex;
      align-items: center;
      gap: var(--spacing-md);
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
      cursor: pointer;
    }

    .sidebar {
      position: fixed;
      left: 0;
      top: 60px;
      width: 250px;
      height: calc(100vh - 60px);
      background: #C061FF;
      padding: var(--spacing-lg) 0;
      z-index: var(--z-sticky);
      overflow-y: auto;
    }

    .sidebar-item {
      padding: var(--spacing-md) var(--spacing-lg);
      color: white;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: var(--spacing-md);
      transition: all var(--transition-fast);
    }

    .sidebar-item:hover,
    .sidebar-item.active {
      background: rgba(255, 255, 255, 0.2);
      padding-left: var(--spacing-xl);
    }

    .main-content {
      margin-left: 250px;
      margin-top: 60px;
      padding: var(--spacing-lg);
      min-height: calc(100vh - 60px);
    }

    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: var(--spacing-xl);
    }

    .time-range-selector {
      display: flex;
      gap: var(--spacing-sm);
    }

    .time-range-btn {
      padding: var(--spacing-sm) var(--spacing-md);
      border: 1px solid var(--color-border);
      background: white;
      border-radius: var(--radius-md);
      cursor: pointer;
      transition: all var(--transition-fast);
      font-size: var(--font-size-sm);
    }

    .time-range-btn.active {
      background: var(--color-primary);
      color: white;
      border-color: var(--color-primary);
    }

    .metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: var(--spacing-lg);
      margin-bottom: var(--spacing-xl);
    }

    .metric-card {
      background: white;
      padding: var(--spacing-lg);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm);
      border-left: 4px solid var(--color-primary);
    }

    .metric-label {
      color: var(--color-text-secondary);
      font-size: var(--font-size-sm);
      margin-bottom: var(--spacing-sm);
    }

    .metric-value {
      font-size: var(--font-size-3xl);
      font-weight: var(--font-weight-bold);
      color: var(--color-text-primary);
    }

    .metric-subtext {
      font-size: var(--font-size-sm);
      color: var(--color-text-tertiary);
      margin-top: var(--spacing-sm);
    }

    .charts-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
      gap: var(--spacing-lg);
      margin-bottom: var(--spacing-xl);
    }

    .chart-container {
      background: white;
      padding: var(--spacing-lg);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm);
      position: relative;
      height: 400px;
    }

    .chart-title {
      font-size: var(--font-size-lg);
      font-weight: var(--font-weight-semibold);
      margin-bottom: var(--spacing-md);
    }

    .table-container {
      background: white;
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm);
      overflow: hidden;
    }

    .table-header {
      padding: var(--spacing-lg);
      border-bottom: 1px solid var(--color-border);
      font-size: var(--font-size-lg);
      font-weight: var(--font-weight-semibold);
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: var(--spacing-md) var(--spacing-lg);
      text-align: left;
      border-bottom: 1px solid var(--color-border);
    }

    th {
      background: var(--color-background-alt);
      font-weight: var(--font-weight-semibold);
    }

    tbody tr:hover {
      background: var(--color-background-alt);
    }

    .empty-state {
      text-align: center;
      padding: var(--spacing-3xl) var(--spacing-lg);
      color: var(--color-text-tertiary);
    }

    @media (max-width: 1024px) {
      .sidebar {
        width: 200px;
      }

      .main-content {
        margin-left: 200px;
      }

      .charts-grid {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 768px) {
      .sidebar {
        position: fixed;
        left: -250px;
        width: 250px;
        transition: left var(--transition-base);
      }

      .sidebar.active {
        left: 0;
      }

      .main-content {
        margin-left: 0;
      }

      .metrics-grid {
        grid-template-columns: 1fr;
      }

      .charts-grid {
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
    <div class="navbar-right">
      <div class="profile-avatar"><?= get_user_initials() ?></div>
    </div>
  </div>

  <div class="sidebar">
    <a href="dashboard.php" class="sidebar-item active">
      <i class="fas fa-chart-line"></i>
      Dashboard
    </a>
    <a href="clients.php" class="sidebar-item">
      <i class="fas fa-users"></i>
      Clients
    </a>
    <a href="resources.php" class="sidebar-item">
      <i class="fas fa-spa"></i>
      Services
    </a>
    <a href="members.php" class="sidebar-item">
      <i class="fas fa-user-tie"></i>
      Staff
    </a>
    <a href="reports.php" class="sidebar-item">
      <i class="fas fa-file-alt"></i>
      Reports
    </a>
    <a href="logout.php" class="sidebar-item">
      <i class="fas fa-sign-out-alt"></i>
      Logout
    </a>
  </div>

  <div class="main-content">
    <div class="header">
      <h1>Dashboard</h1>
      <div class="time-range-selector">
        <?php foreach ($time_filters as $key => $label): ?>
          <a href="?range=<?= $key ?>" class="time-range-btn <?= $time_range === $key ? 'active' : '' ?>">
            <?= $label ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="metrics-grid">
      <div class="metric-card">
        <div class="metric-label">Total Bookings</div>
        <div class="metric-value"><?= number_format($overview['total_bookings'] ?? 0) ?></div>
        <div class="metric-subtext">
          <i class="fas fa-check-circle" style="color: #10b981;"></i>
          <?= number_format($overview['confirmed'] ?? 0) ?> Confirmed
        </div>
      </div>

      <div class="metric-card">
        <div class="metric-label">Total Revenue</div>
        <div class="metric-value">₱<?= number_format($overview['total_revenue'] ?? 0, 2) ?></div>
        <div class="metric-subtext">
          From <?= $time_filters[$time_range] ?> period
        </div>
      </div>

      <div class="metric-card">
        <div class="metric-label">Total Clients</div>
        <div class="metric-value"><?= number_format($client_metrics['total_clients'] ?? 0) ?></div>
        <div class="metric-subtext">
          <i class="fas fa-star" style="color: #f59e0b;"></i>
          <?= number_format($client_metrics['repeat_clients'] ?? 0) ?> Returning
        </div>
      </div>

      <div class="metric-card">
        <div class="metric-label">Active Staff</div>
        <div class="metric-value"><?= count($top_staff) ?></div>
        <div class="metric-subtext">
          Professionals serving clients
        </div>
      </div>
    </div>

    <div class="charts-grid">
      <div class="chart-container">
        <div class="chart-title">Top Services</div>
        <canvas id="serviceChart"></canvas>
      </div>

      <div class="chart-container">
        <div class="chart-title">Revenue Trend</div>
        <canvas id="revenueChart"></canvas>
      </div>
    </div>

    <div class="table-container">
      <div class="table-header">Top Performing Staff</div>
      <?php if (!empty($top_staff)): ?>
        <table>
          <thead>
            <tr>
              <th>Staff Member</th>
              <th>Appointments</th>
              <th>Rating</th>
              <th>Revenue</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($top_staff as $staff): ?>
              <tr>
                <td><?= htmlspecialchars($staff['fullname']) ?></td>
                <td><?= number_format($staff['appointments']) ?></td>
                <td>
                  <?= number_format($staff['avg_rating'] ?? 0, 1) ?>
                  <i class="fas fa-star" style="color: #f59e0b;"></i>
                </td>
                <td>₱<?= number_format($staff['revenue'] ?? 0, 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <p>No data available for this period</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
    const serviceData = <?= json_encode($top_services) ?>;
    const dailyData = <?= json_encode($daily_data) ?>;

    if (serviceData.length > 0) {
      const serviceCtx = document.getElementById('serviceChart').getContext('2d');
      new Chart(serviceCtx, {
        type: 'doughnut',
        data: {
          labels: serviceData.map(s => s.name),
          datasets: [{
            data: serviceData.map(s => s.count),
            backgroundColor: [
              '#C061FF', '#FFC5D3', '#10b981', '#3b82f6', '#f59e0b',
              '#ef4444', '#06b6d4', '#ec4899', '#8b5cf6', '#6366f1'
            ]
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'bottom'
            }
          }
        }
      });
    }

    if (dailyData.length > 0) {
      const revenueCtx = document.getElementById('revenueChart').getContext('2d');
      new Chart(revenueCtx, {
        type: 'line',
        data: {
          labels: dailyData.map(d => new Date(d.booking_day).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })),
          datasets: [{
            label: 'Revenue (₱)',
            data: dailyData.map(d => parseFloat(d.revenue || 0)),
            borderColor: '#C061FF',
            backgroundColor: 'rgba(192, 97, 255, 0.1)',
            tension: 0.4,
            fill: true
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: true
            }
          },
          scales: {
            y: {
              beginAtZero: true
            }
          }
        }
      });
    }
  </script>
</body>
</html>
