<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("database.php");


if (!isset($_SESSION["User_ID"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["User_ID"];


$get_user = $conn->prepare("SELECT * FROM user WHERE User_ID = ?");
$get_user->bind_param("i", $user_id);
$get_user->execute();
$user_rec = $get_user->get_result()->fetch_assoc();


if (isset($_POST["savebtn"])) {
    $uname = $_POST["name"];

    $uemail = $user_rec['Email']; 
    $uphone = $_POST["phone"];
    $uaddress = $_POST["address"];

    $check = $conn->prepare("SELECT * FROM user WHERE User_ID != ? AND Phone = ?");
    $check->bind_param("is", $user_id, $uphone);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $error_msg = "The phone number is already in use by another account.";
    } else {
        $update = $conn->prepare("
            UPDATE user SET 
            User_Name = ?, 
            Phone = ?, 
            Address = ?
            WHERE User_ID = ?
        ");
        $update->bind_param("sssi", $uname, $uphone, $uaddress, $user_id);

        if ($update->execute()) {
            $_SESSION['username'] = $uname;
            $success_msg = "Profile updated successfully!";
            
            echo "<script>
                setTimeout(function(){
                    window.location.href='user_dashboard.php';
                }, 1500);
            </script>";
        } else {
            $error_msg = "Update failed!";
        }
    }
}

include "header.php"; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile | Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
     <link rel="stylesheet" href="../css/edit_userdashboard.css">
    
</head>


<body>


<div class="edit-container">
    <h1><i class="fas fa-user-edit"></i> Edit Your Profile</h1>

    <?php if (isset($success_msg)) echo "<div class='msg success'><i class='fas fa-check-circle'></i> $success_msg</div>"; ?>
    <?php if (isset($error_msg)) echo "<div class='msg error'><i class='fas fa-exclamation-circle'></i> $error_msg</div>"; ?>

    <form method="post">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($user_rec['User_Name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Email Address (Cannot be changed)</label>
           
            <input type="email" name="email" value="<?php echo htmlspecialchars($user_rec['Email']); ?>" disabled>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($user_rec['Phone']); ?>">
        </div>

        <div class="form-group">
            <label>Home Address</label>
            <textarea name="address"><?php echo htmlspecialchars($user_rec['Address']); ?></textarea>
        </div>

        <div class="btn-group">
            <button type="submit" name="savebtn" class="btn-save">Save Changes</button>
            <a href="user_dashboard.php" class="btn-cancel">Cancel</a>
        </div>
    </form>
</div>

<?php include "footer.php"; ?>

</body>
</html>