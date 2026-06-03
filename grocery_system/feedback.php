<?php
session_start();
include "db.php";

$success = "";

if(isset($_POST['send_message'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;

    mysqli_query($conn,"INSERT INTO messages(user_id,name,email,message) VALUES('$user_id','$name','$email','$message')");
    $success = "Your message has been sent! Our admin will reply soon.";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Send Feedback</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        body{font-family:Arial; background:#f4f4f4; padding:20px;}
        .container{max-width:600px; margin:auto; background:white; padding:20px; border-radius:10px; box-shadow:0 5px 10px rgba(0,0,0,0.1);}
        input, textarea{width:100%; padding:10px; margin:5px 0 15px 0; border-radius:5px; border:1px solid #ccc;}
        button{background:#ff6a00; color:white; border:none; padding:10px 20px; border-radius:5px; cursor:pointer;}
        button:hover{background:#e65c00;}
        .success{background:#28a745; color:white; padding:10px; border-radius:5px; margin-bottom:10px;}
    </style>
</head>
<body>

<div class="container">
    <h2>Send Feedback / Message to Admin</h2>
    <?php if($success) echo "<div class='success'>$success</div>"; ?>
    <form method="POST">
        <input type="text" name="name" placeholder="Your Name" required value="<?php echo isset($_SESSION['name']) ? $_SESSION['name'] : ''; ?>">
        <input type="email" name="email" placeholder="Your Email" required value="<?php echo isset($_SESSION['email']) ? $_SESSION['email'] : ''; ?>">
        <textarea name="message" placeholder="Your Message" rows="5" required></textarea>
        <button type="submit" name="send_message">Send Message</button>
    </form>
</div>

</body>
</html>