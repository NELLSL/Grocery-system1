<?php
session_start();
include "db.php";

// Initialize cart
if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = array();
}

// Handle Add to Cart
if(isset($_POST['add_to_cart'])){
    $id = $_POST['product_id'];
    $quantity = max(1, intval($_POST['quantity']));

    $product = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM products WHERE id='$id'"));
    if($product){
        if(isset($_SESSION['cart'][$id])){
            $_SESSION['cart'][$id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$id] = array(
                'name'=>$product['name'],
                'price'=>$product['price'],
                'image'=>$product['image'],
                'quantity'=>$quantity
            );
        }
    }
    $added = $product['name'];
}

// Handle Buy Now
if(isset($_POST['buy_now'])){
    $id = $_POST['product_id'];

    $product = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM products WHERE id='$id'"));
    if($product){
        if(isset($_SESSION['cart'][$id])){
            $_SESSION['cart'][$id]['quantity'] += 1;
        } else {
            $_SESSION['cart'][$id] = array(
                'name'=>$product['name'],
                'price'=>$product['price'],
                'image'=>$product['image'],
                'quantity'=>1
            );
        }
    }
    header("Location: cart.php");
    exit;
}

$products=mysqli_query($conn,"SELECT * FROM products");
?>

<!DOCTYPE html>
<html>
<head>
<title>Products</title>
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">

<style>
body{
font-family:Arial;
background:#f4f4f4;
margin:0;
}

header{
background:#ff6a00;
color:white;
padding:15px;
display:flex;
justify-content:space-between;
align-items:center;
}

header a{
color:white;
text-decoration:none;
font-size:16px;
}

.container{
display:grid;
grid-template-columns:repeat(auto-fill,minmax(220px,1fr));
gap:20px;
padding:20px;
}

.card{
background:white;
padding:15px;
border-radius:10px;
box-shadow:0 4px 10px rgba(0,0,0,0.1);
text-align:center;
}

.card img{
width:100%;
height:150px;
object-fit:cover;
border-radius:8px;
}

button{
background:#ff6a00;
color:white;
border:none;
padding:10px;
width:100%;
border-radius:5px;
cursor:pointer;
margin-top:5px;
font-size:14px;
}

button:hover{
background:#e65c00;
}

form{margin:0;}
input.quantity{
width:50px;
padding:5px;
margin:5px 0;
border-radius:5px;
border:1px solid #ccc;
text-align:center;
}

.alert{
background:#28a745;
color:white;
padding:10px;
border-radius:5px;
text-align:center;
margin-bottom:10px;
font-size:14px;
}
</style>

</head>
<body>

<header>
<h2><span class="glyphicon glyphicon-shopping-cart"></span> JOLY Grocery</h2>
<a href="cart.php"><span class="glyphicon glyphicon-shopping-cart"></span> Cart (<?php echo count($_SESSION['cart']); ?>)</a>
</header>

<div class="container">

<?php if(isset($added)){ ?>
<div class="alert"><span class="glyphicon glyphicon-ok"></span> "<?php echo $added; ?>" added to cart!</div>
<?php } ?>

<?php while($row=mysqli_fetch_array($products)){ ?>
<div class="card">
<img src="uploads/<?php echo $row['image']; ?>">

<h3><?php echo $row['name']; ?></h3>
<p>₱<?php echo $row['price']; ?></p>

<!-- Add to Cart Form with Quantity -->
<form method="POST">
<input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
<input type="number" name="quantity" value="1" min="1" class="quantity">
<button type="submit" name="add_to_cart"><span class="glyphicon glyphicon-plus"></span> Add to Cart</button>
</form>

<!-- Buy Now -->
<form method="POST">
<input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
<button type="submit" name="buy_now"><span class="glyphicon glyphicon-shopping-cart"></span> Buy Now</button>
</form>

</div>
<?php } ?>

</div>
</body>
</html>