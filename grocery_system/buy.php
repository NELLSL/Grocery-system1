<?php
session_start();
include "db.php";

// Initialize cart if not exists
if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = array();
}

// Get product id
if(isset($_GET['id'])){
    $id = $_GET['id'];

    // Fetch product info
    $product = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM products WHERE id='$id'"));

    if($product){
        // Add product to cart (if exists, increase qty)
        if(isset($_SESSION['cart'][$id])){
            $_SESSION['cart'][$id]['quantity'] += 1;
        } else {
            $_SESSION['cart'][$id] = array(
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'quantity' => 1
            );
        }
    }
}
header("Location: cart.php");
exit;
?>