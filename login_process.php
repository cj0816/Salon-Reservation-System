<?php
session_start();
require_once __DIR__ . '/db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['role'] === 'client' && $user['blocked']) {
                $_SESSION['blocked'] = true;
                $_SESSION['error'] = 'Your account has been blocked. Please contact support for further assistance.';
                header('Location: login.php');
                exit;
            }
            
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            // Redirect based on role
            if ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } elseif ($user['role'] === 'staff') {
                header('Location: staff/home.php');
            } elseif ($user['role'] === 'client') {
                header('Location: client/profile.php');
            } else {
                $_SESSION['error'] = 'Invalid user role.';
                header('Location: login.php');
            }
            exit;
        } else {
            $_SESSION['error'] = 'Invalid credentials';
            header('Location: login.php');
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Login failed: ' . $e->getMessage();
        header('Location: login.php');
        exit;
    }
}
?>
