<?php
session_start();
include "db.php";

if(!isset($_SESSION['receipt']) || empty($_SESSION['receipt'])){
    header("Location: products.php");
    exit;
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$items    = $_SESSION['receipt'];
$total    = $_SESSION['receipt_total'];
$user_id  = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

$message_sent = false;
$review_sent  = false;

/* ── SEND MESSAGE ── */
if(isset($_POST['send_message'])){
    $msg = mysqli_real_escape_string($conn, trim($_POST['message']));
    if(!empty($msg)){
        mysqli_query($conn,"INSERT INTO user_messages(user_id,order_id,message,created_at)
            VALUES('$user_id','$order_id','$msg',NOW())");
        $message_sent = true;
    }
}

/* ── SUBMIT REVIEW ── */
if(isset($_POST['submit_review'])){
    $pid     = (int)$_POST['product_id'];
    $rating  = max(1, min(5, (int)$_POST['rating']));
    $comment = mysqli_real_escape_string($conn, trim($_POST['comment']));
    mysqli_query($conn,"INSERT INTO product_reviews(product_id,user_id,rating,comment,created_at)
        VALUES('$pid','$user_id','$rating','$comment',NOW())");
    $review_sent = true;
}

$order_date = date('F j, Y \a\t g:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Order Receipt — JOLY Grocery</title>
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
  --success-border:#BBF7D0;
  --danger:#DC2626;
  --danger-light:#FEF2F2;
  --warning:#D97706;
  --purple:#7C3AED;
  --purple-light:#F5F3FF;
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
.page{max-width:860px;margin:0 auto;padding:32px 24px;}

/* ── SUCCESS BANNER ── */
.success-banner{
  background:var(--success-light);
  border:1.5px solid var(--success-border);
  border-radius:var(--radius-lg);padding:30px 24px;
  text-align:center;margin-bottom:24px;
  animation:fadeUp .45s ease both;
}
.success-icon{
  width:58px;height:58px;border-radius:50%;
  background:var(--success);
  display:flex;align-items:center;justify-content:center;
  font-size:24px;margin:0 auto 16px;color:white;font-weight:700;
}
.success-banner h2{
  font-size:20px;font-weight:700;
  color:var(--success);margin-bottom:6px;letter-spacing:-.3px;
}
.success-banner p{color:var(--text-secondary);font-size:14px;}

.order-meta{
  display:flex;align-items:center;justify-content:center;gap:10px;
  margin-top:20px;flex-wrap:wrap;
}
.order-meta-item{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius);padding:10px 16px;font-size:13px;
  box-shadow:var(--shadow-sm);
}
.order-meta-item strong{
  display:block;font-size:11px;color:var(--text-muted);
  font-weight:600;letter-spacing:.3px;text-transform:uppercase;margin-bottom:3px;
}
.order-meta-item span{font-weight:600;color:var(--text);}

@keyframes fadeUp{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}

/* ── SECTION CARD ── */
.card{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-lg);overflow:hidden;margin-bottom:20px;
  box-shadow:var(--shadow-sm);
  animation:fadeUp .45s ease both;
}
.card-header{
  padding:15px 22px;border-bottom:1.5px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;
}
.card-header h3{font-size:14px;font-weight:700;color:var(--text);}

/* ── ORDER ITEMS ── */
.order-item{
  display:grid;
  grid-template-columns:68px 1fr auto;
  gap:16px;align-items:start;
  padding:20px 22px;border-bottom:1.5px solid var(--border);
}
.order-item:last-of-type{border-bottom:none;}

.item-img{
  width:68px;height:68px;border-radius:10px;
  object-fit:cover;border:1.5px solid var(--border);
  background:var(--surface2);
}
.item-name{font-weight:600;font-size:14px;margin-bottom:5px;color:var(--text);}
.item-pricing{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;}
.item-pricing .price{color:var(--accent);font-weight:600;font-size:13px;}
.item-pricing .times{color:var(--text-muted);font-size:13px;}
.item-pricing .subtotal-pill{
  background:var(--accent-light);color:var(--accent);
  border:1px solid #BFDBFE;
  border-radius:20px;padding:2px 10px;font-size:12px;font-weight:600;
}

/* Review form inside item */
.review-form-wrap{
  background:var(--surface2);border:1.5px solid var(--border);
  border-radius:var(--radius);padding:14px;margin-top:4px;
}
.review-label{
  font-size:11px;color:var(--text-muted);font-weight:600;
  text-transform:uppercase;letter-spacing:.4px;display:block;margin-bottom:8px;
}
.star-select{
  direction:rtl;display:inline-flex;gap:4px;margin-bottom:10px;
}
.star-select input[type=radio]{display:none;}
.star-select label{
  font-size:24px;cursor:pointer;color:var(--border);
  transition:color .15s;
}
.star-select label:hover,
.star-select label:hover ~ label,
.star-select input[type=radio]:checked ~ label{color:#F59E0B;}

.review-textarea{
  width:100%;background:var(--surface);border:1.5px solid var(--border);
  color:var(--text);border-radius:8px;padding:9px 12px;
  font-size:13px;font-family:'Inter',sans-serif;
  resize:none;outline:none;transition:border-color .2s;
}
.review-textarea:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-ring);}
.review-textarea::placeholder{color:var(--text-muted);}
.btn-review{
  background:var(--purple);border:none;color:white;
  border-radius:8px;padding:8px 16px;font-size:12px;font-weight:600;
  cursor:pointer;margin-top:8px;transition:opacity .2s;font-family:'Inter',sans-serif;
}
.btn-review:hover{opacity:.85;}

/* Item right column */
.item-right{text-align:right;white-space:nowrap;padding-top:2px;}
.item-subtotal-big{
  font-size:17px;font-weight:700;color:var(--text);letter-spacing:-.4px;
}
.item-qty-badge{
  display:inline-block;
  background:var(--surface2);border:1.5px solid var(--border);
  border-radius:20px;font-size:12px;padding:3px 10px;
  color:var(--text-secondary);margin-top:6px;font-weight:500;
}

/* ── TOTAL ROW ── */
.total-row{
  padding:20px 22px;
  display:flex;justify-content:space-between;align-items:center;
  background:var(--surface2);border-top:1.5px solid var(--border);
}
.total-row .label{font-size:15px;font-weight:700;color:var(--text);}
.total-details{display:flex;flex-direction:column;gap:4px;text-align:right;}
.total-row .value{
  font-size:22px;font-weight:700;color:var(--accent);letter-spacing:-.5px;
}
.total-details small{font-size:12px;color:var(--success);font-weight:500;}

/* ── TOAST ── */
.toast{
  position:fixed;bottom:28px;right:28px;z-index:9999;
  color:white;padding:12px 20px;border-radius:var(--radius-lg);font-size:14px;font-weight:500;
  box-shadow:var(--shadow);
  display:flex;align-items:center;gap:9px;
  animation:slideIn .3s ease both, fadeOut .3s ease 2.7s both;
}
.toast.green{background:var(--success);}
.toast.purple{background:var(--purple);}
@keyframes slideIn{from{transform:translateY(16px);opacity:0;}to{transform:translateY(0);opacity:1;}}
@keyframes fadeOut{from{opacity:1;}to{opacity:0;pointer-events:none;}}

/* ── MESSAGE FORM ── */
.msg-textarea{
  width:100%;background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text);border-radius:var(--radius);padding:12px 16px;
  font-size:14px;font-family:'Inter',sans-serif;
  resize:none;outline:none;transition:border-color .2s;
}
.msg-textarea:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-ring);}
.msg-textarea::placeholder{color:var(--text-muted);}

/* ── ACTION BUTTONS ── */
.actions{
  display:flex;gap:10px;flex-wrap:wrap;align-items:center;
  padding:16px 22px;border-top:1.5px solid var(--border);
}
.btn-print{
  background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text-secondary);border-radius:var(--radius);padding:10px 18px;
  font-size:13px;font-weight:500;cursor:pointer;
  display:flex;align-items:center;gap:6px;
  transition:all .2s;font-family:'Inter',sans-serif;
}
.btn-print:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-light);}
.btn-send{
  background:var(--accent);border:none;color:white;
  border-radius:var(--radius);padding:10px 22px;
  font-size:13px;font-weight:600;cursor:pointer;
  font-family:'Inter',sans-serif;transition:background .2s;
}
.btn-send:hover{background:var(--accent-hover);}
.btn-shop{
  background:var(--success);border:none;color:white;
  border-radius:var(--radius);padding:10px 22px;
  font-size:13px;font-weight:600;cursor:pointer;
  text-decoration:none;display:inline-flex;align-items:center;gap:6px;
  transition:opacity .2s;margin-left:auto;
}
.btn-shop:hover{opacity:.85;}

/* ── PRINT ── */
@media print{
  .header,.actions,.review-form-wrap,.msg-section,.no-print{display:none!important;}
  body{background:white;color:#111;}
  .card,.success-banner{border:1px solid #ddd;box-shadow:none;}
  .success-banner{background:#f0fdf4;border-color:#bbf7d0;}
  .success-banner h2{color:#16a34a;}
  .total-row{background:#f9fafb;}
  .item-subtotal-big,.total-row .value{color:#2563eb;}
}
</style>
</head>
<body>

<?php if($message_sent): ?>
<div class="toast green">✓ Message sent to admin!</div>
<?php endif; ?>

<?php if($review_sent): ?>
<div class="toast purple">★ Review submitted!</div>
<?php endif; ?>

<!-- HEADER -->
<header class="header">
  <div class="header-logo">
    <div class="logo-icon">🛒</div>
    <span><span class="brand">JOLY</span> Grocery</span>
  </div>
  <a href="products.php" class="header-back">← Continue Shopping</a>
</header>

<div class="page">

  <!-- SUCCESS BANNER -->
  <div class="success-banner">
    <div class="success-icon">✓</div>
    <h2>Order Placed Successfully!</h2>
    <p>Thank you for your purchase. Your order has been received.</p>
    <div class="order-meta">
      <div class="order-meta-item">
        <strong>Order ID</strong>
        <span>#<?= str_pad($order_id, 5, '0', STR_PAD_LEFT) ?></span>
      </div>
      <div class="order-meta-item">
        <strong>Date</strong>
        <span><?= $order_date ?></span>
      </div>
      <div class="order-meta-item">
        <strong>Items</strong>
        <span><?= count($items) ?> item<?= count($items)>1?'s':'' ?></span>
      </div>
      <div class="order-meta-item">
        <strong>Total Paid</strong>
        <span>₱<?= number_format($total, 2) ?></span>
      </div>
    </div>
  </div>

  <!-- ORDER ITEMS -->
  <div class="card" style="animation-delay:.1s">
    <div class="card-header">
      <h3>Order Items</h3>
    </div>

    <?php foreach($items as $id => $item):
      $subtotal = $item['price'] * $item['quantity'];
    ?>
    <div class="order-item">
      <img src="uploads/<?= htmlspecialchars($item['image']) ?>"
        class="item-img"
        onerror="this.src='https://via.placeholder.com/68x68/F2F4F8/9CA3AF?text=?'">

      <div>
        <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
        <div class="item-pricing">
          <span class="price">₱<?= number_format($item['price'],2) ?></span>
          <span class="times">× <?= $item['quantity'] ?></span>
          <span class="subtotal-pill">₱<?= number_format($subtotal,2) ?></span>
        </div>

        <div class="review-form-wrap no-print">
          <span class="review-label">Rate this product</span>
          <form method="POST">
            <input type="hidden" name="product_id" value="<?= $id ?>">
            <div class="star-select">
              <?php for($i=5;$i>=1;$i--): ?>
              <input type="radio" name="rating" id="star<?= $id ?>_<?= $i ?>" value="<?= $i ?>" <?= $i==5?'checked':'' ?>>
              <label for="star<?= $id ?>_<?= $i ?>">★</label>
              <?php endfor; ?>
            </div>
            <textarea name="comment" class="review-textarea" rows="2"
              placeholder="Share your experience with this product..."></textarea>
            <button name="submit_review" class="btn-review">★ Submit Review</button>
          </form>
        </div>
      </div>

      <div class="item-right">
        <div class="item-subtotal-big">₱<?= number_format($subtotal,2) ?></div>
        <div class="item-qty-badge">qty: <?= $item['quantity'] ?></div>
      </div>
    </div>
    <?php endforeach; ?>

    <div class="total-row">
      <div class="label">Order Total</div>
      <div class="total-details">
        <div class="value">₱<?= number_format($total,2) ?></div>
        <small>✓ Free shipping included</small>
      </div>
    </div>

    <div class="actions">
      <button class="btn-print" onclick="window.print()">🖨 Print Receipt</button>
      <a href="products.php" class="btn-shop">🛒 Shop Again</a>
    </div>
  </div>

  <!-- MESSAGE / FEEDBACK -->
  <div class="card msg-section" style="animation-delay:.2s">
    <div class="card-header">
      <h3>Send Feedback to Admin</h3>
    </div>
    <form method="POST" style="padding:20px 22px;">
      <textarea name="message" class="msg-textarea" rows="4"
        placeholder="Questions about your order? Leave a message for our admin..."
        required><?= isset($_POST['message']) && !$message_sent ? htmlspecialchars($_POST['message']) : '' ?></textarea>
      <div class="actions" style="padding:12px 0 0;border:none;">
        <button type="submit" name="send_message" class="btn-send">Send Message ↑</button>
      </div>
    </form>
  </div>

</div>

</body>
</html>