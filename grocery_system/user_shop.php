<?php
session_start();
include "../config_db.php";

$search="";

if(isset($_GET['search'])){
$search=$_GET['search'];
}

$q=mysqli_query($conn,"SELECT * FROM products WHERE name LIKE '%$search%' LIMIT 8");
?>

<h1>Grocery Shop</h1>

<form>

<input type="text" name="search" placeholder="Search product">

<button>Search</button>

</form>

<div class="products">

<?php while($p=mysqli_fetch_assoc($q)){ ?>

<div class="card">

<img src="../uploads/<?php echo $p['image'];?>" width="120">

<h3><?php echo $p['name'];?></h3>

<p>₱<?php echo $p['price'];?></p>

<a href="add_to_cart.php?id=<?php echo $p['id'];?>">

<button>Add to Cart</button>

</a>

</div>

<?php } ?>

</div>