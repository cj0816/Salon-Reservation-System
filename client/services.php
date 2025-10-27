<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// When the form is submitted with selected services, store them in session and redirect.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selectedServices'])) {
    // Decode the JSON string from the hidden field.
    $selectedServices = json_decode($_POST['selectedServices'], true);
    // Store the selected services in the session.
    $_SESSION['selectedServices'] = $selectedServices;
    
    // Calculate a total price using dummy pricing (you can replace this with a database query).
    $_SESSION['totalPrice'] = 0;
    foreach ($selectedServices as $serviceName) {
        if (strtolower($serviceName) === 'haircut') {
            $_SESSION['totalPrice'] += 20.00;
        } elseif (strtolower($serviceName) === 'manicure') {
            $_SESSION['totalPrice'] += 50.00;
        }
        // Additional service pricing logic as needed.
    }
    
    // Use the first selected service as the expertise value (adjust as needed).
    $expertise = !empty($selectedServices) ? $selectedServices[0] : '';
    
    // Redirect to selectingstaff.php with expertise in the query string.
    header('Location: selectingstaff.php?expertise=' . urlencode($expertise));
    exit;
}

// Retrieve resources (services) from the database.
$stmt = $pdo->query("SELECT * FROM resources ORDER BY name ASC");
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Our Services</title>
  <style>
    /* Basic reset and base styling */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Arial, sans-serif;
    }
    body {
      background-color: #f8f9fa;
      padding-top: 60px; /* Space for fixed top nav */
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
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .menu-button {
      cursor: pointer;
      border: none;
      background: none;
      font-size: 24px;
      color: #000;
    }
    .right-nav {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .search-bar {
      width: 200px;
      max-width: 300px;
      padding: 6px 12px;
      border: none;
      border-radius: 20px;
      background-color: #e58e9d;
      color: #fff;
      font-size: 14px;
      outline: none;
    }
    .search-bar::placeholder {
      color: #fff;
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
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 1px solid rgba(255,255,255,0.2);
    }
    .nav-item:hover, .nav-item.active {
      background-color: rgba(255,255,255,0.2);
    }
    /* Content Area */
    .content {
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
      font-size: 20px;
      font-weight: 600;
      text-transform: uppercase;
      margin-bottom: 20px;
      color: #202124;
    }
    .services-list {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 16px;
    }
    .service-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px 16px;
      background-color: #fff;
      border-radius: 8px;
      box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    .service-info {
      display: flex;
      flex-direction: column;
    }
    .service-name {
      font-size: 16px;
      font-weight: bold;
      color: #202124;
    }
    /* Updated Details: Only Price is shown */
    .service-details {
      font-size: 14px;
      color: #555;
    }
    .add-btn {
      background-color: #28a745;
      color: #fff;
      border: none;
      border-radius: 50%;
      width: 32px;
      height: 32px;
      font-size: 18px;
      cursor: pointer;
    }
    /* Modal Popup for Selected Services */
    .modal {
      display: none;
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 320px;
      background: linear-gradient(135deg, #ffffff, #f1f1f1);
      border-radius: 12px;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
      z-index: 2000;
      padding: 20px;
      color: #333;
    }
    .modal.active {
      display: block;
    }
    .modal-header {
      display: flex;
      justify-content: flex-end;
    }
    .close-btn {
      background: none;
      border: none;
      font-size: 20px;
      cursor: pointer;
      color: #333;
    }
    .modal-list {
      list-style: none;
      margin: 16px 0;
    }
    .modal-list li {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid #ddd;
    }
    .modal-list li:last-child {
      border-bottom: none;
    }
    .bullet {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background-color: #333;
      margin-right: 8px;
    }
    .modal-delete-btn {
      background: none;
      border: none;
      color: #dc3545;
      font-size: 16px;
      cursor: pointer;
    }
    .confirm-btn {
      width: 100%;
      padding: 12px;
      background-color: #FFC5D3;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-top: 12px;
    }
    .confirm-btn:hover {
      background-color: #ffb3c1;
    }
  </style>
</head>
<body>
  <!-- Top Navigation -->
  <nav class="nav-container">
    <button class="menu-button">☰</button>
    <div class="right-nav">
      <input type="text" class="search-bar" placeholder="Search...">
    </div>
  </nav>

  <!-- Side Navigation Drawer -->
  <div class="nav-drawer" id="sideDrawer">
    <a href="profile.php" class="nav-item">Profile</a>
    <a href="services.php" class="nav-item active">Services</a>
    <a href="history.php" class="nav-item">History</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="content">
    <div class="dashboard-section">
      <h2 class="section-title">Our Services</h2>
      <ul class="services-list">
        <?php foreach ($resources as $resource): ?>
          <li class="service-item" data-id="<?= $resource['id'] ?>">
            <div class="service-info">
              <span class="service-name"><?= htmlspecialchars($resource['name']) ?></span>
              <span class="service-details">
                Price: ₱<?= number_format($resource['price'], 2) ?>
              </span>
            </div>
            <button type="button" class="add-btn">+</button>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <!-- Hidden Form to Submit Selected Services -->
  <form id="serviceForm" method="POST" action="services.php" style="display: none;">
    <input type="hidden" name="selectedServices" id="selectedServicesInput" />
  </form>

  <!-- Modal Popup for Selected Services -->
  <div class="modal" id="serviceModal">
    <div class="modal-header">
      <button class="close-btn" id="closeModalBtn">✖</button>
    </div>
    <ul class="modal-list" id="modalList">
      <!-- List items will be inserted dynamically -->
    </ul>
    <button class="confirm-btn" id="confirmModalBtn">Confirm</button>
  </div>

  <script>
    // Toggle Side Navigation Drawer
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

    // Search bar functionality: filter services based on input
    const searchBar = document.querySelector('.search-bar');
    const serviceItems = document.querySelectorAll('.service-item');
    searchBar.addEventListener('input', () => {
      const query = searchBar.value.toLowerCase().trim();
      serviceItems.forEach(item => {
        const serviceName = item.querySelector('.service-name').textContent.toLowerCase();
        item.style.display = serviceName.includes(query) ? 'flex' : 'none';
      });
    });

    // Modal functionality for service selection.
    const serviceModal = document.getElementById('serviceModal');
    const closeModalBtn = document.getElementById('closeModalBtn');
    const confirmModalBtn = document.getElementById('confirmModalBtn');
    const modalList = document.getElementById('modalList');

    // Array to hold selected services.
    let selectedServices = [];

    function updateModalList() {
      modalList.innerHTML = '';
      selectedServices.forEach((service, index) => {
        const li = document.createElement('li');
        li.style.display = 'flex';
        li.style.justifyContent = 'space-between';
        li.style.alignItems = 'center';

        // Left part: bullet and service name.
        const leftDiv = document.createElement('div');
        leftDiv.style.display = 'flex';
        leftDiv.style.alignItems = 'center';
        leftDiv.style.gap = '8px';

        const bullet = document.createElement('span');
        bullet.className = 'bullet';
        const serviceSpan = document.createElement('span');
        serviceSpan.textContent = service;
        leftDiv.appendChild(bullet);
        leftDiv.appendChild(serviceSpan);

        // Right part: delete button.
        const delBtn = document.createElement('button');
        delBtn.className = 'modal-delete-btn';
        delBtn.textContent = '✖';
        delBtn.addEventListener('click', () => {
          selectedServices.splice(index, 1);
          updateModalList();
          if (selectedServices.length === 0) {
            serviceModal.classList.remove('active');
          }
        });

        li.appendChild(leftDiv);
        li.appendChild(delBtn);
        modalList.appendChild(li);
      });
    }

    // When a plus button is clicked, add that service to the selection.
    const addButtons = document.querySelectorAll('.add-btn');
    addButtons.forEach(btn => {
      btn.addEventListener('click', (e) => {
        const serviceName = e.target.closest('.service-item').querySelector('.service-name').textContent;
        if (!selectedServices.includes(serviceName)) {
          selectedServices.push(serviceName);
        }
        // Limit selection if needed.
        if (selectedServices.length > 4) {
          selectedServices = selectedServices.slice(-4);
        }
        updateModalList();
        serviceModal.classList.add('active');
      });
    });

    // Close modal when clicking the close button.
    closeModalBtn.addEventListener('click', () => {
      serviceModal.classList.remove('active');
    });
    // Also close modal when clicking outside of it.
    window.addEventListener('click', (e) => {
      if (e.target === serviceModal) {
        serviceModal.classList.remove('active');
      }
    });
    
    // When the confirm button in the modal is clicked, pass the selected services to the hidden form and submit.
    confirmModalBtn.addEventListener('click', () => {
      document.getElementById('selectedServicesInput').value = JSON.stringify(selectedServices);
      document.getElementById('serviceForm').submit();
    });
  </script>
</body>
</html>
