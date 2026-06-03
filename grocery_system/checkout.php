<?php
session_start();
include "db.php";

// Redirect if cart is empty
if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])){
    header("Location: products.php");
    exit;
}

// Update quantities if changed
if(isset($_POST['update_qty'])){
    foreach($_POST['quantities'] as $id => $qty){
        $_SESSION['cart'][$id]['quantity'] = max(1,intval($qty));
    }
}

// Place order
if(isset($_POST['place_order'])){

    // Require login at this point only
    if(!isset($_SESSION['user_id'])){
        header("Location: login.php");
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $total = 0;

    foreach($_SESSION['cart'] as $id => $item){
        $total += $item['price'] * $item['quantity'];
    }

    // Insert order
    mysqli_query($conn,"INSERT INTO orders(user_id,total_price) VALUES('$user_id','$total')");
    $order_id = mysqli_insert_id($conn);

    // Insert order items
    foreach($_SESSION['cart'] as $id => $item){
        mysqli_query($conn,"INSERT INTO order_items(order_id,product_id,quantity,price)
        VALUES('$order_id','$id','".$item['quantity']."','".$item['price']."')");
    }

    $_SESSION['receipt'] = $_SESSION['cart'];
    $_SESSION['receipt_total'] = $total;

    // Clear cart
    $_SESSION['cart'] = array();

    header("Location: receipt.php?order_id=$order_id");
    exit;
}

?>
<!DOCTYPE html>
<html>
<head>
<title>Checkout</title>
<style>
body{font-family:Arial;background:#f4f4f4;margin:0;}
header{background:#ff6a00;color:white;padding:15px;display:flex;justify-content:space-between;}
.container{padding:20px;}
table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 10px rgba(0,0,0,0.1);}
th,td{padding:10px;text-align:center;border-bottom:1px solid #ddd;}
th{background:#ff6a00;color:white;}
img.product-img{width:80px;height:80px;object-fit:cover;border-radius:5px;}
button{background:#ff6a00;color:white;border:none;padding:10px;border-radius:5px;cursor:pointer;margin:5px;}
button:hover{background:#e65c00;}
input.qty{width:60px;text-align:center;}
</style>
</head>
<body>

<header>
<h2>Checkout</h2>
<a href="cart.php" style="color:white;">Back to Cart</a>
</header>

<div class="container">

<form method="POST">
<table>
<tr>
<th>Image</th>
<th>Name</th>
<th>Price</th>
<th>Quantity</th>
<th>Subtotal</th>
</tr>

<?php
$total=0;
foreach($_SESSION['cart'] as $id=>$item){
    $subtotal = $item['price']*$item['quantity'];
    $total += $subtotal;
?>
<tr>
<td><img src="uploads/<?php echo $item['image']; ?>" class="product-img"></td>
<td><?php echo $item['name']; ?></td>
<td>₱<?php echo $item['price']; ?></td>
<td>
<input type="number" name="quantities[<?php echo $id; ?>]" value="<?php echo $item['quantity']; ?>" min="1" class="qty">
</td>
<td>₱<?php echo $subtotal; ?></td>
</tr>
<?php } ?>

<tr>
<td colspan="4" style="text-align:right;"><strong>Total:</strong></td>
<td><strong>₱<?php echo $total; ?></strong></td>
</tr>
</table>

<br>
<button type="submit" name="update_qty">Update Quantities</button>
<button type="submit" name="place_order">Place Order</button>
</form>

</div>
</body>
</html>