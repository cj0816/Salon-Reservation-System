<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// Redirect if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /SALON/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_resource') {
        $name   = trim($_POST['resource_name'] ?? '');
        $days   = trim($_POST['resource_days'] ?? '');
        $time   = trim($_POST['resource_time'] ?? '');
        $staff  = trim($_POST['resource_staff'] ?? '');
        $price  = floatval($_POST['resource_price'] ?? 0);
        if ($name && $days && $time && $staff) {
            $stmt = $pdo->prepare("INSERT INTO resources (name, available_days, available_time, staff, price) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $days, $time, $staff, $price]);
            $_SESSION['success'] = "Resource added successfully.";
        } else {
            $_SESSION['error'] = "Please fill in all fields for the new resource.";
        }
    } elseif ($action === 'edit_resource') {
        $id     = intval($_POST['resource_id'] ?? 0);
        $name   = trim($_POST['resource_name'] ?? '');
        $days   = trim($_POST['resource_days'] ?? '');
        $time   = trim($_POST['resource_time'] ?? '');
        $staff  = trim($_POST['resource_staff'] ?? '');
        $price  = floatval($_POST['resource_price'] ?? 0);
        if ($id && $name && $days && $time && $staff) {
            $stmt = $pdo->prepare("UPDATE resources SET name = ?, available_days = ?, available_time = ?, staff = ?, price = ? WHERE id = ?");
            $stmt->execute([$name, $days, $time, $staff, $price, $id]);
            $_SESSION['success'] = "Resource updated successfully.";
        } else {
            $_SESSION['error'] = "Please fill in all fields for editing resource.";
        }
    } elseif ($action === 'delete_resource') {
        $id = intval($_POST['resource_id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Resource deleted successfully.";
        } else {
            $_SESSION['error'] = "Invalid resource id.";
        }
    }
    header("Location: resources.php");
    exit;
}

// Fetch resources from the database
$stmt = $pdo->prepare("SELECT * FROM resources ORDER BY name ASC");
$stmt->execute();
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Resource Center</title>
  <style>
    /* Base Styles */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Arial, sans-serif;
    }
    body {
      background-color: #f8f9fa;
    }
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
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    .left-nav {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .menu-button {
      cursor: pointer;
      padding: 8px;
      border: none;
      background: none;
      font-size: 24px;
      color: #000;
    }
    .page-title {
      font-size: 18px;
      font-weight: 600;
      text-transform: uppercase;
      color: #333;
    }
    .right-nav {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .search-bar {
      background-color: #e58e9d;
      border: none;
      padding: 6px 12px;
      border-radius: 20px;
      width: 200px;
      color: #fff;
    }
    .search-bar::placeholder {
      color: #fff;
    }
    .add-button {
      background-color: #28a745; 
      color: #fff;
      border: none;
      border-radius: 50%;
      width: 36px;
      height: 36px;
      font-size: 24px;
      cursor: pointer;
    }
    /* Side Navigation Drawer */
    .nav-drawer {
      position: fixed;
      left: -250px;
      top: 0;
      width: 250px;
      height: 100%;
      background-color: #C061FF;
      box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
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
      border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }
    .nav-item:hover {
      background-color: rgba(255, 255, 255, 0.1);
    }
    .nav-item.active {
      background-color: rgba(255, 255, 255, 0.2);
    }
    /* Content */
    .content {
      margin-top: 70px; 
      padding: 24px;
      transition: margin-left 0.3s;
    }
    .dashboard-section {
      background:#fff; 
      border-radius: 8px;
      padding: 24px;
      margin-bottom: 24px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    .section-title {
      color: #202124;
      margin-bottom: 20px;
      font-size: 20px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .resource-list {
      list-style: none;
      margin-top: 16px;
    }
    .resource-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px 8px;
      background-color: #fff;
      border-radius: 6px;
      margin-bottom: 12px;
      box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }
    .resource-item:last-child {
      margin-bottom: 0;
    }
    .resource-info {
      display: flex;
      flex-direction: column;
    }
    .resource-name {
      font-size: 16px;
      color: #202124;
      font-weight: bold;
    }
    .resource-details {
      font-size: 14px;
      color: #555;
    }
    .resource-actions {
      display: flex;
      gap: 8px;
    }
    .edit-btn,
    .delete-btn {
      border: none;
      border-radius: 4px;
      padding: 6px 12px;
      font-size: 14px;
      cursor: pointer;
      color: #fff;
    }
    .edit-btn {
      background-color: #2196F3; 
    }
    .delete-btn {
      background-color: #dc3545; 
    }
    /* Modal Form */
    .resource-form-modal {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background-color: #fff;
      border: 1px solid #ccc;
      border-radius: 6px;
      padding: 20px;
      z-index: 2000;
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
      display: none;
      width: 300px;
    }
    .resource-form-modal h3 {
      margin-bottom: 12px;
      font-size: 18px;
      text-align: center;
    }
    .resource-form-modal label {
      display: block;
      margin-top: 8px;
      font-size: 14px;
      color: #333;
    }
    .resource-form-modal input {
      width: 100%;
      padding: 6px 8px;
      margin-top: 4px;
      border: 1px solid #ccc;
      border-radius: 4px;
    }
    .form-buttons {
      margin-top: 12px;
      text-align: right;
    }
    .form-buttons button {
      padding: 6px 12px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 14px;
      margin-left: 8px;
    }
    .save-btn {
      background-color: #28a745;
      color: #fff;
    }
    .cancel-btn {
      background-color: #dc3545;
      color: #fff;
    }
    /* Responsive adjustments */
    @media (max-width: 600px) {
      .search-bar {
        width: 120px;
      }
      .add-button {
        width: 30px;
        height: 30px;
        font-size: 18px;
      }
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <div class="left-nav">
      <button class="menu-button">☰</button>
    </div>
    <div class="right-nav">
      <input type="text" class="search-bar" placeholder="Search" />
      <button class="add-button" id="addResourceBtn">+</button>
    </div>
  </nav>

  <!-- Side Navigation Drawer -->
  <div class="nav-drawer" id="sideDrawer">
    <a href="dashboard.php" class="nav-item">Dashboard</a>
    <a href="clients.php" class="nav-item">Clients</a>
    <a href="resources.php" class="nav-item active">Resources Center</a>
    <a href="reports.php" class="nav-item ">Reports</a>
  </div>

  <!-- Main Content -->
  <div class="content" id="mainContent">
    <div class="dashboard-section">
      <h2 class="section-title">Resources Center</h2>
      <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
      <?php endif; ?>
      <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
      <?php endif; ?>
      <ul class="resource-list" id="resourceList">
        <?php foreach ($resources as $resource): ?>
        <li class="resource-item" data-id="<?= $resource['id'] ?>">
          <div class="resource-info">
            <span class="resource-name"><?= htmlspecialchars($resource['name']) ?></span>
            <span class="resource-details">
              Days: <?= htmlspecialchars($resource['available_days']) ?> | 
              Time: <?= htmlspecialchars($resource['available_time']) ?> | 
              Staff: <?= htmlspecialchars($resource['staff']) ?> | 
              Price: ₱<?= number_format($resource['price'], 2) ?>
            </span>
          </div>
          <div class="resource-actions">
            <!-- Edit button will open modal with pre-filled values -->
            <button class="edit-btn">Edit</button>
            <!-- Delete button wrapped in a form -->
            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this resource?');">
              <input type="hidden" name="resource_id" value="<?= $resource['id'] ?>">
              <input type="hidden" name="action" value="delete_resource">
              <button type="submit" class="delete-btn">Delete</button>
            </form>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <!-- Add Resource Modal Form -->
  <div class="resource-form-modal" id="addResourceForm">
    <form method="POST" id="addResourceFormContent">
      <h3>Add New Resource</h3>
      <label for="newResourceName">Resource Name</label>
      <input type="text" id="newResourceName" name="resource_name" placeholder="Enter resource name" required />
      <label for="newResourceDays">Available Days</label>
      <input type="text" id="newResourceDays" name="resource_days" placeholder="e.g., Mon-Fri" required />
      <label for="newResourceTime">Available Time</label>
      <input type="text" id="newResourceTime" name="resource_time" placeholder="e.g., 9am-5pm" required />
      <label for="newResourceStaff">Staff</label>
      <input type="text" id="newResourceStaff" name="resource_staff" placeholder="Enter staff name" required />
      <label for="newResourcePrice">Price (₱)</label>
      <input type="number" step="0.01" id="newResourcePrice" name="resource_price" placeholder="e.g., 29.99" required />
      <div class="form-buttons">
        <input type="hidden" name="action" value="add_resource">
        <button type="submit" class="save-btn">Save</button>
        <button type="button" class="cancel-btn" id="cancelResourceBtn">Cancel</button>
      </div>
    </form>
  </div>

  <!-- Edit Resource Modal Form -->
  <div class="resource-form-modal" id="editResourceForm">
    <form method="POST" id="editResourceFormContent">
      <h3>Edit Resource</h3>
      <label for="editResourceName">Resource Name</label>
      <input type="text" id="editResourceName" name="resource_name" placeholder="Enter resource name" required />
      <label for="editResourceDays">Available Days</label>
      <input type="text" id="editResourceDays" name="resource_days" placeholder="e.g., Mon-Fri" required />
      <label for="editResourceTime">Available Time</label>
      <input type="text" id="editResourceTime" name="resource_time" placeholder="e.g., 9am-5pm" required />
      <label for="editResourceStaff">Staff</label>
      <input type="text" id="editResourceStaff" name="resource_staff" placeholder="Enter staff name" required />
      <label for="editResourcePrice">Price (₱)</label>
      <input type="number" step="0.01" id="editResourcePrice" name="resource_price" placeholder="e.g., 29.99" required />
      <div class="form-buttons">
        <input type="hidden" name="resource_id" id="editResourceId" value="">
        <input type="hidden" name="action" value="edit_resource">
        <button type="submit" class="save-btn">Save</button>
        <button type="button" class="cancel-btn" id="cancelEditResourceBtn">Cancel</button>
      </div>
    </form>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      // Side Drawer Toggle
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

      // Search Bar Functionality
      const searchBar = document.querySelector('.search-bar');
      const resourceList = document.getElementById('resourceList');
      searchBar.addEventListener('input', function() {
        const filter = this.value.toLowerCase();
        const resources = resourceList.querySelectorAll('.resource-item');
        resources.forEach(resource => {
          const text = resource.textContent.toLowerCase();
          resource.style.display = text.includes(filter) ? '' : 'none';
        });
      });

      // Add Resource Modal Functionality
      const addButton = document.getElementById('addResourceBtn');
      const addResourceForm = document.getElementById('addResourceForm');
      const cancelResourceBtn = document.getElementById('cancelResourceBtn');
      addButton.addEventListener('click', () => {
        addResourceForm.style.display = 'block';
      });
      cancelResourceBtn.addEventListener('click', () => {
        addResourceForm.style.display = 'none';
        document.getElementById('addResourceFormContent').reset();
      });

      // Edit Resource Modal Functionality
      const editResourceForm = document.getElementById('editResourceForm');
      const cancelEditResourceBtn = document.getElementById('cancelEditResourceBtn');
      let currentEditingItem = null;

      cancelEditResourceBtn.addEventListener('click', () => {
        editResourceForm.style.display = 'none';
        document.getElementById('editResourceFormContent').reset();
        currentEditingItem = null;
      });

      // Use event delegation on resource list for edit button
      resourceList.addEventListener('click', function(e) {
        if (e.target.classList.contains('edit-btn')) {
          currentEditingItem = e.target.closest('.resource-item');
          const resourceId = currentEditingItem.getAttribute('data-id');
          const resourceName = currentEditingItem.querySelector('.resource-name').textContent;
          const detailsText = currentEditingItem.querySelector('.resource-details').textContent;
          // Expected format: "Days: ... | Time: ... | Staff: ... | Price: ₱..."
          const detailsParts = detailsText.split('|').map(part => part.trim());
          const resourceDays = detailsParts[0].replace('Days: ', '');
          const resourceTime = detailsParts[1].replace('Time: ', '');
          const resourceStaff = detailsParts[2].replace('Staff: ', '');
          const resourcePrice = detailsParts[3].replace('Price: ₱', '');
          
          document.getElementById('editResourceId').value = resourceId;
          document.getElementById('editResourceName').value = resourceName;
          document.getElementById('editResourceDays').value = resourceDays;
          document.getElementById('editResourceTime').value = resourceTime;
          document.getElementById('editResourceStaff').value = resourceStaff;
          document.getElementById('editResourcePrice').value = resourcePrice;
          editResourceForm.style.display = 'block';
        }
      });
    });
  </script>
</body>
</html>
