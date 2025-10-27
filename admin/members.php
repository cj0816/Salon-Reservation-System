<?php
session_start();
require_once __DIR__ . '/../db_config.php';

// Redirect if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /SALON/login.php');
    exit;
}

/* 
Ensure your schema includes staff-related columns in the users table, for example:
ALTER TABLE users
  ADD COLUMN bio TEXT DEFAULT '',
  ADD COLUMN expertise VARCHAR(255) DEFAULT '',
  ADD COLUMN status ENUM('active','inactive') DEFAULT 'active';
*/

// Function to compute user initials (first letter of first two words)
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
            return $initials ?: 'AD';
        } catch(PDOException $e) {
            return 'AD';
        }
    }
    return 'AD';
}

// Handle POST submissions for add, delete, and edit actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add new member (with role 'staff')
    if (isset($_POST['add_member'])) {
        $fullname   = trim($_POST['fullname']);
        $email      = trim($_POST['email']);
        $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role       = 'staff';  
        $expertise  = trim($_POST['expertise']);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (fullname, email, password, role, expertise, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$fullname, $email, $password, $role, $expertise]);
            $_SESSION['success'] = "Member added successfully";
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error adding member: " . $e->getMessage();
        }
    }
    // Delete member (only staff)
    elseif (isset($_POST['delete_member'])) {
        $memberId = $_POST['member_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'staff'");
            $stmt->execute([$memberId]);
            $_SESSION['success'] = "Member deleted successfully";
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error deleting member: " . $e->getMessage();
        }
    }
    // Edit member: update fullname and expertise (only staff)
    elseif (isset($_POST['edit_member'])) {
        $memberId  = $_POST['member_id'];
        $fullname  = trim($_POST['edit_fullname']);
        $expertise = trim($_POST['edit_expertise']);
        try {
            $stmt = $pdo->prepare("UPDATE users SET fullname = ?, expertise = ? WHERE id = ? AND role = 'staff'");
            $stmt->execute([$fullname, $expertise, $memberId]);
            $_SESSION['success'] = "Member updated successfully";
        } catch(PDOException $e) {
            $_SESSION['error'] = "Error updating member: " . $e->getMessage();
        }
    }
    header("Location: members.php");
    exit;
}

// Retrieve all staff members from the users table
$members = [];
try {
    $stmt = $pdo->query("SELECT id, fullname, email, role, expertise FROM users WHERE role = 'staff' ORDER BY fullname ASC");
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $_SESSION['error'] = "Error loading members: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Members</title>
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
    .right-nav { display: flex; align-items: center; gap: 16px; }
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
    .profile-circle {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background-color: #1a73e8;
      cursor: pointer;
      border: 2px solid #dcdcdc;
      transition: transform 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 500;
      color: white;
    }
    .profile-circle:hover { transform: scale(1.1); }
    
    /* Navigation Drawer */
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
    
    /* Profile Drawer */
    .profile-drawer {
      position: absolute;
      right: 32px;
      top: 70px;
      background-color: #C061FF;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      border-radius: 8px;
      padding: 16px;
      display: none;
      z-index: 1000;
    }
    .profile-drawer.active { display: block; }
    .profile-drawer .nav-item {
      border: none;
      padding: 8px 0;
      text-transform: none;
    }
    
    /* Main Content */
    .content { margin-top: 70px; padding: 24px; }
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
      font-size: 20px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    /* Table Styling */
    table {
      width: 100%;
      border-collapse: collapse;
      position: relative;
    }
    th, td {
      padding: 8px;
      text-align: left;
      border-bottom: 1px solid #eee;
    }
    th { border-bottom: 2px solid #ddd; }
    td:last-child { text-align: right; }
    /* Expertise Column */
    .expertise-col { font-size: 14px; color: #555; }
    /* Action Buttons (Side by Side) */
    .action-buttons {
      display: inline-flex;
      gap: 8px;
      align-items: center;
      justify-content: center;
    }
    .action-btn {
      border: none;
      border-radius: 50%;
      width: 30px;
      height: 30px;
      font-size: 18px;
      cursor: pointer;
    }
    .edit-btn { background-color: #1a73e8; color: #fff; }
    .delete-btn { background-color: #dc3545; color: #fff; }
    
    /* Add Member Modal */
    .member-form-modal {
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
    .member-form-modal h3 {
      margin-bottom: 12px;
      font-size: 18px;
      text-align: center;
    }
    .member-form-modal label {
      display: block;
      margin-top: 8px;
      font-size: 14px;
      color: #333;
    }
    .member-form-modal input {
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
    .save-btn { background-color: #28a745; color: #fff; }
    .cancel-btn { background-color: #dc3545; color: #fff; }
    
    /* Edit Modal Header */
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
    
    /* Alerts */
    .alert {
      padding: 12px;
      margin-bottom: 16px;
      border-radius: 4px;
    }
    .alert-success {
      background-color: #e8f5e9;
      color: #2e7d32;
      border: 1px solid #c8e6c9;
    }
    .alert-error {
      background-color: #ffebee;
      color: #d32f2f;
      border: 1px solid #ffcdd2;
    }
  </style>
</head>
<body>
  <nav class="nav-container">
    <button class="menu-button" id="menuButton">☰</button>
    <div class="right-nav">
      <button class="add-button" id="addMemberBtn">+</button>
      <div class="profile-circle"><?= get_user_initials() ?></div>
    </div>
  </nav>

  <!-- Navigation Drawer -->
  <div class="nav-drawer" id="navDrawer">
    <a href="dashboard.php" class="nav-item">Dashboard</a>
    <a href="clients.php" class="nav-item">Clients</a>
    <a href="resources.php" class="nav-item">Resources Center</a>
    <a href="reports.php" class="nav-item">Reports</a>
  </div>

  <!-- Profile Drawer -->
  <div class="profile-drawer" id="profileDrawer">
    <a href="members.php" class="nav-item active">Members</a>
    <a href="logout.php" class="nav-item">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="content">
    <?php if(isset($_SESSION['error'])): ?>
      <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <?php if(isset($_SESSION['success'])): ?>
      <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <div class="dashboard-section">
      <h2 class="section-title">Members</h2>
      <table id="membersTable">
        <thead>
          <tr>
            <th>Full Name</th>
            <th>Role</th>
            <th>Email</th>
            <th>Expertise</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($members as $member): ?>
          <tr data-id="<?= $member['id'] ?>">
            <td class="member-fullname"><?= htmlspecialchars($member['fullname']) ?></td>
            <td><?= htmlspecialchars($member['role']) ?></td>
            <td><?= htmlspecialchars($member['email']) ?></td>
            <td class="expertise-col"><?= htmlspecialchars($member['expertise']) ?></td>
            <td class="action-cell">
              <div class="action-buttons">
                <button class="action-btn edit-btn" data-id="<?= $member['id'] ?>">✎</button>
                <form method="POST" style="display: inline;">
                  <input type="hidden" name="member_id" value="<?= $member['id'] ?>">
                  <button type="submit" name="delete_member" class="action-btn delete-btn">✖</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add Member Modal -->
  <div class="member-form-modal" id="addMemberModal">
    <div class="modal-header">
      <button class="close-btn" id="closeAddModalBtn">X</button>
    </div>
    <h3>Add New Member</h3>
    <form method="POST" id="addMemberFormInner">
      <label for="memberName">Full Name</label>
      <input type="text" id="memberName" name="fullname" required>
      <label for="memberEmail">Email</label>
      <input type="email" id="memberEmail" name="email" required>
      <label for="memberPassword">Password</label>
      <input type="password" id="memberPassword" name="password" required>
      <label for="memberExpertise">Expertise</label>
      <input type="text" id="memberExpertise" name="expertise" placeholder="Enter expertise" required>
      <div class="form-buttons">
        <button type="submit" name="add_member" class="save-btn">Save</button>
        <button type="button" class="cancel-btn" id="cancelAddBtn">Cancel</button>
      </div>
    </form>
  </div>

  <!-- Edit Member Modal -->
  <div class="member-form-modal" id="editMemberForm">
    <div class="modal-header">
      <button class="close-btn" id="closeEditModalBtn">X</button>
    </div>
    <h3>Edit Member</h3>
    <form method="POST" id="editMemberFormInner">
      <input type="hidden" name="member_id" id="editMemberId">
      <label for="edit_fullname">Full Name</label>
      <input type="text" id="edit_fullname" name="edit_fullname" required>
      <label for="edit_expertise">Expertise</label>
      <input type="text" id="edit_expertise" name="edit_expertise" placeholder="Enter expertise" required>
      <div class="form-buttons">
        <button type="submit" name="edit_member" class="save-btn">Save</button>
        <button type="button" class="cancel-btn" id="cancelEditBtn">Cancel</button>
      </div>
    </form>
  </div>

  <script>
    // Toggle Navigation Drawer
    const menuButton = document.getElementById('menuButton');
    const navDrawer = document.getElementById('navDrawer');
    menuButton.addEventListener('click', () => {
      navDrawer.classList.toggle('active');
      profileDrawer.classList.remove('active');
    });
    window.addEventListener('click', (e) => {
      if (!e.target.closest('#navDrawer') && !e.target.closest('#menuButton')) {
        navDrawer.classList.remove('active');
      }
    });

    // Toggle Profile Drawer
    const profileCircle = document.querySelector('.profile-circle');
    const profileDrawer = document.getElementById('profileDrawer');
    profileCircle.addEventListener('click', (e) => {
      e.stopPropagation();
      profileDrawer.classList.toggle('active');
      navDrawer.classList.remove('active');
    });
    window.addEventListener('click', (e) => {
      if (!e.target.closest('#profileDrawer') && !e.target.closest('.profile-circle')) {
        profileDrawer.classList.remove('active');
      }
    });

    // Add Member Modal Handling
    const addMemberBtn = document.getElementById('addMemberBtn');
    const addMemberModal = document.getElementById('addMemberModal');
    const cancelAddBtn = document.getElementById('cancelAddBtn');
    const closeAddModalBtn = document.getElementById('closeAddModalBtn');

    addMemberBtn.addEventListener('click', () => {
      addMemberModal.style.display = 'block';
    });

    cancelAddBtn.addEventListener('click', () => {
      addMemberModal.style.display = 'none';
      document.getElementById('addMemberFormInner').reset();
    });

    closeAddModalBtn.addEventListener('click', () => {
      addMemberModal.style.display = 'none';
      document.getElementById('addMemberFormInner').reset();
    });

    window.addEventListener('click', (e) => {
      if (e.target === addMemberModal) {
        addMemberModal.style.display = 'none';
        document.getElementById('addMemberFormInner').reset();
      }
    });

    // Edit Member Modal Handling
    const editButtons = document.querySelectorAll('.edit-btn');
    const editMemberForm = document.getElementById('editMemberForm');
    const cancelEditBtn = document.getElementById('cancelEditBtn');
    const closeEditModalBtn = document.getElementById('closeEditModalBtn');
    const editMemberIdInput = document.getElementById('editMemberId');
    const editFullnameInput = document.getElementById('edit_fullname');
    const editExpertiseInput = document.getElementById('edit_expertise');

    editButtons.forEach(btn => {
      btn.addEventListener('click', (e) => {
        const row = e.target.closest('tr');
        const memberId = row.getAttribute('data-id');
        const fullname = row.querySelector('.member-fullname').textContent;
        const expertise = row.querySelector('.expertise-col').textContent;
        editMemberIdInput.value = memberId;
        editFullnameInput.value = fullname;
        editExpertiseInput.value = expertise;
        editMemberForm.style.display = 'block';
      });
    });

    cancelEditBtn.addEventListener('click', () => {
      editMemberForm.style.display = 'none';
      document.getElementById('editMemberFormInner').reset();
    });

    closeEditModalBtn.addEventListener('click', () => {
      editMemberForm.style.display = 'none';
      document.getElementById('editMemberFormInner').reset();
    });

    window.addEventListener('click', (e) => {
      if (e.target === editMemberForm) {
        editMemberForm.style.display = 'none';
        document.getElementById('editMemberFormInner').reset();
      }
    });
  </script>
</body>
</html>
