<?php
session_start();
include "database.php";

$success_msg = "";
$error_msg = "";

if (isset($_POST['submit'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    
    $letter_count = preg_match_all('/[a-zA-Z]/', $password);
    $digit_count = preg_match_all('/[0-9]/', $password);
    $symbol_count = preg_match_all('/[^a-zA-Z0-9]/', $password);

    if ($password !== $confirm_password) {
        $error_msg = "Passwords do not match!";
    } elseif (strlen($password) !== 10 || $letter_count !== 4 || $digit_count !== 4 || $symbol_count !== 2) {
        $error_msg = "Password must be 10 characters: 4 letters, 4 numbers, and 2 symbols.";
    } else {
        
        $stmt = $conn->prepare("SELECT * FROM user WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error_msg = "This email is already registered!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt_insert = $conn->prepare("INSERT INTO user (User_Name, Email, Password, Phone, Role, Address, User_Status) VALUES (?, ?, ?, ?, 'client', ?, 'Active')");
            $stmt_insert->bind_param("sssss", $name, $email, $hashed_password, $phone, $address);

            if ($stmt_insert->execute()) {
                $success_msg = "Registration successful! Welcome to Minsoft Solution.";
            } else {
                $error_msg = "System Error: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Minsoft Solution</title>
    <link rel="stylesheet" href="../css/signup.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
</head>
<body>

    <?php include "header.php"; ?>

    <div class="container">
        <h2>Welcome To Minsoft Solution</h2>
        <p class="subtitle">Minsoft is responsible to protect your privacy and safety.</p>
        <p class="required-notice" style="color:red;">You should sign up to create your account before login your account</p>
    </div>

    <?php if ($success_msg): ?>
        <div style="background: #d4edda; color: #155724; padding: 10px; width: 50%; margin: 10px auto; text-align: center; border-radius: 5px; border: 1px solid #c3e6cb;">
            <?php echo $success_msg; ?>
        </div>
    <?php endif; ?>

    <?php if ($error_msg): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 10px; width: 50%; margin: 10px auto; text-align: center; border-radius: 5px; border: 1px solid #f5c6cb;">
            <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>

    <div>
        <form class="register_form" action="register.php" method="post">
            <div>
                <input type="text" class="username" id="name" name="name" placeholder="Low Jin Hong" required>
                <label for="name" class="form_username">Username</label>
            </div>
            <br>

            <div>
                <input type="email" class="email" id="email" name="email" placeholder="lowjinhong99@gmail.com" required>
                <label for="email" class="form_email">Email</label>
            </div>
            <br>

            <div>
                <div class="password-wrapper">
                    <input type="password" class="password" name="password" id="password" placeholder="Must be 4 letters, 4 numbers, 2 symbols" required>
                    <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('password', this)"></i>
                </div>
                <label for="password" class="form_password">Password</label>
            </div>
            <br>

            <div>
                <div class="password-wrapper">
                    <input type="password" class="confirm_password" name="confirm_password" id="confirm_password" required>
                    <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('confirm_password', this)"></i>
                </div>
                <label for="confirm_password" class="form_confirm_password">Confirm Password</label>
            </div>
            <br>

            <div>
                <input type="text" class="phone" id="phone" name="phone" placeholder="0187661990" required
                       oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="11">
                <label for="phone" class="form_phone">Phone</label>
            </div>

            <div>
                <input type="text" class="address" id="address" name="address" required>
                <label for="address" class="form_address">Address</label>
            </div>
            <br>

            <div>
                <input type="submit" name="submit" id="submit" value="Sign Up" 
                       style="background-color: black; color: white; cursor: pointer; padding: 10px 20px; border: none; border-radius: 5px;">
            </div>

            <div class="login-redirect-wrapper">
                <a href="login.php">Already have an account? Sign In</a>
            </div>
        </form>
    </div>

    <?php include "footer.php"; ?>
    <script src="../js/register.js"></script>
    
</body>
</html>