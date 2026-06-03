<?php
session_start();
include "../config_db.php";

if(isset($_POST['login'])){

$email=$_POST['email'];
$password=$_POST['password'];

$query=mysqli_query($conn,"SELECT * FROM users WHERE email='$email' AND password='$password'");

$user=mysqli_fetch_assoc($query);

if($user){

$_SESSION['user']=$user;

if($user['role']=="admin"){
header("Location: ../admin/dashboard.php");
}else{
header("Location: ../user/shop.php");
}

}else{
echo "Invalid login";
}

}
?>

<form method="POST">

<h2>Login</h2>

<input type="email" name="email" placeholder="Email" required>

<input type="password" name="password" placeholder="Password" required>

<button name="login">Login</button>

<a href="register.php">Register</a>

</form>