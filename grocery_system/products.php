<?php
session_start();
include "db.php";

/* ================= LOGIN CHECK ================= */
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

/* ================= AUTO FIX DB ================= */
$check = mysqli_query($conn,"SHOW COLUMNS FROM user_messages LIKE 'reply'");
if(mysqli_num_rows($check)==0){
    mysqli_query($conn,"ALTER TABLE user_messages ADD reply TEXT NULL, ADD replied_at DATETIME NULL");
}
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS user_notifications(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT, message TEXT,
    is_read TINYINT DEFAULT 0,
    created_at DATETIME
)");
$check_cat = mysqli_query($conn,"SHOW COLUMNS FROM products LIKE 'category'");
if(mysqli_num_rows($check_cat)==0){
    mysqli_query($conn,"ALTER TABLE products ADD category VARCHAR(100) NULL DEFAULT NULL");
}

/* ================= CART INIT ================= */
if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

/* ================= ADD TO CART ================= */
$added = null;
if(isset($_POST['add_to_cart'])){
    $id  = (int)$_POST['product_id'];
    $qty = max(1, intval($_POST['quantity']));
    $product = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM products WHERE id='$id'"));
    if($product){
        if(isset($_SESSION['cart'][$id])){
            $_SESSION['cart'][$id]['quantity'] += $qty;
        } else {
            $_SESSION['cart'][$id] = [
                'name'     => $product['name'],
                'price'    => $product['price'],
                'image'    => $product['image'],
                'quantity' => $qty
            ];
        }
        $added = htmlspecialchars($product['name']);
    }
}

/* ================= BUY NOW ================= */
if(isset($_POST['buy_now'])){
    $id = (int)$_POST['product_id'];
    $product = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM products WHERE id='$id'"));
    if($product){
        $_SESSION['cart'][$id] = [
            'name'     => $product['name'],
            'price'    => $product['price'],
            'image'    => $product['image'],
            'quantity' => 1
        ];
    }
    header("Location: cart.php"); exit;
}

/* ================= SEND MESSAGE ================= */
if(isset($_POST['send_message'])){
    $msg = mysqli_real_escape_string($conn, $_POST['message']);
    if(!empty($msg)){
        mysqli_query($conn,"INSERT INTO user_messages(user_id,message,created_at) VALUES('$user_id','$msg',NOW())");
    }
    header("Location: products.php#"); exit;
}

/* ================= SUBMIT REVIEW ================= */
if(isset($_POST['submit_review'])){
    $product_id = (int)$_POST['product_id'];
    $rating     = max(1,min(5,(int)$_POST['rating']));
    $comment    = mysqli_real_escape_string($conn, $_POST['comment']);
    $tbl = mysqli_query($conn,"SHOW TABLES LIKE 'product_reviews'");
    if(mysqli_num_rows($tbl)>0){
        mysqli_query($conn,"INSERT INTO product_reviews(product_id,user_id,rating,comment,created_at)
            VALUES('$product_id','$user_id','$rating','$comment',NOW())");
    }
    header("Location: products.php"); exit;
}

/* ================= FETCH DATA ================= */
$search   = isset($_GET['search'])   ? mysqli_real_escape_string($conn,$_GET['search'])   : '';
$cat_filter = isset($_GET['cat'])    ? mysqli_real_escape_string($conn,$_GET['cat'])       : '';

if($search){
    $products_result = mysqli_query($conn,"SELECT * FROM products WHERE name LIKE '%$search%' ORDER BY id DESC");
} elseif($cat_filter){
    $products_result = mysqli_query($conn,"SELECT * FROM products WHERE category='$cat_filter' ORDER BY id DESC");
} else {
    $products_result = mysqli_query($conn,"SELECT * FROM products ORDER BY id DESC");
}

/* ================= FETCH ALL CATEGORIES from products ================= */
$cat_q = mysqli_query($conn,"SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
$all_categories = [];
while($cr = mysqli_fetch_assoc($cat_q)) $all_categories[] = $cr['category'];

$messages = mysqli_query($conn,"SELECT * FROM user_messages WHERE user_id='$user_id' ORDER BY created_at ASC");

$notifs = mysqli_query($conn,"SELECT * FROM user_notifications WHERE user_id='$user_id' AND is_read=0 ORDER BY created_at DESC LIMIT 5");
$notif_count = mysqli_num_rows($notifs);

$cart_count = count($_SESSION['cart']);
$user_email = mysqli_fetch_assoc(mysqli_query($conn,"SELECT email FROM users WHERE id='$user_id'"))['email'] ?? 'User';
$initials   = strtoupper(substr($user_email,0,1));

/* ================= BUILD PRODUCTS ARRAY FOR MODAL ================= */
$products_list = [];
while($row = mysqli_fetch_assoc($products_result)){
    $pid = $row['id'];
    $rating_data = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM product_reviews WHERE product_id='$pid'"));
    $row['avg_r'] = round($rating_data['avg_r'] ?? 0, 1);
    $row['cnt']   = (int)($rating_data['cnt'] ?? 0);

    $reviews_q = mysqli_query($conn,
        "SELECT pr.*, u.email as user_email FROM product_reviews pr
         LEFT JOIN users u ON u.id = pr.user_id
         WHERE pr.product_id='$pid' ORDER BY pr.id DESC LIMIT 5");
    $row['reviews'] = [];
    while($rv = mysqli_fetch_assoc($reviews_q)) $row['reviews'][] = $rv;

    $products_list[] = $row;
}

/* ================= MARK NOTIFICATIONS READ ================= */
if(isset($_GET['mark_read'])){
    mysqli_query($conn,"UPDATE user_notifications SET is_read=1 WHERE user_id='$user_id'");
    header("Location: products.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>JOLY Grocery</title>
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
  --success:#16A34A;
  --success-light:#F0FDF4;
  --warning:#D97706;
  --warning-light:#FFFBEB;
  --danger:#DC2626;
  --danger-light:#FEF2F2;
  --text:#111827;
  --text-secondary:#6B7280;
  --text-muted:#9CA3AF;
  --shadow-sm:0 1px 3px rgba(0,0,0,.08),0 1px 2px rgba(0,0,0,.05);
  --shadow:0 4px 12px rgba(0,0,0,.08),0 2px 6px rgba(0,0,0,.05);
  --shadow-xl:0 20px 60px rgba(0,0,0,.18),0 8px 24px rgba(0,0,0,.1);
  --radius:10px;
  --radius-lg:14px;
  --radius-xl:20px;
}
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;font-size:14px;line-height:1.5;}

/* ═══ HEADER ═══ */
.header{
  position:sticky;top:0;z-index:200;
  background:var(--surface);border-bottom:1px solid var(--border);
  padding:0 32px;height:64px;
  display:flex;align-items:center;justify-content:space-between;gap:20px;
  box-shadow:var(--shadow-sm);
}
.header-logo{font-size:18px;font-weight:800;display:flex;align-items:center;gap:10px;white-space:nowrap;color:var(--text);letter-spacing:-.4px;font-family:'Inter',sans-serif;}
.header-logo .logo-icon{width:34px;height:34px;border-radius:10px;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:17px;}
.header-logo .brand-name{color:var(--accent);}

.search-wrap{flex:1;max-width:420px;}
.search-wrap form{display:flex;gap:0;}
.search-input{flex:1;background:var(--surface2);border:1.5px solid var(--border);border-right:none;color:var(--text);border-radius:var(--radius) 0 0 var(--radius);padding:9px 14px;font-size:14px;font-family:'Inter',sans-serif;outline:none;transition:border-color .2s,background .2s;}
.search-input:focus{border-color:var(--accent);background:var(--surface);}
.search-input::placeholder{color:var(--text-muted);}
.search-btn{background:var(--accent);border:1.5px solid var(--accent);border-left:none;color:white;padding:9px 16px;border-radius:0 var(--radius) var(--radius) 0;cursor:pointer;font-size:14px;transition:background .2s;font-weight:600;}
.search-btn:hover{background:var(--accent-hover);}

.header-right{display:flex;align-items:center;gap:10px;}
.icon-btn{position:relative;background:var(--surface2);border:1.5px solid var(--border);color:var(--text);text-decoration:none;padding:8px 16px;border-radius:var(--radius);font-size:13px;font-weight:600;display:flex;align-items:center;gap:6px;transition:border-color .2s,background .2s;cursor:pointer;}
.icon-btn:hover{border-color:var(--accent);background:var(--accent-light);color:var(--accent);}
.badge{position:absolute;top:-5px;right:-5px;background:var(--danger);color:white;font-size:10px;font-weight:700;min-width:17px;height:17px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:2px solid var(--surface);padding:0 2px;}

/* avatar + dropdown */
.avatar-wrap{position:relative;}
.avatar-btn{width:38px;height:38px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;color:white;cursor:pointer;border:2px solid var(--border);transition:box-shadow .2s;}
.avatar-btn:hover{box-shadow:0 0 0 3px var(--accent-light);}
.notif-pip{position:absolute;top:-2px;right:-2px;width:11px;height:11px;background:var(--danger);border-radius:50%;border:2px solid var(--surface);}

.dropdown{
  position:absolute;top:calc(100% + 10px);right:0;
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-xl);padding:8px;min-width:300px;
  display:none;z-index:400;
  box-shadow:var(--shadow-xl);
  animation:dropIn .2s ease both;
}
@keyframes dropIn{from{opacity:0;transform:translateY(-8px);}to{opacity:1;transform:translateY(0);}}
.dropdown.show{display:block;}

.dd-user-row{display:flex;align-items:center;gap:10px;padding:10px 12px;background:var(--surface2);border-radius:var(--radius-lg);margin-bottom:6px;}
.dd-avatar{width:36px;height:36px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;color:white;font-size:14px;flex-shrink:0;}
.dd-email{font-size:12px;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:190px;}
.dd-role{font-size:11px;color:var(--text-muted);}

.dd-links{display:flex;flex-direction:column;gap:2px;margin-bottom:6px;}
.dd-link{display:flex;align-items:center;gap:9px;color:var(--text);text-decoration:none;padding:9px 12px;border-radius:var(--radius);font-size:13px;font-weight:500;transition:background .15s;cursor:pointer;background:none;border:none;width:100%;font-family:'Inter',sans-serif;}
.dd-link:hover{background:var(--surface2);}
.dd-link.danger{color:var(--danger);}
.dd-divider{height:1px;background:var(--border);margin:4px 0;}

/* ── CHAT PANEL inside dropdown ── */
.dd-chat-toggle{
  display:flex;align-items:center;gap:9px;
  color:var(--text);padding:9px 12px;
  border-radius:var(--radius);font-size:13px;font-weight:600;
  transition:background .15s;cursor:pointer;width:100%;
  background:var(--accent-light);border:1.5px solid #B7DFC8;
  font-family:'Inter',sans-serif;
  justify-content:space-between;
}
.dd-chat-toggle:hover{background:#D4EDE0;}
.dd-chat-toggle .toggle-arrow{font-size:11px;color:var(--text-muted);transition:transform .2s;}
.dd-chat-toggle.open .toggle-arrow{transform:rotate(180deg);}

.dd-chat-panel{
  margin-top:8px;
  border:1.5px solid var(--border);
  border-radius:var(--radius-lg);
  overflow:hidden;
  display:none;
}
.dd-chat-panel.open{display:block;}

.chat-header{padding:12px 14px;border-bottom:1.5px solid var(--border);display:flex;align-items:center;gap:10px;background:var(--surface);}
.chat-header-icon{width:32px;height:32px;border-radius:9px;background:var(--accent-light);border:1.5px solid #B7DFC8;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;}
.chat-header h4{font-size:13px;font-weight:700;color:var(--text);}
.chat-header p{font-size:11px;color:var(--text-secondary);margin-top:1px;}
.online-dot{width:9px;height:9px;border-radius:50%;background:var(--success);margin-left:auto;box-shadow:0 0 0 3px var(--success-light);flex-shrink:0;}

.chat-messages{height:260px;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:10px;scroll-behavior:smooth;background:var(--bg);}
.chat-messages::-webkit-scrollbar{width:3px;}
.chat-messages::-webkit-scrollbar-thumb{background:var(--border);border-radius:3px;}

.bubble-row{display:flex;gap:7px;align-items:flex-end;}
.bubble-row.mine{flex-direction:row-reverse;}
.chat-avtr{width:24px;height:24px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:white;background:var(--accent);}
.chat-avtr.admin{background:var(--text);}
.bubble{max-width:80%;padding:8px 12px;border-radius:12px;font-size:12px;line-height:1.55;}
.bubble.mine{background:var(--accent);color:white;border-bottom-right-radius:3px;}
.bubble.admin{background:var(--surface);border:1.5px solid var(--border);color:var(--text);border-bottom-left-radius:3px;}
.bubble-time{font-size:10px;color:var(--text-muted);margin-top:3px;}
.bubble-row.mine .bubble-time{text-align:right;}

.empty-chat{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--text-muted);font-size:12px;gap:6px;text-align:center;padding:16px;}
.empty-chat .big{font-size:32px;margin-bottom:2px;}
.empty-chat strong{color:var(--text-secondary);font-size:13px;font-weight:600;}

.chat-input-area{padding:10px 12px;border-top:1.5px solid var(--border);display:flex;gap:7px;align-items:center;background:var(--surface);}
.chat-input{flex:1;background:var(--surface2);border:1.5px solid var(--border);color:var(--text);border-radius:var(--radius);padding:9px 12px;font-size:13px;font-family:'Inter',sans-serif;outline:none;transition:border-color .2s,background .2s;}
.chat-input:focus{border-color:var(--accent);background:var(--surface);}
.chat-input::placeholder{color:var(--text-muted);}
.chat-send{background:var(--accent);border:none;color:white;width:36px;height:36px;border-radius:var(--radius);cursor:pointer;font-size:15px;transition:background .2s;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
.chat-send:hover{background:var(--accent-hover);}

/* ═══ TOAST ═══ */
.toast{position:fixed;bottom:28px;right:28px;background:var(--accent);color:white;padding:13px 20px;border-radius:var(--radius-lg);font-size:14px;font-weight:600;box-shadow:var(--shadow);animation:slideIn .3s ease both,fadeOut .3s ease 2.7s both;z-index:9999;display:flex;align-items:center;gap:9px;}
@keyframes slideIn{from{transform:translateY(16px);opacity:0;}to{transform:translateY(0);opacity:1;}}
@keyframes fadeOut{from{opacity:1;}to{opacity:0;pointer-events:none;}}

/* ═══ NOTIF BANNER ═══ */
.notif-banner{background:var(--warning-light);border-bottom:1px solid #FDE68A;padding:11px 32px;font-size:13px;font-weight:500;display:flex;align-items:center;gap:10px;color:var(--warning);}
.notif-banner a{color:var(--text-secondary);text-decoration:none;margin-left:auto;font-weight:400;}
.notif-banner a:hover{color:var(--text);}

/* ═══ HERO CAROUSEL ═══ */
.hero-carousel{position:relative;width:100%;height:340px;overflow:hidden;background:#0f172a;}
@media(max-width:700px){.hero-carousel{height:220px;}}
.carousel-track{display:flex;height:100%;transition:transform .7s cubic-bezier(.77,0,.18,1);will-change:transform;}
.carousel-slide{min-width:100%;height:100%;position:relative;overflow:hidden;flex-shrink:0;}
.carousel-slide img{width:100%;height:100%;object-fit:cover;display:block;filter:brightness(.68);transform:scale(1.04);transition:transform 6s ease;}
.carousel-slide.active img{transform:scale(1);}
.carousel-slide::after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,rgba(0,0,0,.6) 0%,rgba(0,0,0,.1) 60%,transparent 100%);pointer-events:none;}
.slide-content{position:absolute;left:0;top:0;bottom:0;display:flex;flex-direction:column;justify-content:center;padding:0 60px;z-index:2;max-width:560px;}
@media(max-width:700px){.slide-content{padding:0 24px;max-width:100%;}}
.slide-tag{display:inline-flex;align-items:center;gap:6px;background:rgba(37,99,235,.85);color:white;font-size:11px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;padding:5px 12px;border-radius:20px;margin-bottom:14px;width:fit-content;backdrop-filter:blur(4px);}
.slide-title{font-size:clamp(22px,4vw,38px);font-weight:800;color:white;line-height:1.2;letter-spacing:-.6px;margin-bottom:10px;text-shadow:0 2px 12px rgba(0,0,0,.3);font-family:'Inter',sans-serif;}
.slide-sub{font-size:clamp(13px,1.8vw,15px);color:rgba(255,255,255,.82);margin-bottom:22px;line-height:1.5;max-width:380px;}
.slide-cta{display:inline-flex;align-items:center;gap:8px;background:white;color:var(--accent);font-size:14px;font-weight:700;padding:11px 24px;border-radius:var(--radius-lg);text-decoration:none;width:fit-content;transition:background .2s,transform .2s;box-shadow:0 4px 16px rgba(0,0,0,.2);}
.slide-cta:hover{background:var(--accent-light);transform:translateY(-2px);}
.carousel-arrow{position:absolute;top:50%;transform:translateY(-50%);z-index:10;width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.15);border:1.5px solid rgba(255,255,255,.35);backdrop-filter:blur(6px);color:white;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s,transform .2s;}
.carousel-arrow:hover{background:rgba(255,255,255,.28);transform:translateY(-50%) scale(1.08);}
.carousel-arrow.prev{left:18px;}
.carousel-arrow.next{right:18px;}
.carousel-dots{position:absolute;bottom:16px;left:50%;transform:translateX(-50%);display:flex;gap:7px;z-index:10;}
.carousel-dot{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.4);border:none;cursor:pointer;transition:background .25s,transform .25s,width .3s;padding:0;}
.carousel-dot.active{background:white;width:24px;border-radius:4px;}
.carousel-progress{position:absolute;bottom:0;left:0;height:3px;background:var(--accent);width:0%;z-index:10;transition:width linear;}

/* ═══ CATEGORY BAR ═══ */
.cat-bar{
  background:var(--surface);
  border-bottom:1.5px solid var(--border);
  padding:0 32px;
  display:flex;align-items:center;gap:8px;
  overflow-x:auto;
  -webkit-overflow-scrolling:touch;
  scrollbar-width:none;
}
.cat-bar::-webkit-scrollbar{display:none;}
.cat-pill{
  flex-shrink:0;
  display:flex;align-items:center;gap:6px;
  padding:10px 16px;
  border-radius:0;
  font-size:13px;font-weight:600;
  color:var(--text-secondary);
  cursor:pointer;
  border:none;background:none;
  font-family:'Inter',sans-serif;
  border-bottom:2px solid transparent;
  transition:color .2s,border-color .2s;
  white-space:nowrap;
}
.cat-pill:hover{color:var(--accent);}
.cat-pill.active{color:var(--accent);border-bottom-color:var(--accent);}
.cat-pill .cat-emoji{font-size:15px;}
.cat-pill .cat-count{font-size:11px;color:var(--text-muted);font-weight:400;}

/* ═══ LAYOUT ═══ */
.page{padding:28px 32px;max-width:1400px;margin:0 auto;}

.section-title{font-size:20px;font-weight:800;letter-spacing:-.4px;margin-bottom:20px;display:flex;align-items:center;gap:10px;color:var(--text);font-family:'Inter',sans-serif;}
.section-title .cat-active-label{font-size:14px;color:var(--accent);font-weight:600;font-family:'Inter',sans-serif;background:var(--accent-light);padding:3px 10px;border-radius:20px;}

/* ═══ PRODUCT GRID ═══ */
.products-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:18px;}

.product-card{
  background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius-lg);
  overflow:hidden;transition:border-color .2s,transform .2s,box-shadow .2s;
  animation:fadeUp .35s ease both;cursor:pointer;
}
.product-card:hover{border-color:var(--accent);transform:translateY(-3px);box-shadow:var(--shadow);}
@keyframes fadeUp{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:translateY(0);}}

.product-img-wrap{position:relative;height:168px;overflow:hidden;background:var(--surface2);}
.product-img-wrap img{width:100%;height:100%;object-fit:cover;transition:transform .3s;}
.product-card:hover .product-img-wrap img{transform:scale(1.05);}
.product-img-wrap .quick-view-overlay{position:absolute;inset:0;background:rgba(17,24,39,0.42);display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity .2s;}
.product-card:hover .quick-view-overlay{opacity:1;}
.quick-view-overlay span{background:white;color:var(--text);font-size:12px;font-weight:700;padding:7px 16px;border-radius:20px;letter-spacing:.2px;}

.product-cat-tag{
  position:absolute;top:10px;left:10px;
  background:rgba(255,255,255,.92);backdrop-filter:blur(4px);
  border:1px solid var(--border);border-radius:20px;
  font-size:11px;font-weight:700;color:var(--text);
  padding:3px 9px;letter-spacing:.2px;
}

.product-body{padding:14px;}
.product-name{font-weight:700;font-size:14px;margin-bottom:4px;line-height:1.4;color:var(--text);}
.product-price{color:var(--accent);font-weight:800;font-size:17px;margin-bottom:8px;letter-spacing:-.3px;}
.stars{display:flex;align-items:center;gap:2px;margin-bottom:10px;}
.star-filled{color:#F59E0B;font-size:13px;}
.star-empty{color:#D1D5DB;font-size:13px;}
.rating-count{font-size:12px;color:var(--text-muted);margin-left:5px;}

.card-actions{display:flex;gap:7px;}
.btn-card-cart{flex:1;background:var(--surface2);border:1.5px solid var(--border);color:var(--text);border-radius:9px;padding:8px 10px;font-size:12px;font-weight:600;cursor:pointer;transition:all .2s;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:center;gap:5px;}
.btn-card-cart:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-light);}
.btn-card-buy{flex:1;background:var(--accent);border:1.5px solid var(--accent);color:white;border-radius:9px;padding:8px 10px;font-size:12px;font-weight:600;cursor:pointer;transition:background .2s;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:center;gap:5px;}
.btn-card-buy:hover{background:var(--accent-hover);}

.no-products{text-align:center;padding:72px 20px;color:var(--text-muted);}
.no-products .big{font-size:52px;margin-bottom:14px;}
.no-products .title{font-size:16px;font-weight:700;color:var(--text-secondary);margin-bottom:6px;font-family:'Inter',sans-serif;}

/* ═══ PRODUCT MODAL ═══ */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.52);backdrop-filter:blur(4px);z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px;opacity:0;pointer-events:none;transition:opacity .25s ease;}
.modal-overlay.active{opacity:1;pointer-events:all;}
.modal{background:var(--surface);border-radius:var(--radius-xl);width:100%;max-width:760px;max-height:90vh;overflow:hidden;display:grid;grid-template-columns:1fr 1fr;box-shadow:var(--shadow-xl);transform:scale(.95) translateY(16px);transition:transform .3s cubic-bezier(.34,1.56,.64,1),opacity .25s ease;opacity:0;position:relative;}
.modal-overlay.active .modal{transform:scale(1) translateY(0);opacity:1;}
@media(max-width:600px){.modal{grid-template-columns:1fr;max-height:95vh;overflow-y:auto;}}

.modal-close{position:absolute;top:14px;right:14px;z-index:10;width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.9);border:1.5px solid var(--border);color:var(--text);font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s,transform .2s;box-shadow:var(--shadow-sm);}
.modal-close:hover{background:var(--danger-light);color:var(--danger);border-color:var(--danger);transform:scale(1.1);}

.modal-img-side{position:relative;overflow:hidden;background:var(--surface2);min-height:320px;}
.modal-img-side img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0;}
.modal-img-badge{position:absolute;bottom:14px;left:14px;background:rgba(255,255,255,.92);backdrop-filter:blur(6px);border:1.5px solid var(--border);border-radius:20px;padding:5px 12px;font-size:12px;font-weight:700;color:var(--text);display:flex;align-items:center;gap:6px;}

.modal-info-side{padding:28px 26px;overflow-y:auto;display:flex;flex-direction:column;gap:0;max-height:90vh;}
.modal-info-side::-webkit-scrollbar{width:4px;}
.modal-info-side::-webkit-scrollbar-thumb{background:var(--border);border-radius:4px;}

.modal-cat-chip{display:inline-block;background:var(--accent-light);color:var(--accent);font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;margin-bottom:8px;letter-spacing:.3px;}
.modal-product-name{font-size:20px;font-weight:800;color:var(--text);line-height:1.3;letter-spacing:-.4px;margin-bottom:8px;font-family:'Inter',sans-serif;}
.modal-price{font-size:28px;font-weight:800;color:var(--accent);letter-spacing:-1px;margin-bottom:12px;}
.modal-stars{display:flex;align-items:center;gap:4px;margin-bottom:16px;}
.modal-stars .star{font-size:15px;}
.modal-stars .rating-label{font-size:13px;color:var(--text-muted);margin-left:5px;font-weight:500;}
.modal-divider{height:1px;background:var(--border);margin:14px 0;}

.stock-info{display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:16px;}
.stock-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0;}
.stock-dot.in{background:var(--success);}
.stock-dot.low{background:var(--warning);}
.stock-dot.out{background:var(--danger);}
.stock-label{font-weight:600;}
.stock-label.in{color:var(--success);}
.stock-label.low{color:var(--warning);}
.stock-label.out{color:var(--danger);}

.modal-qty-row{display:flex;align-items:center;gap:10px;margin-bottom:16px;}
.modal-qty-label{font-size:13px;font-weight:600;color:var(--text-secondary);}
.qty-control{display:flex;align-items:center;border:1.5px solid var(--border);border-radius:var(--radius);overflow:hidden;}
.qty-control button{width:36px;height:36px;background:var(--surface2);border:none;color:var(--text);font-size:16px;cursor:pointer;transition:background .15s;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:center;}
.qty-control button:hover{background:var(--border);}
.qty-control input{width:52px;height:36px;border:none;border-left:1.5px solid var(--border);border-right:1.5px solid var(--border);background:var(--surface);color:var(--text);text-align:center;font-size:14px;font-weight:600;font-family:'Inter',sans-serif;outline:none;}

.modal-btn-group{display:flex;flex-direction:column;gap:10px;margin-bottom:18px;}
.modal-btn-cart{background:var(--surface);border:1.5px solid var(--border);color:var(--text);border-radius:var(--radius-lg);padding:13px 18px;font-size:14px;font-weight:600;cursor:pointer;transition:all .2s;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:center;gap:8px;width:100%;}
.modal-btn-cart:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-light);}
.modal-btn-buy{background:var(--accent);border:1.5px solid var(--accent);color:white;border-radius:var(--radius-lg);padding:13px 18px;font-size:14px;font-weight:700;cursor:pointer;transition:background .2s,transform .15s;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:center;gap:8px;width:100%;}
.modal-btn-buy:hover{background:var(--accent-hover);transform:translateY(-1px);}

.modal-reviews-section{margin-top:4px;}
.modal-reviews-title{font-size:13px;font-weight:700;color:var(--text);margin-bottom:10px;display:flex;align-items:center;gap:6px;}
.modal-review-item{background:var(--surface2);border:1.5px solid var(--border);border-radius:var(--radius);padding:11px 13px;margin-bottom:8px;}
.modal-review-header{display:flex;align-items:center;gap:8px;margin-bottom:5px;flex-wrap:wrap;}
.modal-review-user{font-size:12px;font-weight:700;color:var(--text);}
.modal-review-stars{display:flex;gap:2px;}
.modal-review-stars .star{font-size:12px;}
.modal-review-date{font-size:11px;color:var(--text-muted);margin-left:auto;}
.modal-review-text{font-size:12px;color:var(--text-secondary);line-height:1.6;}
.no-reviews-yet{font-size:12px;color:var(--text-muted);text-align:center;padding:14px;background:var(--surface2);border-radius:var(--radius);border:1.5px dashed var(--border);}

.modal-review-form{margin-top:12px;padding-top:12px;border-top:1.5px solid var(--border);}
.modal-review-form-title{font-size:12px;font-weight:700;color:var(--text-secondary);margin-bottom:8px;text-transform:uppercase;letter-spacing:.4px;}
.modal-star-select{display:flex;gap:5px;margin-bottom:10px;}
.modal-star-select input[type=radio]{display:none;}
.modal-star-select label{font-size:22px;color:#D1D5DB;cursor:pointer;transition:color .15s;line-height:1;}
.modal-star-select label:hover,.modal-star-select label.selected{color:#F59E0B;}
.modal-review-form textarea{width:100%;background:var(--surface);border:1.5px solid var(--border);color:var(--text);border-radius:var(--radius);padding:9px 12px;font-size:13px;font-family:'Inter',sans-serif;outline:none;resize:none;transition:border-color .2s;}
.modal-review-form textarea:focus{border-color:var(--accent);}
.modal-submit-review{margin-top:8px;background:var(--text);border:none;color:white;border-radius:var(--radius);padding:9px 18px;font-size:13px;font-weight:600;cursor:pointer;transition:opacity .2s;font-family:'Inter',sans-serif;width:100%;}
.modal-submit-review:hover{opacity:.8;}
</style>
</head>
<body>

<!-- TOAST -->
<?php if($added): ?>
<div class="toast">✓ <strong><?= $added ?></strong> added to cart!</div>
<?php endif; ?>

<!-- HEADER -->
<header class="header">
  <div class="header-logo">
    <div class="logo-icon">🛒</div>
    <span><span class="brand-name">JOLY</span> Grocery</span>
  </div>
  <div class="search-wrap">
    <form method="GET">
      <input type="text" name="search" class="search-input"
        placeholder="Search products..."
        value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="search-btn">🔍</button>
    </form>
  </div>
  <div class="header-right">
    <a href="cart.php" class="icon-btn">
      🛒 Cart
      <?php if($cart_count>0): ?><span class="badge"><?= $cart_count ?></span><?php endif; ?>
    </a>

    <!-- Avatar + Mega Dropdown -->
    <div class="avatar-wrap">
      <div class="avatar-btn" onclick="toggleDropdown()" id="avatarBtn"><?= $initials ?></div>
      <?php if($notif_count>0): ?>
      <div class="notif-pip"></div>
      <?php endif; ?>

      <div class="dropdown" id="dropdown">

        <!-- User info -->
        <div class="dd-user-row">
          <div class="dd-avatar"><?= $initials ?></div>
          <div>
            <div class="dd-email"><?= htmlspecialchars($user_email) ?></div>
            <div class="dd-role">Customer</div>
          </div>
        </div>

        <!-- Notifications -->
        <?php if($notif_count > 0): ?>
        <div style="background:var(--warning-light);border:1px solid #FDE68A;border-radius:var(--radius);padding:8px 12px;margin-bottom:6px;font-size:12px;color:var(--warning);display:flex;align-items:flex-start;gap:7px;">
          <span>🔔</span>
          <div style="flex:1;">
            <?php mysqli_data_seek($notifs,0); while($n=mysqli_fetch_assoc($notifs)): ?>
            <div><?= htmlspecialchars($n['message']) ?></div>
            <?php endwhile; ?>
          </div>
          <a href="?mark_read=1" style="color:var(--text-muted);text-decoration:none;font-size:11px;flex-shrink:0;">✕</a>
        </div>
        <?php endif; ?>

        <!-- Links -->
        <div class="dd-links">
          <a href="cart.php" class="dd-link">
            🛒 My Cart
            <?php if($cart_count>0): ?><span style="margin-left:auto;background:var(--accent-light);color:var(--accent);font-size:11px;font-weight:700;padding:2px 8px;border-radius:10px;"><?= $cart_count ?></span><?php endif; ?>
          </a>
        </div>

        <!-- Chat Toggle -->
        <div class="dd-divider"></div>
        <button class="dd-chat-toggle" id="chatToggle" onclick="toggleChat()">
          <span style="display:flex;align-items:center;gap:8px;">
            💬 Support Chat
            <span style="width:8px;height:8px;border-radius:50%;background:var(--success);display:inline-block;box-shadow:0 0 0 2px var(--success-light);"></span>
          </span>
          <span class="toggle-arrow">▼</span>
        </button>

        <!-- Chat Panel -->
        <div class="dd-chat-panel" id="chatPanel">
          <div class="chat-header">
            <div class="chat-header-icon">💬</div>
            <div>
              <h4>Support Chat</h4>
              <p>Usually replies within minutes</p>
            </div>
            <div class="online-dot"></div>
          </div>
          <div class="chat-messages" id="chatMessages">
            <?php
            $msgs = mysqli_fetch_all($messages, MYSQLI_ASSOC);
            if(empty($msgs)):
            ?>
            <div class="empty-chat">
              <div class="big">👋</div>
              <strong>Start a conversation</strong>
              <div style="font-size:11px;color:var(--text-muted);">We're here to help you.</div>
            </div>
            <?php else: foreach($msgs as $m): ?>
            <div class="bubble-row mine">
              <div class="chat-avtr"><?= $initials ?></div>
              <div>
                <div class="bubble mine"><?= htmlspecialchars($m['message']) ?></div>
                <div class="bubble-time"><?= $m['created_at'] ? date('g:i A', strtotime($m['created_at'])) : '' ?></div>
              </div>
            </div>
            <?php if(!empty($m['reply'])): ?>
            <div class="bubble-row">
              <div class="chat-avtr admin">A</div>
              <div>
                <div class="bubble admin"><?= htmlspecialchars($m['reply']) ?></div>
                <div class="bubble-time"><?= $m['replied_at'] ? date('g:i A', strtotime($m['replied_at'])) : '' ?></div>
              </div>
            </div>
            <?php endif; ?>
            <?php endforeach; endif; ?>
          </div>
          <form method="POST" class="chat-input-area" onsubmit="return validateChat()">
            <input type="text" name="message" id="chatInputField" class="chat-input"
              placeholder="Type a message..." autocomplete="off">
            <button type="submit" name="send_message" class="chat-send">↑</button>
          </form>
        </div>

        <div class="dd-divider"></div>
        <div class="dd-links">
          <a href="logout.php" class="dd-link danger">🚪 Sign Out</a>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- HERO CAROUSEL -->
<div class="hero-carousel" id="heroCarousel"
     onmouseenter="pauseCarousel()" onmouseleave="resumeCarousel()">
  <div class="carousel-track" id="carouselTrack">
    <div class="carousel-slide active" id="slide-0">
      <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?w=1400&q=80" alt="Fresh Produce"
        onerror="this.src='https://via.placeholder.com/1400x340/1B6B3A/ffffff?text=Fresh+Groceries'">
      <div class="slide-content">
        <div class="slide-tag">🥦 Fresh Daily</div>
        <div class="slide-title">Farm-Fresh<br>Produce Delivered</div>
        <div class="slide-sub">Get the freshest vegetables and fruits straight from local farms to your doorstep.</div>
        <a href="#" class="slide-cta" onclick="document.querySelector('.products-grid').scrollIntoView({behavior:'smooth'});return false;">Shop Now →</a>
      </div>
    </div>
    <div class="carousel-slide" id="slide-1">
      <img src="https://images.unsplash.com/photo-1604719312566-8912e9227c6a?w=1400&q=80" alt="Grocery Sale"
        onerror="this.src='https://via.placeholder.com/1400x340/145430/ffffff?text=Weekly+Deals'">
      <div class="slide-content">
        <div class="slide-tag">🏷️ Weekly Deals</div>
        <div class="slide-title">Big Savings<br>Every Week</div>
        <div class="slide-sub">Discover exclusive discounts on hundreds of everyday essentials. Don't miss out!</div>
        <a href="#" class="slide-cta" onclick="document.querySelector('.products-grid').scrollIntoView({behavior:'smooth'});return false;">View Deals →</a>
      </div>
    </div>
    <div class="carousel-slide" id="slide-2">
      <img src="https://images.unsplash.com/photo-1563636619-e9143da7973b?w=1400&q=80" alt="Dairy"
        onerror="this.src='https://via.placeholder.com/1400x340/2d1b00/ffffff?text=Dairy+and+Beverages'">
      <div class="slide-content">
        <div class="slide-tag">🥛 New Arrivals</div>
        <div class="slide-title">Premium Dairy<br>& Beverages</div>
        <div class="slide-sub">Stock up on milk, cheese, yogurt, juices, and more — all at great prices.</div>
        <a href="#" class="slide-cta" onclick="document.querySelector('.products-grid').scrollIntoView({behavior:'smooth'});return false;">Browse All →</a>
      </div>
    </div>
    <div class="carousel-slide" id="slide-3">
      <img src="https://images.unsplash.com/photo-1578916171728-46686eac8d58?w=1400&q=80" alt="Snacks"
        onerror="this.src='https://via.placeholder.com/1400x340/3b1f00/ffffff?text=Snacks+and+More'">
      <div class="slide-content">
        <div class="slide-tag">🍿 Top Picks</div>
        <div class="slide-title">Snacks for<br>Every Craving</div>
        <div class="slide-sub">From chips to chocolates — find your favorites and discover something new.</div>
        <a href="#" class="slide-cta" onclick="document.querySelector('.products-grid').scrollIntoView({behavior:'smooth'});return false;">Explore →</a>
      </div>
    </div>
  </div>
  <button class="carousel-arrow prev" onclick="carouselMove(-1)" aria-label="Previous">&#8249;</button>
  <button class="carousel-arrow next" onclick="carouselMove(1)"  aria-label="Next">&#8250;</button>
  <div class="carousel-dots" id="carouselDots">
    <button class="carousel-dot active" onclick="goToSlide(0)"></button>
    <button class="carousel-dot"        onclick="goToSlide(1)"></button>
    <button class="carousel-dot"        onclick="goToSlide(2)"></button>
    <button class="carousel-dot"        onclick="goToSlide(3)"></button>
  </div>
  <div class="carousel-progress" id="carouselProgress"></div>
</div>

<!-- CATEGORY BAR -->
<div class="cat-bar" id="catBar">
  <?php
  /* Map category names to emoji icons */
  $cat_icons = [
    'vegetables' => '🥦', 'fruits' => '🍎', 'meat' => '🥩', 'seafood' => '🐟',
    'dairy' => '🥛', 'beverages' => '🧃', 'snacks' => '🍿', 'bakery' => '🍞',
    'frozen' => '🧊', 'canned' => '🥫', 'condiments' => '🧴', 'spices' => '🌶️',
    'grains' => '🌾', 'rice' => '🌾', 'noodles' => '🍜', 'pasta' => '🍝',
    'personal care' => '🧴', 'cleaning' => '🧹', 'household' => '🏠',
    'baby' => '🍼', 'health' => '💊', 'pet' => '🐾',
  ];
  function getCatIcon($cat){
    global $cat_icons;
    $key = strtolower(trim($cat));
    foreach($cat_icons as $k => $icon){
      if(strpos($key, $k) !== false) return $icon;
    }
    return '📦';
  }
  /* Count products per category */
  $cat_counts = [];
  foreach($products_list as $p){
    $c = $p['category'] ?? '';
    if($c !== '') $cat_counts[$c] = ($cat_counts[$c] ?? 0) + 1;
  }
  /* If filtering, re-count from all products */
  if($cat_filter || $search){
    $all_q2 = mysqli_query($conn,"SELECT category, COUNT(*) as cnt FROM products WHERE category IS NOT NULL AND category != '' GROUP BY category");
    $cat_counts = [];
    while($r2 = mysqli_fetch_assoc($all_q2)) $cat_counts[$r2['category']] = $r2['cnt'];
  }
  ?>
  <button class="cat-pill <?= (!$cat_filter && !$search) ? 'active' : '' ?>"
    onclick="filterCat('')">
    <span class="cat-emoji">🛒</span> All
    <span class="cat-count">(<?= array_sum($cat_counts) ?>)</span>
  </button>
  <?php foreach($all_categories as $cat): ?>
  <button class="cat-pill <?= ($cat_filter === $cat) ? 'active' : '' ?>"
    onclick="filterCat('<?= htmlspecialchars(addslashes($cat)) ?>')">
    <span class="cat-emoji"><?= getCatIcon($cat) ?></span>
    <?= htmlspecialchars($cat) ?>
    <span class="cat-count">(<?= $cat_counts[$cat] ?? 0 ?>)</span>
  </button>
  <?php endforeach; ?>
</div>

<!-- MAIN -->
<div class="page">
  <div class="section-title">
    <?php if($cat_filter): ?>
      <?= getCatIcon($cat_filter) ?> <span class="cat-active-label"><?= htmlspecialchars($cat_filter) ?></span>
    <?php elseif($search): ?>
      Results <span style="font-size:14px;color:var(--text-secondary);font-weight:400;">for "<?= htmlspecialchars($search) ?>"</span>
      <a href="products.php" style="font-size:12px;color:var(--danger);text-decoration:none;font-weight:600;background:var(--danger-light);padding:3px 10px;border-radius:20px;margin-left:4px;">✕ Clear</a>
    <?php else: ?>
      All Products
    <?php endif; ?>
  </div>

  <div class="products-grid" id="productsGrid">
    <?php if(empty($products_list)): ?>
    <div class="no-products" style="grid-column:1/-1">
      <div class="big">🔍</div>
      <div class="title">No products found<?= $search ? ' for "'.$search.'"' : ($cat_filter ? ' in "'.$cat_filter.'"' : '') ?></div>
      <a href="products.php" style="color:var(--accent);text-decoration:none;font-size:13px;">← Back to all products</a>
    </div>
    <?php else: ?>
    <?php foreach($products_list as $idx => $row):
      $pid   = $row['id'];
      $avg_r = $row['avg_r'];
      $cnt   = $row['cnt'];
      $cat   = $row['category'] ?? '';
    ?>
    <div class="product-card" onclick="openModal(<?= $pid ?>)" style="animation-delay:<?= $idx*0.045 ?>s">
      <div class="product-img-wrap">
        <img src="uploads/<?= htmlspecialchars($row['image']) ?>"
          onerror="this.src='https://via.placeholder.com/210x168/EEECE7/9B9890?text=No+Image'"
          alt="<?= htmlspecialchars($row['name']) ?>">
        <?php if($cat): ?>
        <div class="product-cat-tag"><?= getCatIcon($cat) ?> <?= htmlspecialchars($cat) ?></div>
        <?php endif; ?>
        <div class="quick-view-overlay"><span>👁 Quick View</span></div>
      </div>
      <div class="product-body">
        <div class="product-name"><?= htmlspecialchars($row['name']) ?></div>
        <div class="product-price">₱<?= number_format($row['price'],2) ?></div>
        <div class="stars">
          <?php for($i=1;$i<=5;$i++): ?>
            <span class="<?= $i<=$avg_r ? 'star-filled' : 'star-empty' ?>">★</span>
          <?php endfor; ?>
          <span class="rating-count"><?= $cnt ?> review<?= $cnt!=1?'s':'' ?></span>
        </div>
        <div class="card-actions" onclick="event.stopPropagation()">
          <form method="POST">
            <input type="hidden" name="product_id" value="<?= $pid ?>">
            <input type="hidden" name="quantity" value="1">
            <button name="add_to_cart" class="btn-card-cart">🛒 Cart</button>
          </form>
          <form method="POST">
            <input type="hidden" name="product_id" value="<?= $pid ?>">
            <button name="buy_now" class="btn-card-buy">⚡ Buy</button>
          </form>
        </div>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<!-- PRODUCT MODAL -->
<div class="modal-overlay" id="modalOverlay" onclick="handleOverlayClick(event)">
  <div class="modal" id="productModal">
    <button class="modal-close" onclick="closeModal()">✕</button>
    <div class="modal-img-side">
      <img id="modalImg" src="" alt="">
      <div class="modal-img-badge" id="modalStockBadge"></div>
    </div>
    <div class="modal-info-side">
      <div class="modal-cat-chip" id="modalCat"></div>
      <div class="modal-product-name" id="modalName"></div>
      <div class="modal-price" id="modalPrice"></div>
      <div class="modal-stars" id="modalStars"></div>
      <div class="modal-divider"></div>
      <div class="stock-info" id="modalStockInfo"></div>
      <div class="modal-qty-row">
        <span class="modal-qty-label">Quantity</span>
        <div class="qty-control">
          <button type="button" onclick="changeQty(-1)">−</button>
          <input type="number" id="modalQty" value="1" min="1" readonly>
          <button type="button" onclick="changeQty(1)">+</button>
        </div>
      </div>
      <div class="modal-btn-group">
        <form method="POST" id="modalCartForm">
          <input type="hidden" name="product_id" id="modalCartPid">
          <input type="hidden" name="quantity" id="modalCartQty" value="1">
          <button name="add_to_cart" class="modal-btn-cart">🛒 Add to Cart</button>
        </form>
        <form method="POST" id="modalBuyForm">
          <input type="hidden" name="product_id" id="modalBuyPid">
          <button name="buy_now" class="modal-btn-buy">⚡ Buy Now — <span id="modalBuyTotal"></span></button>
        </form>
      </div>
      <div class="modal-divider"></div>
      <div class="modal-reviews-section">
        <div class="modal-reviews-title">💬 Customer Reviews <span id="modalReviewCount" style="font-weight:400;color:var(--text-muted);font-size:12px;"></span></div>
        <div id="modalReviewsList"></div>
        <div class="modal-review-form">
          <div class="modal-review-form-title">Leave a Review</div>
          <form method="POST" id="modalReviewForm">
            <input type="hidden" name="product_id" id="modalReviewPid">
            <input type="hidden" name="rating" id="modalRatingInput" value="5">
            <div class="modal-star-select" id="starSelect">
              <?php for($s=1;$s<=5;$s++): ?>
              <label id="star-label-<?= $s ?>" onclick="setRating(<?= $s ?>)">★</label>
              <?php endfor; ?>
            </div>
            <textarea name="comment" rows="2" placeholder="Write your review..." required
              style="width:100%;background:var(--surface);border:1.5px solid var(--border);color:var(--text);border-radius:var(--radius);padding:9px 12px;font-size:13px;font-family:'Inter',sans-serif;outline:none;resize:none;transition:border-color .2s;margin-bottom:6px;"></textarea>
            <button name="submit_review" class="modal-submit-review">Submit Review ✓</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const PRODUCTS = <?= json_encode(array_values($products_list)) ?>;
const PRODUCTS_MAP = {};
PRODUCTS.forEach(p => PRODUCTS_MAP[p.id] = p);

let currentQty = 1, currentMax = 99, currentPrice = 0;

/* ── CATEGORY FILTER (URL nav) ── */
function filterCat(cat){
  const url = new URL(window.location.href);
  if(cat){ url.searchParams.set('cat', cat); } else { url.searchParams.delete('cat'); }
  url.searchParams.delete('search');
  window.location.href = url.toString();
}

/* ── MODAL ── */
function openModal(pid){
  const p = PRODUCTS_MAP[pid];
  if(!p) return;
  currentPrice = parseFloat(p.price);
  currentMax   = parseInt(p.stock) || 99;
  currentQty   = 1;

  document.getElementById('modalImg').src = 'uploads/' + p.image;
  document.getElementById('modalImg').onerror = function(){
    this.src='https://via.placeholder.com/380x420/EEECE7/9B9890?text=No+Image';
  };

  const catEl = document.getElementById('modalCat');
  if(p.category){ catEl.textContent = p.category; catEl.style.display='inline-block'; }
  else { catEl.style.display='none'; }

  document.getElementById('modalName').textContent = p.name;
  document.getElementById('modalPrice').textContent = '₱' + parseFloat(p.price).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});

  const avgR = parseFloat(p.avg_r) || 0;
  let starsHtml = '';
  for(let i=1;i<=5;i++) starsHtml += `<span class="star" style="color:${i<=Math.round(avgR)?'#F59E0B':'#D1D5DB'}">★</span>`;
  starsHtml += `<span class="rating-label">${avgR > 0 ? avgR.toFixed(1) : 'No ratings'} · ${p.cnt} review${p.cnt!=1?'s':''}</span>`;
  document.getElementById('modalStars').innerHTML = starsHtml;

  const stock = parseInt(p.stock);
  let dotClass, labelClass, stockText, badgeText;
  if(stock<=0){ dotClass='out';labelClass='out';stockText='Out of Stock';badgeText='❌ Out of Stock'; }
  else if(stock<=10){ dotClass='low';labelClass='low';stockText=`Only ${stock} left`;badgeText=`⚠️ Only ${stock} left`; }
  else { dotClass='in';labelClass='in';stockText=`${stock} in stock`;badgeText=`✓ In Stock`; }
  document.getElementById('modalStockInfo').innerHTML =
    `<span class="stock-dot ${dotClass}"></span><span class="stock-label ${labelClass}">${stockText}</span>`;
  document.getElementById('modalStockBadge').textContent = badgeText;

  document.getElementById('modalQty').value = 1;
  document.getElementById('modalCartPid').value  = pid;
  document.getElementById('modalBuyPid').value   = pid;
  document.getElementById('modalReviewPid').value = pid;
  updateBuyTotal();

  const reviewsEl = document.getElementById('modalReviewsList');
  if(p.reviews && p.reviews.length > 0){
    reviewsEl.innerHTML = p.reviews.map(rv => {
      const uname = rv.user_email ? rv.user_email.split('@')[0] : 'Customer';
      const date  = rv.created_at ? new Date(rv.created_at).toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'}) : '';
      let stars = '';
      for(let i=1;i<=5;i++) stars += `<span class="star" style="color:${i<=rv.rating?'#F59E0B':'#D1D5DB'}">★</span>`;
      return `<div class="modal-review-item">
        <div class="modal-review-header">
          <span class="modal-review-user">${escHtml(uname)}</span>
          <div class="modal-review-stars">${stars}</div>
          <span class="modal-review-date">${date}</span>
        </div>
        <div class="modal-review-text">${escHtml(rv.comment)}</div>
      </div>`;
    }).join('');
  } else {
    reviewsEl.innerHTML = '<div class="no-reviews-yet">No reviews yet — be the first!</div>';
  }
  document.getElementById('modalReviewCount').textContent = p.cnt > 0 ? `(${p.cnt})` : '';

  setRating(5);
  document.getElementById('modalOverlay').classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closeModal(){
  document.getElementById('modalOverlay').classList.remove('active');
  document.body.style.overflow = '';
}
function handleOverlayClick(e){
  if(e.target===document.getElementById('modalOverlay')) closeModal();
}
function changeQty(delta){
  currentQty = Math.max(1, Math.min(currentMax, currentQty + delta));
  document.getElementById('modalQty').value = currentQty;
  document.getElementById('modalCartQty').value = currentQty;
  updateBuyTotal();
}
function updateBuyTotal(){
  const total = (currentPrice * currentQty).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});
  document.getElementById('modalBuyTotal').textContent = '₱' + total;
}
function setRating(val){
  document.getElementById('modalRatingInput').value = val;
  for(let i=1;i<=5;i++) document.getElementById('star-label-'+i).style.color = i<=val ? '#F59E0B' : '#D1D5DB';
}
function escHtml(str){
  if(!str) return '';
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });

/* ── DROPDOWN ── */
function toggleDropdown(){
  const dd = document.getElementById('dropdown');
  dd.classList.toggle('show');
}
document.addEventListener('click', e => {
  const wrap = e.target.closest('.avatar-wrap');
  if(!wrap) document.getElementById('dropdown').classList.remove('show');
});

/* ── CHAT TOGGLE inside dropdown ── */
function toggleChat(){
  const panel = document.getElementById('chatPanel');
  const btn   = document.getElementById('chatToggle');
  panel.classList.toggle('open');
  btn.classList.toggle('open');
  if(panel.classList.contains('open')){
    const cm = document.getElementById('chatMessages');
    setTimeout(()=>{ cm.scrollTop = cm.scrollHeight; }, 50);
  }
}

/* chat requires message */
function validateChat(){
  const f = document.getElementById('chatInputField');
  if(!f.value.trim()){ f.focus(); return false; }
  return true;
}

/* auto-scroll chat */
window.addEventListener('load', ()=>{
  const cm = document.getElementById('chatMessages');
  if(cm) cm.scrollTop = cm.scrollHeight;
});

/* ═══ CAROUSEL ═══ */
(function(){
  const TOTAL = 4, INTERVAL = 3000, DURATION = 3000;
  let current=0, timer=null, progTimer=null, paused=false;
  const track    = document.getElementById('carouselTrack');
  const dots     = document.querySelectorAll('.carousel-dot');
  const progress = document.getElementById('carouselProgress');

  function updateSlide(index){
    track.style.transform = `translateX(-${index * 100}%)`;
    document.querySelectorAll('.carousel-slide').forEach((s,i)=>s.classList.toggle('active',i===index));
    dots.forEach((d,i)=>d.classList.toggle('active',i===index));
    current = index;
    restartProgress();
  }
  function restartProgress(){
    progress.style.transition='none';progress.style.width='0%';
    clearTimeout(progTimer);
    progTimer=setTimeout(()=>{
      progress.style.transition=`width ${DURATION}ms linear`;
      progress.style.width='100%';
    },30);
  }
  function next(){ updateSlide((current+1)%TOTAL); }
  function startAuto(){ clearInterval(timer); timer=setInterval(next,INTERVAL); }

  window.carouselMove = function(dir){ updateSlide((current+dir+TOTAL)%TOTAL); if(!paused) startAuto(); };
  window.goToSlide    = function(i){  updateSlide(i); if(!paused) startAuto(); };
  window.pauseCarousel = function(){
    paused=true; clearInterval(timer);
    const computed=getComputedStyle(progress).width;
    const total=progress.parentElement.offsetWidth;
    const pct=(parseFloat(computed)/total*100).toFixed(1);
    progress.style.transition='none'; progress.style.width=pct+'%';
  };
  window.resumeCarousel = function(){ paused=false; restartProgress(); startAuto(); };
  updateSlide(0); startAuto();
})();
</script>
</body>
</html>