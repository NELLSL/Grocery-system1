<?php
session_start();
include "../config_db.php";

$user=$_SESSION['user']['id'];

$q=mysqli_query($conn,"
SELECT products.name,products.price,cart.qty
FROM cart
JOIN products ON cart.product_id=products.id
WHERE cart.user_id='$user'
");

$total=0;
?>

<h1>Cart</h1>

<table border="1">

<tr>
<th>Product</th>
<th>Price</th>
<th>Qty</th>
</tr>

<?php while($row=mysqli_fetch_assoc($q)){ 

$total += $row['price'] * $row['qty'];

?>

<tr>

<td><?php echo $row['name'];?></td>
<td><?php echo $row['price'];?></td>
<td><?php echo $row['qty'];?></td>

</tr>

<?php } ?>

</table>

<h2>Total: ₱<?php echo $total;?></h2>

<a href="receipt.php?total=<?php echo $total;?>">

<button>Checkout</button>

</a>