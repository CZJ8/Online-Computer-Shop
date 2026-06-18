<?php
include_once "database.php";

if (isset($_POST['submit_contact'])) {
    $name = $_POST['Sender_Name'];
    $email = $_POST['Send_Email'];
    $subject = $_POST['Subject'];
    $message = $_POST['Message'];
    $status = 'pending'; 
    $date = date('Y-m-d H:i:s');

    $sql = "INSERT INTO Contact (Sender_Name, Send_Email, Subject, Message, Status, submitDate) VALUES (?, ?, ?, ?, ?, ?)";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssssss", $name, $email, $subject, $message, $status, $date);
        
        if ($stmt->execute()) {
            echo "<script>alert('Message sent successfully!'); window.location.href='index.php';</script>";
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>