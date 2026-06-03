<?php
session_start();
include "db.php";

// Check admin login (replace with your session/admin check)
if(!isset($_SESSION['is_admin'])){
    header("Location: login.php");
    exit;
}

// Fetch all tickets
$tickets = mysqli_query($conn, "SELECT t.*, u.username, o.id as order_id 
                                FROM tickets t
                                JOIN users u ON t.user_id=u.id
                                JOIN orders o ON t.order_id=o.id
                                ORDER BY t.created_at DESC");
?>
<!DOCTYPE html>
<html>
<head>
<title>Admin Tickets</title>
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
<style>
body{font-family:Arial;background:#f4f4f4;margin:0;}
.container{padding:20px;}
table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 10px rgba(0,0,0,0.1);}
th,td{padding:10px;text-align:center;border-bottom:1px solid #ddd;}
th{background:#ff6a00;color:white;}
.status-pending{color:orange;font-weight:bold;}
.status-resolved{color:green;font-weight:bold;}
button{background:#ff6a00;color:white;border:none;padding:5px 10px;border-radius:5px;cursor:pointer;}
button:hover{background:#e65c00;}
</style>
</head>
<body>
<div class="container">
<h2>Admin Tickets / Messages</h2>
<table>
<tr>
<th>ID</th>
<th>User</th>
<th>Order ID</th>
<th>Subject</th>
<th>Message</th>
<th>Status</th>
<th>Action</th>
</tr>
<?php while($row = mysqli_fetch_assoc($tickets)) { ?>
<tr>
<td><?php echo $row['id']; ?></td>
<td><?php echo $row['username']; ?></td>
<td><?php echo $row['order_id']; ?></td>
<td><?php echo $row['subject']; ?></td>
<td><?php echo $row['message']; ?></td>
<td class="status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></td>
<td>
<form method="POST" action="admin_ticket_update.php">
<input type="hidden" name="ticket_id" value="<?php echo $row['id']; ?>">
<select name="status">
<option value="Pending" <?php if($row['status']=='Pending') echo "selected";?>>Pending</option>
<option value="Resolved" <?php if($row['status']=='Resolved') echo "selected";?>>Resolved</option>
</select>
<button type="submit">Update</button>
</form>
</td>
</tr>
<?php } ?>
</table>
</div>
</body>
</html>