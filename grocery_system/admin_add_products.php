<?php
include "../config_db.php";

if(isset($_POST['add'])){

$name=$_POST['name'];
$price=$_POST['price'];
$stock=$_POST['stock'];

$image=$_FILES['image']['name'];
$tmp=$_FILES['image']['tmp_name'];

move_uploaded_file($tmp,"../uploads/".$image);

mysqli_query($conn,"INSERT INTO products(name,price,stock,image)
VALUES('$name','$price','$stock','$image')");

header("Location: dashboard.php");

}
?>

<form method="POST" enctype="multipart/form-data">

<h2>Add Product</h2>

<input type="text" name="name" placeholder="Product Name" required>

<input type="number" name="price" placeholder="Price" required>

<input type="number" name="stock" placeholder="Stock" required>

<input type="file" name="image" required>

<button name="add">Add Product</button>

</form>