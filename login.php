<?php
session_start();
require_once __DIR__ . '/db_config.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

$max_attempts = 5;
$lockout_duration = 900;

function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

$client_ip = get_client_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email']) && isset($_POST['password'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Invalid email format.';
    } elseif (empty($password)) {
        $_SESSION['error'] = 'Password cannot be empty.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id, fullname, email, password, role, blocked, status
                FROM users
                WHERE email = ? AND role IN ('admin', 'staff', 'client')
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                if ($user['blocked']) {
                    $_SESSION['error'] = 'Your account has been blocked. Please contact support.';
                    $_SESSION['blocked'] = true;
                } elseif ($user['status'] !== 'active') {
                    $_SESSION['error'] = 'Your account is inactive. Please contact support.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['fullname'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_email'] = $user['email'];

                    $stmt = $pdo->prepare("
                        UPDATE users SET last_login = NOW() WHERE id = ?
                    ");
                    $stmt->execute([$user['id']]);

                    $redirect_url = match($user['role']) {
                        'admin' => 'admin/dashboard.php',
                        'staff' => 'staff/home.php',
                        'client' => 'client/services.php',
                        default => 'index.php'
                    };

                    header("Location: $redirect_url");
                    exit;
                }
            } else {
                $_SESSION['error'] = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $_SESSION['error'] = 'An error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>His & Her Salon - Login</title>
  <link rel="stylesheet" href="design-system.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    body {
      background: linear-gradient(135deg, #FFC5D3 0%, #C061FF 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .login-container {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0;
      background: white;
      border-radius: var(--radius-xl);
      overflow: hidden;
      box-shadow: var(--shadow-xl);
      max-width: 900px;
      width: 90%;
    }

    .login-hero {
      background: linear-gradient(135deg, #C061FF 0%, #FFC5D3 100%);
      padding: var(--spacing-3xl);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: white;
    }

    .logo-circle {
      width: 120px;
      height: 120px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: var(--spacing-xl);
      font-size: 3rem;
      backdrop-filter: blur(10px);
    }

    .hero-text h2 {
      font-size: var(--font-size-3xl);
      margin-bottom: var(--spacing-md);
      text-align: center;
    }

    .hero-text p {
      font-size: var(--font-size-lg);
      text-align: center;
      opacity: 0.9;
      line-height: var(--line-height-relaxed);
    }

    .login-form {
      padding: var(--spacing-3xl);
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .form-title {
      font-size: var(--font-size-2xl);
      margin-bottom: var(--spacing-md);
      color: var(--color-text-primary);
    }

    .form-subtitle {
      font-size: var(--font-size-sm);
      color: var(--color-text-secondary);
      margin-bottom: var(--spacing-xl);
    }

    .alert {
      margin-bottom: var(--spacing-lg);
    }

    .password-toggle {
      position: absolute;
      right: var(--spacing-md);
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: var(--color-text-tertiary);
      background: none;
      border: none;
      font-size: var(--font-size-lg);
      padding: var(--spacing-sm);
    }

    .form-group-password {
      position: relative;
    }

    .form-links {
      display: flex;
      justify-content: space-between;
      margin-top: var(--spacing-md);
      font-size: var(--font-size-sm);
    }

    .form-links a {
      color: var(--color-primary);
      text-decoration: none;
    }

    .form-links a:hover {
      text-decoration: underline;
    }

    .signup-link {
      text-align: center;
      margin-top: var(--spacing-xl);
      border-top: 1px solid var(--color-border);
      padding-top: var(--spacing-lg);
      font-size: var(--font-size-sm);
      color: var(--color-text-secondary);
    }

    .signup-link a {
      color: var(--color-primary);
      font-weight: var(--font-weight-semibold);
      text-decoration: none;
    }

    .signup-link a:hover {
      text-decoration: underline;
    }

    .btn-login {
      width: 100%;
      margin-top: var(--spacing-lg);
    }

    @media (max-width: 768px) {
      .login-container {
        grid-template-columns: 1fr;
      }

      .login-hero {
        padding: var(--spacing-2xl);
        border-radius: var(--radius-xl) var(--radius-xl) 0 0;
      }

      .login-form {
        padding: var(--spacing-2xl);
      }

      .hero-text h2 {
        font-size: var(--font-size-2xl);
      }

      .form-title {
        font-size: var(--font-size-xl);
      }
    }
  </style>
</head>
<body>
  <div class="login-container">
    <div class="login-hero">
      <div class="logo-circle">
        <i class="fas fa-spa"></i>
      </div>
      <div class="hero-text">
        <h2>His & Her Salon</h2>
        <p>Book your perfect appointment with ease</p>
      </div>
    </div>

    <div class="login-form">
      <h1 class="form-title">Welcome Back</h1>
      <p class="form-subtitle">Sign in to your account</p>

      <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
          <i class="fas fa-exclamation-circle"></i>
          <?= htmlspecialchars($_SESSION['error']) ?>
        </div>
        <?php unset($_SESSION['error']); ?>
      <?php endif; ?>

      <form method="POST" action="login.php" novalidate>
        <div class="form-group">
          <label for="email" class="form-label">Email Address</label>
          <input
            type="email"
            id="email"
            name="email"
            class="form-input"
            placeholder="you@example.com"
            required
            autocomplete="email"
          >
        </div>

        <div class="form-group form-group-password">
          <label for="password" class="form-label">Password</label>
          <div style="position: relative;">
            <input
              type="password"
              id="password"
              name="password"
              class="form-input"
              placeholder="••••••••"
              required
              autocomplete="current-password"
            >
            <button
              type="button"
              class="password-toggle"
              id="togglePassword"
              aria-label="Toggle password visibility"
            >
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-login">
          <i class="fas fa-sign-in-alt"></i>
          Sign In
        </button>

        <div class="form-links">
          <a href="forgot_password.php">Forgot Password?</a>
          <a href="register.php">Create Account</a>
        </div>
      </form>

      <div class="signup-link">
        Don't have an account? <a href="register.php">Sign up now</a>
      </div>
    </div>
  </div>

  <script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    togglePassword.addEventListener('click', () => {
      const type = passwordInput.type === 'password' ? 'text' : 'password';
      passwordInput.type = type;
      togglePassword.innerHTML = type === 'password'
        ? '<i class="fas fa-eye"></i>'
        : '<i class="fas fa-eye-slash"></i>';
    });

    document.querySelector('form').addEventListener('submit', (e) => {
      const email = document.getElementById('email').value.trim();
      const password = document.getElementById('password').value;

      if (!email) {
        e.preventDefault();
        alert('Email is required');
        return;
      }

      if (!password) {
        e.preventDefault();
        alert('Password is required');
        return;
      }

      if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters');
        return;
      }
    });
  </script>
</body>
</html>
