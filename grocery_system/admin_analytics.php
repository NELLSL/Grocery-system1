<?php
include "../config_db.php";

$products=mysqli_num_rows(mysqli_query($conn,"SELECT * FROM products"));
$users=mysqli_num_rows(mysqli_query($conn,"SELECT * FROM users"));
$orders=mysqli_num_rows(mysqli_query($conn,"SELECT * FROM orders"));
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<h1>System Analytics</h1>

<canvas id="chart"></canvas>

<script>

const ctx=document.getElementById('chart');

new Chart(ctx,{
type:'bar',
data:{
labels:['Products','Users','Orders'],
datasets:[{
label:'System Data',
data:[<?php echo $products;?>,<?php echo $users;?>,<?php echo $orders;?>]
}]
}
});

</script>