<?php
session_start();
include "../config_db.php";

if(isset($_POST['send'])){

$user=$_SESSION['user']['id'];
$message=$_POST['message'];

mysqli_query($conn,"INSERT INTO feedback(user_id,message)
VALUES('$user','$message')");

echo "Feedback Sent!";
}
?>

<h2>Customer Feedback</h2>

<form method="POST">

<textarea name="message" placeholder="Write feedback"></textarea>

<button name="send">Submit</button>

</form>