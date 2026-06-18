<?php
session_start();
include "database.php";

if (!isset($_SESSION['otp_verified']) || $_SESSION['otp_verified'] !== true || !isset($_SESSION['reset_email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['reset_email'];
$message_alert = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    
    $letter_count = preg_match_all('/[a-zA-Z]/', $new_password);
    $digit_count = preg_match_all('/[0-9]/', $new_password);
    $symbol_count = preg_match_all('/[^a-zA-Z0-9]/', $new_password);

    if ($new_password !== $confirm_password) {
        $message_alert = "<div class='alert alert-danger'><i class='bi bi-x-circle'></i> Passwords do not match!</div>";
    } elseif (strlen($new_password) !== 10 || $letter_count !== 4 || $digit_count !== 4 || $symbol_count !== 2) {
        $message_alert = "<div class='alert alert-danger'><i class='bi bi-shield-exclamation'></i> Password must be 10 chars: 4 letters, 4 numbers & 2 symbols.</div>";
    } else {
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        
        $stmt = $conn->prepare("UPDATE user SET Password = ?, otp_code = NULL, otp_expiry = NULL WHERE Email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);

        if ($stmt->execute()) {
          
            unset($_SESSION['otp_verified']);
            unset($_SESSION['reset_email']);
            
            $success = true;
            $message_alert = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> Password reset successful!</div>";
        } else {
            $message_alert = "<div class='alert alert-danger'>Error updating password: " . $conn->error . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/reset_password.css">
    
</head>
<body>

    
    <?php include "header.php"; ?>

    
    <main class="main-content">
        <div class="reset-box">
            <h2><i class="bi bi-key-fill"></i> New Password</h2>
            <p class="user-info">Set a strong password for: <br><strong><?php echo htmlspecialchars($email); ?></strong></p>
            
            <?php echo $message_alert; ?>

            <?php if (!$success): ?>
                <form action="reset_password.php" method="POST">
                    
                    <div class="input-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" id="new_password" placeholder="4 letters,4 numbers,2 symbols" required>
                        <i class="fas fa-eye-slash toggle-password" onclick="togglePass('new_password', this)"></i>
                    </div>

                    <div class="input-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter password" required>
                        <i class="fas fa-eye-slash toggle-password" onclick="togglePass('confirm_password', this)"></i>
                    </div>

                    <button type="submit" class="btn-reset">Update Password</button>

                    <a href="login.php" class="back-to-login">
                        <i class="bi bi-arrow-left"></i> Back to Login
                    </a>
                </form>
            <?php else: ?>
                
                <a href="login.php" class="btn-login"><i class="bi bi-box-arrow-in-right"></i> Go to Login Page</a>
            <?php endif; ?>
        </div>
    </main>

   
    <?php include "footer.php"; ?>
    <script src="../js/reset_password.js"></script>
    

</body>
</html>