<?php
session_start();
include "../config_db.php";

$user=$_SESSION['user']['id'];
$product=$_GET['id'];

mysqli_query($conn,"INSERT INTO cart(user_id,product_id,qty)
VALUES('$user','$product',1)");

header("Location: shop.php");