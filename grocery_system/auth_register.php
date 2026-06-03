<?php
include "../config_db.php";

if(isset($_POST['register'])){

$name=$_POST['name'];
$email=$_POST['email'];
$password=$_POST['password'];

mysqli_query($conn,"INSERT INTO users(name,email,password,role)
VALUES('$name','$email','$password','user')");

header("Location: login.php");

}
?>

<form method="POST">

<h2>Register</h2>

<input type="text" name="name" placeholder="Name" required>

<input type="email" name="email" placeholder="Email" required>

<input type="password" name="password" placeholder="Password" required>

<button name="register">Register</button>

</form>