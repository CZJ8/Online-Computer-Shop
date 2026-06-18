<?php
session_start();
include "database.php";

require '../PHPMailer/Exception.php';
require '../PHPMailer/PHPMailer.php';
require '../PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message_alert = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string(trim($_POST['email']));

    $check_user = "SELECT * FROM user WHERE Email = '$email'";
    $result = $conn->query($check_user);

    if ($result->num_rows > 0) {
        $otp = rand(100000, 999999);
        $expiry = date("Y-m-d H:i:s", strtotime("+15 minutes"));

        $update_otp = "UPDATE user SET otp_code = '$otp', otp_expiry = '$expiry' WHERE Email = '$email'";
        
        if ($conn->query($update_otp)) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'minsoftsolution@gmail.com'; 
                $mail->Password   = 'rzqnptvrqhcvmnvd';    
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('minsoftsolution@gmail.com', 'Minsoft Support');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = "Your Password Reset OTP Code";
                $mail->Body    = "
                    <div style='font-family: Arial; padding: 20px; border: 1px solid #eee;'>
                        <h2 style='color: #000;'>Password Reset Request</h2>
                        <p>You requested to reset your password. Please use the following OTP code to proceed:</p>
                        <div style='background: #f4f4f4; padding: 15px; font-size: 24px; font-weight: bold; text-align: center; letter-spacing: 5px; color: #333;'>
                            {$otp}
                        </div>
                        <p style='color: #777; font-size: 0.9rem;'>This code will expire in 15 minutes.</p>
                        <hr>
                        <p style='font-size: 0.8rem;'>If you did not request this, please ignore this email.</p>
                    </div>";

                $mail->send();
                $_SESSION['reset_email'] = $email;
                header("Location: verify_otp.php"); 
                exit();
            } catch (Exception $e) {
                $message_alert = "<div class='alert alert-danger'>Email failed to send. Error: {$mail->ErrorInfo}</div>";
            }
        }
    } else {
        $message_alert = "<div class='alert alert-danger'>Email address not found in our system.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/forgot_password.css">
</head>
<body>

    <?php include "header.php"; ?>

    <main class="main-content">
        <div class="forgot-box">
            <h2><i class="bi bi-shield-lock"></i> Forgot Password?</h2>
            <p>Enter your registered email address and we'll send you a 6-digit OTP to reset your password.</p>
            
            <?php if(!empty($message_alert)) echo $message_alert; ?>

            <form action="" method="POST" class="forgot-form">
                <input type="email" name="email" class="input-field" placeholder="Email Address" required>
                <button type="submit" class="btn-send">Send OTP Code</button>
            </form>

            <a href="login.php" class="back-link">
                <i class="bi bi-arrow-left"></i> Back to Login
            </a>
        </div>
    </main>

    <?php include "footer.php"; ?>
    
</body>
</html>