<?php
session_start();
include "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php"); exit;
}

/* ================= REMOVE ITEM ================= */
if(isset($_GET['remove'])){
    $rid = $_GET['remove'];
    unset($_SESSION['cart'][$rid]);
    header("Location: cart.php"); exit;
}

/* ================= UPDATE QUANTITIES ================= */
if(isset($_POST['update_qty'])){
    foreach($_POST['quantities'] as $id => $qty){
        $_SESSION['cart'][$id]['quantity'] = max(1, intval($qty));
    }
    header("Location: cart.php"); exit;
}

/* ================= PLACE ORDER ================= */
if(isset($_POST['place_order'])){
    if(empty($_SESSION['cart'])){
        header("Location: cart.php"); exit;
    }
    $user_id = $_SESSION['user_id'];
    $total   = 0;
    foreach($_SESSION['cart'] as $id => $item){
        $total += $item['price'] * $item['quantity'];
    }
    mysqli_query($conn,"INSERT INTO orders(user_id,total_price,created_at) VALUES('$user_id','$total',NOW())");
    $order_id = mysqli_insert_id($conn);
    foreach($_SESSION['cart'] as $id => $item){
        $q = (int)$item['quantity'];
        $p = (float)$item['price'];
        mysqli_query($conn,"INSERT INTO order_items(order_id,product_id,quantity,price) VALUES('$order_id','$id','$q','$p')");
    }
    $_SESSION['receipt']       = $_SESSION['cart'];
    $_SESSION['receipt_total'] = $total;
    $_SESSION['cart']          = [];
    header("Location: receipt.php?order_id=$order_id"); exit;
}

$cart       = $_SESSION['cart'] ?? [];
$cart_count = count($cart);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Cart — JOLY Grocery</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#F8F9FC;
  --surface:#FFFFFF;
  --surface2:#F2F4F8;
  --border:#E2E6EF;
  --accent:#2563EB;
  --accent-light:#EFF4FF;
  --accent-hover:#1D4ED8;
  --accent-ring:rgba(37,99,235,0.15);
  --success:#16A34A;
  --success-light:#F0FDF4;
  --danger:#DC2626;
  --danger-light:#FEF2F2;
  --warning:#D97706;
  --text:#111827;
  --text-secondary:#6B7280;
  --text-muted:#9CA3AF;
  --shadow-sm:0 1px 3px rgba(0,0,0,.08),0 1px 2px rgba(0,0,0,.05);
  --shadow:0 4px 16px rgba(0,0,0,.08),0 2px 6px rgba(0,0,0,.05);
  --radius:10px;
  --radius-lg:14px;
}
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;font-size:14px;}

/* ── HEADER ── */
.header{
  background:var(--surface);border-bottom:1px solid var(--border);
  padding:0 32px;height:64px;
  display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:100;
  box-shadow:var(--shadow-sm);
}
.header-logo{
  font-size:17px;font-weight:700;letter-spacing:-.3px;
  display:flex;align-items:center;gap:9px;
}
.header-logo .logo-icon{
  width:32px;height:32px;border-radius:9px;
  background:var(--accent);
  display:flex;align-items:center;justify-content:center;font-size:16px;
}
.header-logo .brand{color:var(--accent);}
.header-back{
  display:flex;align-items:center;gap:6px;
  color:var(--text-secondary);text-decoration:none;font-size:13px;font-weight:500;
  background:var(--surface2);border:1.5px solid var(--border);
  padding:7px 14px;border-radius:var(--radius);
  transition:all .2s;
}
.header-back:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-light);}

/* ── PAGE ── */
.page{max-width:960px;margin:0 auto;padding:32px 24px;}
.page-title{font-size:22px;font-weight:700;letter-spacing:-.4px;margin-bottom:4px;}
.page-sub{color:var(--text-secondary);font-size:14px;margin-bottom:28px;}

/* ── LAYOUT ── */
.cart-layout{display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;}
@media(max-width:700px){.cart-layout{grid-template-columns:1fr;}}

/* ── CART CARD ── */
.cart-card{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-lg);overflow:hidden;
  box-shadow:var(--shadow-sm);
}
.cart-card-header{
  padding:15px 20px;border-bottom:1.5px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;
}
.cart-card-header .title{font-size:14px;font-weight:700;color:var(--text);}
.cart-count{
  background:var(--accent-light);color:var(--accent);
  font-size:12px;font-weight:600;
  padding:3px 10px;border-radius:20px;
  border:1px solid #BFDBFE;
}

.cart-item{
  display:flex;align-items:center;gap:14px;
  padding:16px 20px;border-bottom:1.5px solid var(--border);
  transition:background .15s;
}
.cart-item:last-of-type{border-bottom:none;}
.cart-item:hover{background:var(--bg);}

.item-img{
  width:64px;height:64px;border-radius:10px;
  object-fit:cover;border:1.5px solid var(--border);flex-shrink:0;
  background:var(--surface2);
}
.item-info{flex:1;min-width:0;}
.item-name{font-weight:600;font-size:14px;margin-bottom:3px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.item-unit-price{color:var(--text-secondary);font-size:13px;}

.qty-control{display:flex;align-items:center;gap:6px;flex-shrink:0;}
.qty-btn{
  width:28px;height:28px;border-radius:7px;
  background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text);font-size:15px;cursor:pointer;
  display:flex;align-items:center;justify-content:center;
  transition:all .15s;line-height:1;font-family:'Inter',sans-serif;
}
.qty-btn:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-light);}
.qty-display{
  width:42px;text-align:center;
  background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text);border-radius:7px;padding:5px 4px;
  font-size:14px;font-family:'Inter',sans-serif;font-weight:500;
  outline:none;transition:border-color .2s;
}
.qty-display:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-ring);}

.item-subtotal{
  text-align:right;min-width:84px;flex-shrink:0;
  font-weight:700;font-size:15px;color:var(--text);
}

.remove-btn{
  background:none;border:none;color:var(--text-muted);
  cursor:pointer;font-size:16px;
  width:30px;height:30px;border-radius:7px;
  display:flex;align-items:center;justify-content:center;
  transition:color .15s, background .15s;flex-shrink:0;
}
.remove-btn:hover{color:var(--danger);background:var(--danger-light);}

.update-bar{
  padding:12px 20px;border-top:1.5px solid var(--border);
  display:flex;justify-content:flex-end;
}
.update-btn{
  display:flex;align-items:center;gap:6px;
  background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text-secondary);border-radius:var(--radius);
  padding:8px 16px;font-size:13px;font-weight:500;cursor:pointer;
  font-family:'Inter',sans-serif;transition:all .2s;
}
.update-btn:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-light);}

/* ── ORDER SUMMARY ── */
.summary-card{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-lg);overflow:hidden;
  position:sticky;top:84px;
  box-shadow:var(--shadow-sm);
}
.summary-header{
  padding:15px 20px;border-bottom:1.5px solid var(--border);
}
.summary-header span{font-size:14px;font-weight:700;color:var(--text);}
.summary-body{padding:20px;}

.summary-row{
  display:flex;justify-content:space-between;align-items:baseline;
  font-size:13px;margin-bottom:11px;gap:8px;
}
.summary-row .label{color:var(--text-secondary);min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.summary-row .value{font-weight:500;flex-shrink:0;color:var(--text);}
.summary-row.free .value{color:var(--success);font-weight:600;}

.summary-divider{height:1.5px;background:var(--border);margin:14px 0;}

.summary-total{
  display:flex;justify-content:space-between;align-items:center;
}
.summary-total .label{font-size:15px;font-weight:700;color:var(--text);}
.summary-total .value{font-size:20px;font-weight:700;color:var(--accent);letter-spacing:-.5px;}

.btn-checkout{
  width:100%;background:var(--accent);color:white;
  border:none;border-radius:var(--radius);padding:13px;
  font-size:14px;font-weight:700;font-family:'Inter',sans-serif;
  cursor:pointer;margin-top:18px;
  transition:background .2s, transform .15s;
  letter-spacing:.1px;
}
.btn-checkout:hover{background:var(--accent-hover);transform:translateY(-1px);}
.btn-checkout:active{transform:translateY(0);}

.secure-note{
  display:flex;align-items:center;justify-content:center;gap:5px;
  font-size:12px;color:var(--text-muted);margin-top:11px;
}

/* ── EMPTY CART ── */
.empty-cart{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-lg);padding:72px 20px;text-align:center;
  box-shadow:var(--shadow-sm);
}
.empty-cart .big{font-size:56px;margin-bottom:16px;}
.empty-cart h3{font-size:18px;font-weight:700;margin-bottom:8px;color:var(--text);}
.empty-cart p{color:var(--text-secondary);font-size:14px;margin-bottom:24px;}
.btn-shop{
  background:var(--accent);color:white;text-decoration:none;
  padding:11px 28px;border-radius:var(--radius);font-size:14px;font-weight:600;
  transition:background .2s;display:inline-block;
}
.btn-shop:hover{background:var(--accent-hover);}
</style>
</head>
<body>

<header class="header">
  <div class="header-logo">
    <div class="logo-icon">🛒</div>
    <span><span class="brand">JOLY</span> Grocery</span>
  </div>
  <a href="products.php" class="header-back">← Continue Shopping</a>
</header>

<div class="page">
  <div class="page-title">My Cart</div>
  <div class="page-sub">
    <?= $cart_count > 0
      ? $cart_count.' item'.($cart_count>1?'s':'').' ready to checkout'
      : 'Your cart is empty' ?>
  </div>

  <?php if(!empty($cart)): ?>
  <form method="POST" id="cartForm">
  <div class="cart-layout">

    <!-- ITEMS -->
    <div>
      <div class="cart-card">
        <div class="cart-card-header">
          <span class="title">Cart Items</span>
          <span class="cart-count"><?= $cart_count ?> item<?= $cart_count>1?'s':'' ?></span>
        </div>

        <?php $total=0; foreach($cart as $id => $item):
          $subtotal = $item['price'] * $item['quantity'];
          $total   += $subtotal;
        ?>
        <div class="cart-item">
          <img src="uploads/<?= htmlspecialchars($item['image']) ?>"
            class="item-img"
            onerror="this.src='https://via.placeholder.com/64x64/F2F4F8/9CA3AF?text=?'">

          <div class="item-info">
            <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
            <div class="item-unit-price">₱<?= number_format($item['price'],2) ?> each</div>
          </div>

          <div class="qty-control">
            <button type="button" class="qty-btn" onclick="changeQty(<?= $id ?>,-1)">−</button>
            <input type="number" name="quantities[<?= $id ?>]"
              value="<?= $item['quantity'] ?>" min="1"
              class="qty-display" id="qty-<?= $id ?>">
            <button type="button" class="qty-btn" onclick="changeQty(<?= $id ?>,1)">+</button>
          </div>

          <div class="item-subtotal">₱<?= number_format($subtotal,2) ?></div>

          <a href="?remove=<?= $id ?>">
            <button type="button" class="remove-btn" title="Remove item">✕</button>
          </a>
        </div>
        <?php endforeach; ?>

        <div class="update-bar">
          <button type="submit" name="update_qty" class="update-btn">↺ Update Cart</button>
        </div>
      </div>
    </div>

    <!-- SUMMARY -->
    <div>
      <div class="summary-card">
        <div class="summary-header"><span>Order Summary</span></div>
        <div class="summary-body">
          <?php foreach($cart as $id => $item): ?>
          <div class="summary-row">
            <span class="label"><?= htmlspecialchars($item['name']) ?> ×<?= $item['quantity'] ?></span>
            <span class="value">₱<?= number_format($item['price']*$item['quantity'],2) ?></span>
          </div>
          <?php endforeach; ?>

          <div class="summary-divider"></div>

          <div class="summary-row free">
            <span class="label">Shipping</span>
            <span class="value">FREE</span>
          </div>

          <div class="summary-divider"></div>

          <div class="summary-total">
            <span class="label">Total</span>
            <span class="value">₱<?= number_format($total,2) ?></span>
          </div>

          <button type="submit" name="place_order" class="btn-checkout">
            Checkout →
          </button>
          <div class="secure-note">🔒 Secure checkout</div>
        </div>
      </div>
    </div>

  </div>
  </form>

  <?php else: ?>
  <div class="empty-cart">
    <div class="big">🛒</div>
    <h3>Your cart is empty</h3>
    <p>Looks like you haven't added anything yet.</p>
    <a href="products.php" class="btn-shop">Browse Products</a>
  </div>
  <?php endif; ?>
</div>

<script>
function changeQty(id, delta){
  const input = document.getElementById('qty-'+id);
  input.value = Math.max(1, parseInt(input.value) + delta);
}
</script>
</body>
</html>