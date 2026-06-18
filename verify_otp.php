<?php
session_start();
include "database.php";

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];
$message_alert = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_otp = $conn->real_escape_string(trim($_POST['otp']));
    
    $sql = "SELECT otp_code, otp_expiry FROM user WHERE Email = '$email'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $db_otp = $row['otp_code'];
        $expiry = $row['otp_expiry'];
        $current_time = date("Y-m-d H:i:s");
        
        if ($entered_otp === $db_otp && $current_time <= $expiry) {
            $_SESSION['otp_verified'] = true;
            header("Location: reset_password.php");
            exit();
        } elseif ($current_time > $expiry) {
            $message_alert = "<div class='alert alert-danger'><i class='bi bi-clock-history'></i> This OTP has expired. Please request a new one.</div>";
        } else {
            $message_alert = "<div class='alert alert-danger'><i class='bi bi-x-circle'></i> Incorrect OTP. Please try again.</div>";
        }
    } else {
        $message_alert = "<div class='alert alert-danger'>Error: User not found.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/verify_otp.css">
</head>
<body>
    
   
    <?php include "header.php"; ?>

   
    <main class="main-container">
        <div class="verify-box">
            <h2><i class="bi bi-shield-check"></i> Enter OTP</h2>
            <p class="info-text">We've sent a 6-digit code to:</p>
            <div class="email-display"><?php echo htmlspecialchars($email); ?></div>
            
            <?php if(!empty($message_alert)) echo $message_alert; ?>

            <form action="verify_otp.php" method="POST">
                <input type="text" name="otp" class="otp-input" maxlength="6" pattern="\d{6}" placeholder="000000" required autocomplete="off">
                <button type="submit" class="btn-verify">Verify Code</button>
            </form>

            <div class="resend-container">
                <span id="countdownText">You can resend code in <span id="timer" class="timer-text">60</span>s</span>
                <a href="forgot_password.php" id="resendLink" class="resend-link">Didn't receive it? Resend OTP</a>
            </div>
        </div>
    </main>

    <?php include "footer.php"; ?>
    <script src="../js/verify_otp.js"></script>
    
</body>
</html>