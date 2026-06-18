<?php
session_start();
include "database.php"; 

$message = "";
$message_type = ""; 
$redirect_js = "";

if (isset($_POST['submit'])) {

    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password']; 
    
    
    $stmt = $conn->prepare("SELECT * FROM user WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        
        if (password_verify($password, $row['Password']) || $password === $row['Password']) {

           
            $status = isset($row['User_Status']) ? strtolower($row['User_Status']) : 'active';
            
            if ($status === 'inactive') {
                $message = "Login Failed: Your account has been suspended.";
                $message_type = "error";
            } else {
              
                $_SESSION['User_ID'] = $row['User_ID'];
                $_SESSION['User_Name'] = $row['User_Name'];
                $_SESSION['Role'] = $row['Role']; 

                $role = strtolower($row['Role']);
              
                $redirect_target = ($role == 'admin' || $role == 'super admin') ? 'admin_dashboard.php' : 'index.php';
                
                $message = "Login Successfully! Redirecting...";
                $message_type = "success";
                
                $redirect_js = "setTimeout(function(){ window.location.href = '$redirect_target'; }, 1500);";
            }
        } else {
           
            $message = "Wrong password! Please try again.";
            $message_type = "error";
        }
    } else {
        
        $message = "Account not found! Redirecting to sign up...";
        $message_type = "error";
        $redirect_js = "setTimeout(function(){ window.location.href = 'register.php'; }, 2000);";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minsoft Solution | User Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/login.css">
    
</head>
<body>
    <?php include "header.php"; ?>

   
    <div class="toast-container">
        <?php if ($message != ""): ?>
            <div id="toast" class="toast <?php echo $message_type; ?>">
                <i class="fas <?php echo ($message_type == 'success') ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <span><?php echo $message; ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <p>User Login</p>
    </div>

    <form class="register_form" action="login.php" method="post">
        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="" required>
        </div>
        <div>
            <label for="password">Password</label>
            <div class="password-container">
                <input type="password" id="password" name="password" placeholder="" required>
                <i class="fas fa-eye-slash toggle-password" onclick="togglePass('password', this)"></i>
            </div>
        </div>
        <div>
            <input type="submit" name="submit" id="submit" value="Login">
        </div>
        
        <div class="link-container">
            <a href="forgot_password.php">Forgot Password?</a>
            <a href="register.php">Don't have an account? Sign Up</a>
        </div>
    </form>

    <?php include "footer.php"; ?>
    <script src="../js/login.js"></script>
    <script>
        const toastEl = document.getElementById('toast');
        if (toastEl) {
            
            setTimeout(() => { toastEl.classList.add('fade-out'); }, 2500);
            
            <?php if (!empty($redirect_js)) echo $redirect_js; ?>
        }
    </script>
</body>
</html>