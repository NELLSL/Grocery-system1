<?php
session_start();
include "db.php";

if(!isset($_SESSION['is_admin'])){
    header("Location: login.php");
    exit;
}

if(isset($_POST['ticket_id']) && isset($_POST['status'])){
    $id = intval($_POST['ticket_id']);
    $status = mysqli_real_escape_string($conn,$_POST['status']);
    mysqli_query($conn,"UPDATE tickets SET status='$status' WHERE id='$id'");
}

header("Location: admin_tickets.php");
exit;
?>