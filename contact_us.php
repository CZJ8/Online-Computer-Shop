<?php
session_start();
include "database.php";

$alert_message = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $name = $conn->real_escape_string(trim($_POST['sender_name']));
    $email = $conn->real_escape_string(trim($_POST['send_email']));
    $subject = $conn->real_escape_string(trim($_POST['subject']));
    $message = $conn->real_escape_string(trim($_POST['message']));

    
    $insert_sql = "INSERT INTO contact (Sender_Name, Send_Email, Subject, Message, Status) 
                   VALUES ('$name', '$email', '$subject', '$message', 'pending')";

    if ($conn->query($insert_sql)) {
        $alert_message = "<div class='alert alert-success'>
                            <i class='bi bi-check-circle-fill'></i> 
                            <strong>Message Sent!</strong> We have received your inquiry and will get back to you via email shortly.
                          </div>";
       
        echo "<script>
                if ( window.history.replaceState ) {
                    window.history.replaceState( null, null, window.location.href );
                }
              </script>";
    } else {
        $alert_message = "<div class='alert alert-danger'>
                            <i class='bi bi-exclamation-triangle'></i> 
                            Oops! Something went wrong: " . $conn->error . "
                          </div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Minsoft Solution</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/contact_us.css">
    
</head>
<body>

    <div class="contact-container">
        <div class="header-text">
            <h1>Get In Touch</h1>
            <p>Need help with your PC build? Send us a message!</p>
        </div>

        <?php echo $alert_message; ?>

        <form action="contact_us.php" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label for="sender_name">Your Name</label>
                    <input type="text" id="sender_name" name="sender_name" class="form-control" placeholder="John Doe" required>
                </div>
                <div class="form-group">
                    <label for="send_email">Email Address</label>
                    <input type="email" id="send_email" name="send_email" class="form-control" placeholder="john@example.com" required>
                </div>
            </div>

            <div class="form-group">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" class="form-control" placeholder="e.g. Order Inquiry / Compatibility Check" required>
            </div>

            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" class="form-control" placeholder="How can we help you today?" required></textarea>
            </div>

            <button type="submit" class="btn-submit">
                <i class="bi bi-send-fill"></i> Send Message
            </button>
        </form>
    </div>

</body>
</html>