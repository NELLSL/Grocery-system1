<?php
$total=$_GET['total'];
?>

<h1>Receipt</h1>

<p>Total Payment: ₱<?php echo $total;?></p>

<button onclick="window.print()">Print Receipt</button>