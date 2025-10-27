<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
require '/vendor/autoload.php'; 
require_once __DIR__ . '/db_config.php';

if (isset($_POST['email'])) {
    // --- Sending OTP ---
    $email = trim($_POST['email']);
    
    try {
        // Check if email exists in the database (adjust the query/table as needed)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
        if ($user) {
            $otp = rand(100000, 999999);
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_otp'] = $otp;
        
            // Prepare PHPMailer
            $mail = new PHPMailer(true);
            try {
                 $mail->SMTPDebug = 2;
                
                // SMTP configuration for Gmail using SSL
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'hisandhersalons@gmail.com';      
                $mail->Password   = 'rdev mfph dslx sf';                
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;                             
                $mail->Port       = 587;                              

                $mail->setFrom('hisandhersalons@gmail.com', 'His&Her Salon');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset OTP';
                $mail->Body    = "Your OTP for password reset is: <b>$otp</b>";
            
                $mail->send();
                $_SESSION['success'] = "OTP has been sent to your email.";
                header("Location: reset_password.php");
                exit();
            } catch (Exception $e) {
                $_SESSION['error'] = "Mailer Error: " . $mail->ErrorInfo;
                header("Location: forgot_password.php");
                exit();
            }
        } else {
            $_SESSION['error'] = "Email not found.";
            header("Location: forgot_password.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: forgot_password.php");
        exit();
    }
    
} elseif (isset($_POST['otp'], $_POST['password'], $_POST['confirm_password'])) {
    // --- Processing Password Reset (OTP verification and password update) ---
    $enteredOtp      = trim($_POST['otp']);
    $password        = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirm_password']);

    if ($password !== $confirmPassword) {
        $_SESSION['error'] = "Passwords do not match.";
        header("Location: reset_password.php");
        exit();
    }
    
    if (!isset($_SESSION['reset_otp'], $_SESSION['reset_email'])) {
        $_SESSION['error'] = "OTP session expired. Please request a new OTP.";
        header("Location: forgot_password.php");
        exit();
    }
    
    if ($enteredOtp != $_SESSION['reset_otp']) {
        $_SESSION['error'] = "Invalid OTP.";
        header("Location: reset_password.php");
        exit();
    }
    
    // Update the password in the database – make sure to hash the password
    $email           = $_SESSION['reset_email'];
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        if ($stmt->execute([$hashed_password, $email])) {
            // Clear the OTP session variables
            unset($_SESSION['reset_otp'], $_SESSION['reset_email']);
            $_SESSION['success'] = "Password updated successfully. Please log in.";
            header("Location: login.php");
            exit();
        } else {
            $_SESSION['error'] = "Failed to update password. Please try again later.";
            header("Location: reset_password.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: reset_password.php");
        exit();
    }
    
} else {
    header("Location: forgot_password.php");
    exit();
}
?>
