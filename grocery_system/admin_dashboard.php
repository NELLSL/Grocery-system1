<?php
session_start();

/* ================= ADMIN LOGIN GATE ================= */
$admin_error = '';

// Handle logout
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: admin_dashboard.php"); exit;
}

// Handle login form
if(isset($_POST['admin_login'])){
    $u = trim($_POST['admin_user'] ?? '');
    $p = trim($_POST['admin_pass'] ?? '');
    if($u === 'Admin' && $p === 'Admin'){
        $_SESSION['admin_logged_in'] = true;
        header("Location: admin_dashboard.php"); exit;
    } else {
        $admin_error = 'Invalid username or password.';
    }
}

// Not logged in — show login screen and stop
if(empty($_SESSION['admin_logged_in'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login — JOLY Grocery</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{
  background:#F8F9FC;font-family:'Inter',sans-serif;
  min-height:100vh;display:flex;align-items:center;justify-content:center;
}
.login-wrap{
  background:#fff;border:1.5px solid #E2E6EF;border-radius:16px;
  padding:40px 36px;width:100%;max-width:380px;
  box-shadow:0 8px 32px rgba(0,0,0,.08);
}
.login-logo{
  display:flex;align-items:center;gap:10px;margin-bottom:28px;
  font-size:18px;font-weight:700;
}
.login-logo .icon{
  width:36px;height:36px;border-radius:9px;background:#2563EB;
  display:flex;align-items:center;justify-content:center;font-size:17px;
}
.login-logo .brand{color:#2563EB;}
.login-title{font-size:20px;font-weight:700;margin-bottom:4px;letter-spacing:-.3px;}
.login-sub{font-size:13px;color:#6B7280;margin-bottom:26px;}
.field{margin-bottom:16px;}
.field label{display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;letter-spacing:.1px;}
.field input{
  width:100%;background:#F2F4F8;border:1.5px solid #E2E6EF;
  border-radius:9px;padding:10px 14px;font-size:14px;outline:none;
  font-family:'Inter',sans-serif;color:#111827;
  transition:border-color .2s,box-shadow .2s;
}
.field input:focus{border-color:#2563EB;box-shadow:0 0 0 3px rgba(37,99,235,.13);background:#fff;}
.error{
  background:#FEF2F2;border:1.5px solid #FECACA;color:#DC2626;
  border-radius:9px;padding:10px 14px;font-size:13px;font-weight:500;
  margin-bottom:16px;display:flex;align-items:center;gap:8px;
}
.btn-login{
  width:100%;background:#2563EB;color:white;border:none;
  border-radius:9px;padding:12px;font-size:14px;font-weight:700;
  cursor:pointer;font-family:'Inter',sans-serif;
  transition:background .2s,transform .1s;letter-spacing:.1px;
}
.btn-login:hover{background:#1D4ED8;}
.btn-login:active{transform:scale(.99);}
.login-note{margin-top:20px;text-align:center;font-size:12px;color:#9CA3AF;}
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-logo">
    <div class="icon">🛒</div>
    <span><span class="brand">JOLY</span> Admin</span>
  </div>
  <div class="login-title">Admin Sign In</div>
  <div class="login-sub">Enter your credentials to access the dashboard.</div>

  <?php if($admin_error): ?>
  <div class="error">⚠️ <?= htmlspecialchars($admin_error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="field">
      <label>Username</label>
      <input type="text" name="admin_user" placeholder="Admin" autocomplete="off" required>
    </div>
    <div class="field">
      <label>Password</label>
      <input type="password" name="admin_pass" placeholder="••••••••" required>
    </div>
    <button type="submit" name="admin_login" class="btn-login">Sign In →</button>
  </form>
  <div class="login-note">Restricted access — authorized personnel only.</div>
</div>
</body>
</html>
<?php
exit;
endif;
// ── Logged in — continue ──

include "db.php";

/* ================= AUTO FIX ================= */
mysqli_query($conn,"ALTER TABLE user_messages 
ADD COLUMN IF NOT EXISTS reply TEXT NULL,
ADD COLUMN IF NOT EXISTS replied_at DATETIME NULL");

/* ================= NOTIFICATION TABLE ================= */
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS user_notifications (
id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT,
message TEXT,
is_read TINYINT DEFAULT 0,
created_at DATETIME
)");

/* ================= ADD PRODUCT ================= */
if(isset($_POST['add_product'])){
    $name  = mysqli_real_escape_string($conn,$_POST['name']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $image = $_FILES['image']['name'];
    $tmp   = $_FILES['image']['tmp_name'];
    if($image){
        if(!is_dir("uploads")) mkdir("uploads",0777,true);
        move_uploaded_file($tmp,"uploads/".$image);
    } else { $image = "default.png"; }
    mysqli_query($conn,"INSERT INTO products(name,price,stock,image) VALUES('$name','$price','$stock','$image')");
    header("Location: admin_dashboard.php?tab=products"); exit;
}

/* ================= DELETE PRODUCT ================= */
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM products WHERE id='$id'");
    header("Location: admin_dashboard.php?tab=products"); exit;
}

/* ================= EDIT PRODUCT ================= */
if(isset($_POST['edit_product'])){
    $id    = (int)$_POST['id'];
    $name  = mysqli_real_escape_string($conn,$_POST['name']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $image = $_FILES['image']['name'];
    $tmp   = $_FILES['image']['tmp_name'];
    if($image){
        move_uploaded_file($tmp,"uploads/".$image);
        mysqli_query($conn,"UPDATE products SET name='$name',price='$price',stock='$stock',image='$image' WHERE id='$id'");
    } else {
        mysqli_query($conn,"UPDATE products SET name='$name',price='$price',stock='$stock' WHERE id='$id'");
    }
    header("Location: admin_dashboard.php?tab=products"); exit;
}

/* ================= REPLY MESSAGE ================= */
if(isset($_POST['reply_message'])){
    $id    = (int)$_POST['message_id'];
    $reply = mysqli_real_escape_string($conn,$_POST['reply_text']);
    mysqli_query($conn,"UPDATE user_messages SET reply='$reply', replied_at=NOW() WHERE id='$id'");
    $user = mysqli_fetch_assoc(mysqli_query($conn,"SELECT user_id FROM user_messages WHERE id='$id'"));
    mysqli_query($conn,"INSERT INTO user_notifications(user_id,message,created_at) VALUES('{$user['user_id']}','Admin replied to your message',NOW())");
    header("Location: admin_dashboard.php?tab=messages"); exit;
}

/* ================= ACTIVE TAB ================= */
$active_tab = $_GET['tab'] ?? 'dashboard';
$allowed_tabs = ['dashboard','products','orders','users','messages'];
if(!in_array($active_tab, $allowed_tabs)) $active_tab = 'dashboard';

/* ================= ANALYTICS DATA ================= */
$product_count = mysqli_num_rows(mysqli_query($conn,"SELECT * FROM products"));
$order_count   = mysqli_num_rows(mysqli_query($conn,"SELECT * FROM orders"));
$user_count    = mysqli_num_rows(mysqli_query($conn,"SELECT * FROM users WHERE role='user'"));
$total_sales   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_price) AS total FROM orders"))['total'] ?? 0;

$monthly_sales_raw = mysqli_query($conn,"
    SELECT DATE_FORMAT(created_at,'%b') AS month, SUM(total_price) AS total
    FROM orders
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY MIN(created_at) ASC
");
$chart_labels = []; $chart_data = [];
while($row = mysqli_fetch_assoc($monthly_sales_raw)){
    $chart_labels[] = $row['month'];
    $chart_data[]   = (float)$row['total'];
}

$fast_moving = mysqli_query($conn,"
    SELECT p.name, COUNT(oi.product_id) AS sold
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    GROUP BY oi.product_id
    ORDER BY sold DESC
    LIMIT 5
");
if(!$fast_moving || mysqli_num_rows($fast_moving)==0){
    $fast_moving = mysqli_query($conn,"SELECT p.name, p.stock AS sold FROM products p ORDER BY p.stock ASC LIMIT 5");
    $fast_moving_label = "Lowest Stock";
} else {
    $fast_moving_label = "Top Selling";
}
$fm_names=[]; $fm_vals=[];
while($r=mysqli_fetch_assoc($fast_moving)){ $fm_names[]=$r['name']; $fm_vals[]=(int)$r['sold']; }

/* ================= TABLE DATA ================= */
$products = mysqli_query($conn,"SELECT * FROM products ORDER BY id DESC");
$orders   = mysqli_query($conn,"
    SELECT 
        o.id AS order_id,
        o.total_price,
        o.created_at AS order_date,
        u.email AS customer_email,
        p.name AS product_name,
        p.image AS product_image,
        oi.quantity,
        oi.price AS unit_price
    FROM orders o
    JOIN users u ON u.id = o.user_id
    JOIN order_items oi ON oi.order_id = o.id
    JOIN products p ON p.id = oi.product_id
    ORDER BY o.id DESC, oi.id ASC
");
$users    = mysqli_query($conn,"SELECT * FROM users ORDER BY id ASC");
$unread_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM user_messages WHERE reply IS NULL OR reply=''"))['c'] ?? 0;

/* ================= GROUP MESSAGES BY USER ================= */
$messages_raw = mysqli_query($conn,"
    SELECT um.*, u.email AS user_email 
    FROM user_messages um 
    LEFT JOIN users u ON u.id = um.user_id 
    ORDER BY um.user_id ASC, um.created_at ASC
");
$grouped_messages = [];
while($m = mysqli_fetch_assoc($messages_raw)){
    $uid = $m['user_id'] ?? 0;
    if(!isset($grouped_messages[$uid])){
        $grouped_messages[$uid] = [
            'email'      => $m['user_email'] ?? 'User #'.$uid,
            'messages'   => [],
            'latest_at'  => $m['created_at']
        ];
    }
    $grouped_messages[$uid]['messages'][] = $m;
    // track the most recent message time per user
    if($m['created_at'] > $grouped_messages[$uid]['latest_at']){
        $grouped_messages[$uid]['latest_at'] = $m['created_at'];
    }
}
// Sort groups: latest message first
uasort($grouped_messages, function($a, $b){
    return strcmp($b['latest_at'], $a['latest_at']);
});

/* ================= TAB PAGE TITLES ================= */
$tab_titles = [
    'dashboard' => 'Dashboard Overview',
    'products'  => 'Products',
    'orders'    => 'Orders',
    'users'     => 'Users',
    'messages'  => 'Messages',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $tab_titles[$active_tab] ?> — JOLY Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
  --danger-border:#FECACA;
  --warning:#D97706;
  --warning-light:#FFFBEB;
  --purple:#7C3AED;
  --purple-light:#F5F3FF;
  --purple-border:#DDD6FE;
  --text:#111827;
  --text-secondary:#6B7280;
  --text-muted:#9CA3AF;
  --shadow-sm:0 1px 3px rgba(0,0,0,.08),0 1px 2px rgba(0,0,0,.05);
  --shadow:0 4px 16px rgba(0,0,0,.08),0 2px 6px rgba(0,0,0,.05);
  --radius:10px;
  --radius-lg:14px;
  --sidebar-w:240px;
}

*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;font-size:14px;}

/* ── SIDEBAR ── */
.sidebar{
  position:fixed;top:0;left:0;width:var(--sidebar-w);height:100vh;
  background:var(--surface);border-right:1.5px solid var(--border);
  display:flex;flex-direction:column;z-index:200;
  transition:transform .3s cubic-bezier(.4,0,.2,1);
  box-shadow:var(--shadow-sm);
}
.sidebar-logo{
  padding:22px 20px 18px;border-bottom:1.5px solid var(--border);
  font-size:17px;font-weight:700;letter-spacing:-.3px;
  display:flex;align-items:center;gap:9px;
}
.sidebar-logo .logo-icon{
  width:30px;height:30px;border-radius:8px;
  background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:15px;
}
.sidebar-logo .brand{color:var(--accent);}
.sidebar nav{padding:14px 12px;flex:1;}
.sidebar nav a{
  display:flex;align-items:center;gap:10px;
  color:var(--text-secondary);text-decoration:none;
  padding:10px 12px;border-radius:var(--radius);margin-bottom:2px;
  font-size:13px;font-weight:500;transition:all .2s;
}
.sidebar nav a:hover{background:var(--surface2);color:var(--text);}
.sidebar nav a.active{background:var(--accent-light);color:var(--accent);font-weight:600;}
.sidebar nav a .icon{font-size:15px;width:20px;text-align:center;}
.nav-badge{
  margin-left:auto;background:var(--danger);color:white;
  font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;
}
.sidebar-footer{padding:14px;border-top:1.5px solid var(--border);}
.sidebar-footer a{
  display:flex;align-items:center;gap:10px;
  color:var(--danger);text-decoration:none;font-size:13px;font-weight:500;
  padding:10px 12px;border-radius:var(--radius);transition:background .2s;
}
.sidebar-footer a:hover{background:var(--danger-light);}

/* ── TOPBAR ── */
.topbar{
  position:fixed;top:0;left:var(--sidebar-w);right:0;height:62px;
  background:var(--surface);border-bottom:1.5px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;
  padding:0 28px;z-index:100;
  box-shadow:var(--shadow-sm);
}
.topbar h1{font-size:16px;font-weight:700;letter-spacing:-.3px;color:var(--text);}
.topbar-right{display:flex;align-items:center;gap:12px;}
.unread-pill{
  display:inline-flex;align-items:center;gap:6px;
  background:var(--danger-light);border:1.5px solid var(--danger-border);
  color:var(--danger);padding:6px 12px;border-radius:20px;font-size:12px;font-weight:600;
  text-decoration:none;
}
.unread-dot{width:7px;height:7px;border-radius:50%;background:var(--danger);animation:pulse 1.5s infinite;}
@keyframes pulse{0%,100%{opacity:1;}50%{opacity:.35;}}
.hamburger{display:none;background:none;border:none;color:var(--text);font-size:22px;cursor:pointer;padding:4px;}

/* ── MAIN ── */
.main{margin-left:var(--sidebar-w);padding-top:62px;min-height:100vh;}
.content{padding:28px;animation:fadeIn .22s ease;}
@keyframes fadeIn{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:translateY(0);}}

.page-title{font-size:22px;font-weight:700;margin-bottom:4px;letter-spacing:-.4px;}
.page-sub{color:var(--text-secondary);font-size:14px;margin-bottom:28px;}

/* ── STAT CARDS ── */
.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;}
.stat-card{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-lg);padding:20px;
  display:flex;flex-direction:column;gap:12px;
  transition:border-color .2s, transform .2s, box-shadow .2s;
  box-shadow:var(--shadow-sm);
}
.stat-card:hover{border-color:var(--accent);transform:translateY(-2px);box-shadow:var(--shadow);}
.stat-top{display:flex;justify-content:space-between;align-items:flex-start;}
.stat-icon{
  width:40px;height:40px;border-radius:10px;
  display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;
}
.stat-icon.blue{background:var(--accent-light);}
.stat-icon.yellow{background:var(--warning-light);}
.stat-icon.green{background:var(--success-light);}
.stat-icon.purple{background:var(--purple-light);}
.stat-label{font-size:12px;color:var(--text-muted);font-weight:500;margin-bottom:5px;letter-spacing:.1px;}
.stat-value{font-size:26px;font-weight:700;color:var(--text);letter-spacing:-1px;line-height:1;}
.stat-trend{font-size:12px;color:var(--text-muted);}

/* stat cards as links for tab switching */
.stat-card-link{text-decoration:none;color:inherit;display:block;}
.stat-card-link:hover .stat-card{border-color:var(--accent);transform:translateY(-2px);box-shadow:var(--shadow);}
.stat-card-link .stat-card{transition:border-color .2s, transform .2s, box-shadow .2s;}

/* ── CHARTS GRID ── */
.charts-grid{display:grid;grid-template-columns:2fr 1fr;gap:16px;margin-bottom:24px;}
.chart-card{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-lg);padding:22px;
  box-shadow:var(--shadow-sm);
}
.chart-card h3{font-size:14px;font-weight:700;margin-bottom:18px;color:var(--text);}
.chart-wrap{position:relative;height:220px;}

/* ── SECTION HEADER ── */
.section-header{
  display:flex;align-items:center;justify-content:space-between;
  margin-bottom:20px;
}
.section-header h2{font-size:18px;font-weight:700;letter-spacing:-.3px;}
.section-header span{font-size:12px;color:var(--text-muted);font-weight:500;}

/* ── CARD ── */
.card{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-lg);overflow:hidden;
  box-shadow:var(--shadow-sm);
}
.card-header{
  padding:15px 22px;border-bottom:1.5px solid var(--border);
  display:flex;align-items:center;gap:10px;
}
.card-header h3{font-size:14px;font-weight:700;color:var(--text);}

/* ── TABLE ── */
.tbl{width:100%;border-collapse:collapse;font-size:13px;}
.tbl th{
  background:var(--surface2);color:var(--text-muted);font-weight:600;
  font-size:11px;text-transform:uppercase;letter-spacing:.5px;
  padding:10px 14px;text-align:left;
}
.tbl th:first-child{border-radius:8px 0 0 8px;}
.tbl th:last-child{border-radius:0 8px 8px 0;}
.tbl td{padding:12px 14px;border-bottom:1.5px solid var(--border);vertical-align:middle;}
.tbl tr:last-child td{border-bottom:none;}
.tbl tr:hover td{background:var(--bg);}

.product-img{width:44px;height:44px;object-fit:cover;border-radius:9px;border:1.5px solid var(--border);background:var(--surface2);}
.tbl input[type=text],.tbl input[type=number]{
  background:var(--surface2);border:1.5px solid var(--border);color:var(--text);
  border-radius:8px;padding:7px 10px;font-size:13px;width:100%;outline:none;
  font-family:'Inter',sans-serif;transition:border-color .2s,box-shadow .2s;
}
.tbl input:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-ring);}
.tbl input[type=file]{color:var(--text-secondary);font-size:12px;background:none;border:none;}

/* ── USER AVATAR INITIALS ── */
.user-av{
  width:34px;height:34px;border-radius:50%;
  background:var(--accent);
  display:inline-flex;align-items:center;justify-content:center;
  font-weight:700;font-size:12px;color:white;flex-shrink:0;vertical-align:middle;
  margin-right:10px;
}
.user-av.admin-color{background:var(--purple);}

/* ── ROLE BADGE ── */
.role-badge{
  display:inline-block;font-size:11px;font-weight:600;
  padding:3px 10px;border-radius:20px;white-space:nowrap;
}
.role-badge.admin{background:var(--purple-light);color:var(--purple);border:1px solid var(--purple-border);}
.role-badge.user{background:var(--accent-light);color:var(--accent);border:1px solid #BFDBFE;}

/* ── BUTTONS ── */
.btn-sm{
  padding:7px 14px;border-radius:8px;font-size:12px;font-weight:600;
  cursor:pointer;border:none;font-family:'Inter',sans-serif;transition:all .2s;white-space:nowrap;
}
.btn-sm.accent{background:var(--accent);color:white;}
.btn-sm.accent:hover{background:var(--accent-hover);}
.btn-sm.danger{background:var(--danger-light);color:var(--danger);border:1.5px solid var(--danger-border);}
.btn-sm.danger:hover{background:#fecaca;}
.btn-sm.success{background:var(--success-light);color:var(--success);border:1.5px solid var(--success-border);}

/* ── ADD PRODUCT FORM ── */
.add-product-section{
  padding:18px 22px;border-top:1.5px solid var(--border);
  background:var(--surface2);
}
.add-product-label{
  font-size:11px;font-weight:700;color:var(--text-muted);
  text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px;
}
.add-product-form{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;}
.form-field label{font-size:11px;color:var(--text-secondary);font-weight:600;display:block;margin-bottom:5px;letter-spacing:.2px;}
.form-field input[type=text],.form-field input[type=number]{
  background:var(--surface);border:1.5px solid var(--border);color:var(--text);
  border-radius:8px;padding:8px 12px;font-size:13px;outline:none;
  font-family:'Inter',sans-serif;transition:border-color .2s,box-shadow .2s;
}
.form-field input:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-ring);}

/* ── MESSAGES ── */
.user-inbox{
  border:1.5px solid var(--border);border-radius:var(--radius-lg);
  overflow:hidden;margin-bottom:16px;
  transition:box-shadow .2s;
}
.user-inbox:last-child{margin-bottom:0;}
.user-inbox:hover{box-shadow:var(--shadow);}
.user-inbox-header{
  display:flex;align-items:center;gap:12px;
  padding:14px 18px;background:var(--surface2);
  border-bottom:1.5px solid var(--border);
  cursor:pointer;user-select:none;
  transition:background .15s;
}
.user-inbox-header:hover{background:#E9EBF0;}
.avatar{
  width:38px;height:38px;border-radius:50%;
  background:var(--accent);
  display:flex;align-items:center;justify-content:center;
  font-weight:700;font-size:13px;color:white;flex-shrink:0;
}
.avatar.admin-av{background:var(--text);}
.inbox-meta{flex:1;min-width:0;}
.inbox-meta strong{font-size:13px;font-weight:600;color:var(--text);display:block;}
.inbox-meta span{font-size:12px;color:var(--text-muted);margin-top:1px;display:block;}
.inbox-right{display:flex;align-items:center;gap:8px;flex-shrink:0;}
.inbox-count{
  font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;
  background:var(--accent-light);color:var(--accent);border:1px solid #BFDBFE;
}
.status-badge{font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;white-space:nowrap;}
.status-badge.replied{background:var(--success-light);color:var(--success);border:1px solid var(--success-border);}
.status-badge.pending{background:var(--warning-light);color:var(--warning);border:1px solid #FDE68A;}
.chevron{font-size:12px;color:var(--text-muted);margin-left:4px;transition:transform .25s;display:inline-block;}
.user-inbox.open .chevron{transform:rotate(180deg);}
.user-inbox-body{display:none;padding:18px;}
.user-inbox.open .user-inbox-body{display:block;}
.conversation-thread{display:flex;flex-direction:column;gap:14px;margin-bottom:16px;}
.msg-pair{background:var(--bg);border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:14px 16px;}
.bubble-wrap{display:flex;flex-direction:column;gap:10px;}
.bubble{display:flex;gap:10px;align-items:flex-start;}
.bubble.admin-bubble{flex-direction:row-reverse;}
.bubble-text{
  background:var(--surface);border:1.5px solid var(--border);
  padding:10px 14px;border-radius:12px;font-size:13px;line-height:1.55;
  max-width:75%;color:var(--text);
}
.bubble.admin-bubble .bubble-text{background:var(--accent-light);border-color:#BFDBFE;color:var(--accent-hover);}
.bubble-time{font-size:11px;color:var(--text-muted);margin-top:4px;}
.bubble.admin-bubble .bubble-time{text-align:right;}
.thread-divider{
  text-align:center;margin:6px 0;font-size:11px;color:var(--text-muted);
  display:flex;align-items:center;gap:8px;
}
.thread-divider::before,.thread-divider::after{content:'';flex:1;height:1px;background:var(--border);}
.reply-box{display:flex;gap:10px;align-items:center;padding-top:14px;border-top:1.5px solid var(--border);}
.reply-input{
  flex:1;background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text);border-radius:var(--radius);padding:10px 14px;
  font-size:13px;outline:none;transition:border-color .2s,box-shadow .2s;
  font-family:'Inter',sans-serif;
}
.reply-input:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-ring);}
.reply-input::placeholder{color:var(--text-muted);}
.btn-send{
  background:var(--accent);color:white;border:none;
  padding:10px 18px;border-radius:var(--radius);font-size:13px;font-weight:600;
  cursor:pointer;white-space:nowrap;transition:background .2s;font-family:'Inter',sans-serif;
}
.btn-send:hover{background:var(--accent-hover);}
.no-messages{text-align:center;padding:48px;color:var(--text-muted);}
.no-messages .big{font-size:40px;margin-bottom:10px;}

/* ── QUICK LINKS on Dashboard ── */
.quicklinks{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:6px;}
.ql{
  background:var(--surface);border:1.5px solid var(--border);
  border-radius:var(--radius-lg);padding:16px 18px;
  display:flex;align-items:center;gap:12px;
  text-decoration:none;color:var(--text);font-weight:600;font-size:13px;
  transition:border-color .2s,transform .2s,box-shadow .2s;
  box-shadow:var(--shadow-sm);
}
.ql:hover{border-color:var(--accent);transform:translateY(-2px);box-shadow:var(--shadow);color:var(--accent);}
.ql-icon{font-size:20px;}

/* ── RESPONSIVE ── */
@media(max-width:992px){
  .stat-grid{grid-template-columns:repeat(2,1fr);}
  .charts-grid{grid-template-columns:1fr;}
  .quicklinks{grid-template-columns:repeat(2,1fr);}
}
@media(max-width:768px){
  .sidebar{transform:translateX(-100%);}
  .sidebar.open{transform:none;}
  .main{margin-left:0;}
  .topbar{left:0;}
  .hamburger{display:block;}
}
@media(max-width:480px){
  .stat-grid{grid-template-columns:1fr;}
  .quicklinks{grid-template-columns:1fr 1fr;}
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🛒</div>
    <span><span class="brand">JOLY</span> Admin</span>
  </div>
  <nav>
    <a href="?tab=dashboard" class="<?= $active_tab==='dashboard'?'active':'' ?>">
      <span class="icon">📊</span> Dashboard
    </a>
    <a href="?tab=products" class="<?= $active_tab==='products'?'active':'' ?>">
      <span class="icon">📦</span> Products
    </a>
    <a href="?tab=orders" class="<?= $active_tab==='orders'?'active':'' ?>">
      <span class="icon">🛒</span> Orders
    </a>
    <a href="?tab=users" class="<?= $active_tab==='users'?'active':'' ?>">
      <span class="icon">👥</span> Users
    </a>
    <a href="?tab=messages" class="<?= $active_tab==='messages'?'active':'' ?>">
      <span class="icon">💬</span> Messages
      <?php if($unread_count>0): ?>
        <span class="nav-badge"><?= $unread_count ?></span>
      <?php endif; ?>
    </a>
  </nav>
  <div class="sidebar-footer">
    <a href="?logout=1" onclick="return confirm('Log out of admin panel?')"><span class="icon">🚪</span> Logout</a>
  </div>
</aside>

<!-- TOPBAR -->
<div class="topbar">
  <div style="display:flex;align-items:center;gap:14px;">
    <button class="hamburger" onclick="toggleSidebar()">☰</button>
    <h1><?= $tab_titles[$active_tab] ?></h1>
  </div>
  <div class="topbar-right">
    <?php if($unread_count>0): ?>
    <a href="?tab=messages" class="unread-pill">
      <span class="unread-dot"></span>
      <?= $unread_count ?> unread
    </a>
    <?php endif; ?>
  </div>
</div>

<!-- MAIN -->
<div class="main">
<div class="content">

<!-- ═══════════════════ DASHBOARD TAB ═══════════════════ -->
<?php if($active_tab === 'dashboard'): ?>

  <div class="page-title">Overview</div>
  <div class="page-sub">Welcome back, Admin — here's what's happening today.</div>

  <!-- STAT CARDS -->
  <div class="stat-grid">
    <a href="?tab=products" class="stat-card-link">
      <div class="stat-card">
        <div class="stat-top">
          <div>
            <div class="stat-label">Total Products</div>
            <div class="stat-value"><?= $product_count ?></div>
          </div>
          <div class="stat-icon blue">📦</div>
        </div>
        <div class="stat-trend">In catalogue</div>
      </div>
    </a>
    <a href="?tab=orders" class="stat-card-link">
      <div class="stat-card">
        <div class="stat-top">
          <div>
            <div class="stat-label">Total Orders</div>
            <div class="stat-value"><?= $order_count ?></div>
          </div>
          <div class="stat-icon yellow">🛒</div>
        </div>
        <div class="stat-trend">All time</div>
      </div>
    </a>
    <a href="?tab=users" class="stat-card-link">
      <div class="stat-card">
        <div class="stat-top">
          <div>
            <div class="stat-label">Customers</div>
            <div class="stat-value"><?= $user_count ?></div>
          </div>
          <div class="stat-icon green">👤</div>
        </div>
        <div class="stat-trend">Registered users</div>
      </div>
    </a>
    <div class="stat-card">
      <div class="stat-top">
        <div>
          <div class="stat-label">Total Revenue</div>
          <div class="stat-value" style="font-size:20px;">₱<?= number_format($total_sales,2) ?></div>
        </div>
        <div class="stat-icon purple">💰</div>
      </div>
      <div class="stat-trend">Lifetime sales</div>
    </div>
  </div>

  <!-- CHARTS -->
  <div class="charts-grid">
    <div class="chart-card">
      <h3>Monthly Sales Revenue</h3>
      <div class="chart-wrap"><canvas id="salesChart"></canvas></div>
    </div>
    <div class="chart-card">
      <h3><?= $fast_moving_label ?></h3>
      <div class="chart-wrap"><canvas id="fastChart"></canvas></div>
    </div>
  </div>

  <!-- QUICK LINKS -->
  <div style="margin-bottom:8px;font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;">Quick Access</div>
  <div class="quicklinks">
    <a href="?tab=products" class="ql"><span class="ql-icon">📦</span> Manage Products</a>
    <a href="?tab=orders" class="ql"><span class="ql-icon">🛒</span> View Orders</a>
    <a href="?tab=users" class="ql"><span class="ql-icon">👥</span> All Users</a>
    <a href="?tab=messages" class="ql">
      <span class="ql-icon">💬</span> Messages
      <?php if($unread_count > 0): ?>
        &nbsp;<span style="background:var(--danger);color:white;font-size:10px;padding:2px 7px;border-radius:20px;"><?= $unread_count ?></span>
      <?php endif; ?>
    </a>
  </div>

  <script>
  const salesCtx = document.getElementById('salesChart').getContext('2d');
  new Chart(salesCtx,{
    type:'line',
    data:{
      labels: <?= json_encode($chart_labels ?: ['No data']) ?>,
      datasets:[{
        label:'Revenue (₱)',
        data: <?= json_encode($chart_data ?: [0]) ?>,
        borderColor:'#2563EB',
        backgroundColor:'rgba(37,99,235,0.07)',
        borderWidth:2.5,
        pointBackgroundColor:'#2563EB',
        pointBorderColor:'#fff',
        pointBorderWidth:2,
        pointRadius:5,
        pointHoverRadius:7,
        tension:.4,
        fill:true
      }]
    },
    options:{
      responsive:true, maintainAspectRatio:false,
      plugins:{
        legend:{display:false},
        tooltip:{
          backgroundColor:'#fff',borderColor:'#E2E6EF',borderWidth:1.5,
          titleColor:'#111827',bodyColor:'#6B7280',padding:10,
          callbacks:{ label: ctx => ' ₱'+ctx.parsed.y.toLocaleString() }
        }
      },
      scales:{
        x:{ grid:{color:'#F2F4F8'}, ticks:{color:'#9CA3AF',font:{size:12}} },
        y:{ grid:{color:'#F2F4F8'}, ticks:{color:'#9CA3AF',font:{size:12},
            callback: v => '₱'+v.toLocaleString() }, beginAtZero:true }
      }
    }
  });
  const fmCtx = document.getElementById('fastChart').getContext('2d');
  new Chart(fmCtx,{
    type:'bar',
    data:{
      labels: <?= json_encode($fm_names ?: ['No data']) ?>,
      datasets:[{
        label:'Units',
        data: <?= json_encode($fm_vals ?: [0]) ?>,
        backgroundColor:['#2563EB','#7C3AED','#16A34A','#D97706','#DC2626'],
        borderRadius:7,
        borderSkipped:false,
      }]
    },
    options:{
      indexAxis:'y',
      responsive:true, maintainAspectRatio:false,
      plugins:{legend:{display:false},
        tooltip:{backgroundColor:'#fff',borderColor:'#E2E6EF',borderWidth:1.5,titleColor:'#111827',bodyColor:'#6B7280',padding:10}
      },
      scales:{
        x:{ grid:{color:'#F2F4F8'}, ticks:{color:'#9CA3AF',font:{size:12}}, beginAtZero:true },
        y:{ grid:{display:false}, ticks:{color:'#374151',font:{size:12}} }
      }
    }
  });
  </script>

<!-- ═══════════════════ PRODUCTS TAB ═══════════════════ -->
<?php elseif($active_tab === 'products'): ?>

  <div class="page-title">📦 Products</div>
  <div class="page-sub">Manage your product catalogue — edit, add, or remove items.</div>

  <div class="card">
    <div style="overflow-x:auto;">
    <table class="tbl" style="margin:0;">
      <thead>
        <tr>
          <th style="padding-left:22px;">Image</th>
          <th>Name</th><th>Price (₱)</th><th>Stock</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php while($p=mysqli_fetch_assoc($products)): ?>
      <tr>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <td style="padding-left:22px;">
            <img src="uploads/<?= htmlspecialchars($p['image']) ?>" class="product-img"
              onerror="this.src='https://via.placeholder.com/44x44/F2F4F8/9CA3AF?text=?'">
          </td>
          <td><input type="text" name="name" value="<?= htmlspecialchars($p['name']) ?>"></td>
          <td><input type="number" step="0.01" name="price" value="<?= $p['price'] ?>" style="width:110px;"></td>
          <td><input type="number" name="stock" value="<?= $p['stock'] ?>" style="width:84px;"></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
              <input type="file" name="image" accept="image/*">
              <button name="edit_product" class="btn-sm accent">Save</button>
              <a href="?tab=products&delete=<?= $p['id'] ?>" class="btn-sm danger" style="text-decoration:none;"
                onclick="return confirm('Delete this product?')">Delete</a>
            </div>
          </td>
        </form>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    </div>
    <div class="add-product-section">
      <div class="add-product-label">+ Add New Product</div>
      <form method="POST" enctype="multipart/form-data" class="add-product-form">
        <div class="form-field">
          <label>Name</label>
          <input type="text" name="name" placeholder="Product name" required style="width:180px;">
        </div>
        <div class="form-field">
          <label>Price (₱)</label>
          <input type="number" step="0.01" name="price" placeholder="0.00" required style="width:120px;">
        </div>
        <div class="form-field">
          <label>Stock</label>
          <input type="number" name="stock" placeholder="0" required style="width:90px;">
        </div>
        <div class="form-field">
          <label>Image</label>
          <input type="file" name="image" accept="image/*" style="color:var(--text-secondary);font-size:13px;">
        </div>
        <button name="add_product" class="btn-sm accent" style="padding:9px 20px;">Add Product</button>
      </form>
    </div>
  </div>

<!-- ═══════════════════ ORDERS TAB ═══════════════════ -->
<?php elseif($active_tab === 'orders'): ?>

  <div class="page-title">🛒 Orders</div>
  <div class="page-sub">All customer orders — <?= $order_count ?> total order<?= $order_count != 1 ? 's' : '' ?>.</div>

  <?php
  // Group order items by order_id
  $orders_grouped = [];
  while($row = mysqli_fetch_assoc($orders)){
    $oid = $row['order_id'];
    if(!isset($orders_grouped[$oid])){
      $orders_grouped[$oid] = [
        'order_id'       => $oid,
        'customer_email' => $row['customer_email'],
        'total_price'    => $row['total_price'],
        'order_date'     => $row['order_date'],
        'items'          => []
      ];
    }
    $orders_grouped[$oid]['items'][] = [
      'product_name'  => $row['product_name'],
      'product_image' => $row['product_image'],
      'quantity'      => $row['quantity'],
      'unit_price'    => $row['unit_price'],
    ];
  }
  ?>

  <?php if(empty($orders_grouped)): ?>
    <div class="card">
      <div style="text-align:center;padding:56px;color:var(--text-muted);">
        <div style="font-size:40px;margin-bottom:10px;">🛒</div>
        <div>No orders yet.</div>
      </div>
    </div>
  <?php else: ?>

  <?php $ord_num = count($orders_grouped); foreach($orders_grouped as $oid => $order): ?>
  <div class="card" style="margin-bottom:16px;">
    <!-- Order Header -->
    <div style="padding:14px 22px;background:var(--surface2);border-bottom:1.5px solid var(--border);
                display:flex;align-items:center;flex-wrap:wrap;gap:10px;">
      <div style="font-weight:700;font-size:13px;color:var(--text);">Order #<?= $oid ?></div>
      <div style="font-size:12px;color:var(--text-muted);">
        <?= $order['order_date'] ? date('M j, Y · g:i A', strtotime($order['order_date'])) : '' ?>
      </div>
      <div style="margin-left:auto;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <span style="font-size:12px;color:var(--text-secondary);">
          👤 <?= htmlspecialchars($order['customer_email']) ?>
        </span>
        <span style="background:var(--accent-light);color:var(--accent);border:1px solid #BFDBFE;
                     font-size:12px;font-weight:700;padding:3px 12px;border-radius:20px;">
          ₱<?= number_format($order['total_price'],2) ?>
        </span>
      </div>
    </div>
    <!-- Order Items -->
    <div style="overflow-x:auto;">
    <table class="tbl">
      <thead>
        <tr>
          <th style="padding-left:22px;">Product</th>
          <th>Name</th>
          <th>Unit Price</th>
          <th>Qty</th>
          <th>Subtotal</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($order['items'] as $item): ?>
      <tr>
        <td style="padding-left:22px;">
          <img src="uploads/<?= htmlspecialchars($item['product_image']) ?>" class="product-img"
            onerror="this.src='https://via.placeholder.com/44x44/F2F4F8/9CA3AF?text=?'">
        </td>
        <td style="font-weight:600;color:var(--text);"><?= htmlspecialchars($item['product_name']) ?></td>
        <td style="color:var(--text-secondary);">₱<?= number_format($item['unit_price'],2) ?></td>
        <td>
          <span style="background:var(--surface2);border:1.5px solid var(--border);
                       padding:3px 12px;border-radius:20px;font-weight:700;font-size:13px;">
            x<?= (int)$item['quantity'] ?>
          </span>
        </td>
        <td style="font-weight:700;color:var(--accent);">
          ₱<?= number_format($item['unit_price'] * $item['quantity'], 2) ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php endforeach; ?>

  <?php endif; ?>

<!-- ═══════════════════ USERS TAB ═══════════════════ -->
<?php elseif($active_tab === 'users'): ?>

  <div class="page-title">👥 Registered Users</div>
  <div class="page-sub"><?= $user_count ?> customer<?= $user_count != 1 ? 's' : '' ?> registered on the platform.</div>

  <div class="card">
    <div style="overflow-x:auto;">
    <table class="tbl">
      <thead>
        <tr>
          <th style="padding-left:22px;">#</th>
          <th>User</th>
          <th>Email</th>
          <th>Role</th>
          <th>Date Registered</th>
        </tr>
      </thead>
      <tbody>
      <?php
      $u_i = 1;
      while($u = mysqli_fetch_assoc($users)):
        $u_initial = strtoupper(substr($u['email'], 0, 1));
        $is_admin  = strtolower($u['role'] ?? '') === 'admin';
      ?>
      <tr>
        <td style="padding-left:22px;color:var(--text-muted);font-weight:500;"><?= $u_i++ ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:10px;">
            <div class="user-av <?= $is_admin ? 'admin-color' : '' ?>"><?= $u_initial ?></div>
            <span style="font-weight:600;color:var(--text);">
              <?= htmlspecialchars(isset($u['name']) && $u['name'] ? $u['name'] : explode('@',$u['email'])[0]) ?>
            </span>
          </div>
        </td>
        <td style="color:var(--text-secondary);"><?= htmlspecialchars($u['email']) ?></td>
        <td>
          <span class="role-badge <?= $is_admin ? 'admin' : 'user' ?>">
            <?= $is_admin ? '⚙️ Admin' : '👤 Customer' ?>
          </span>
        </td>
        <td style="color:var(--text-muted);">
          <?= isset($u['created_at']) && $u['created_at']
              ? date('M j, Y', strtotime($u['created_at']))
              : '<span style="color:var(--border);">—</span>' ?>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    </div>
  </div>

<!-- ═══════════════════ MESSAGES TAB ═══════════════════ -->
<?php elseif($active_tab === 'messages'): ?>

  <div class="page-title">💬 Customer Messages</div>
  <div class="page-sub">
    Reply to customer inquiries.
    <?php if($unread_count > 0): ?>
      <span style="color:var(--warning);font-weight:600;"><?= $unread_count ?> message<?= $unread_count != 1 ? 's' : '' ?> waiting for reply.</span>
    <?php else: ?>
      <span style="color:var(--success);font-weight:600;">All messages have been replied to.</span>
    <?php endif; ?>
  </div>

  <?php if(empty($grouped_messages)): ?>
    <div class="card">
      <div class="no-messages">
        <div class="big">💬</div>
        <div>No messages yet.</div>
      </div>
    </div>
  <?php else: ?>
    <?php foreach($grouped_messages as $uid => $inbox):
      $email    = $inbox['email'];
      $msgs     = $inbox['messages'];
      $initials = strtoupper(substr($email, 0, 1));
      $total    = count($msgs);
      $pending  = 0;
      $last_msg = end($msgs);
      foreach($msgs as $mm){ if(empty($mm['reply'])) $pending++; }
      $last_time     = $last_msg['replied_at'] ?? $last_msg['created_at'];
      $last_time_str = $last_time ? date('M j, Y g:i A', strtotime($last_time)) : '';
      $is_open       = '';  // always closed on load
    ?>
    <div class="user-inbox <?= $is_open ?>" id="inbox-<?= $uid ?>">
      <div class="user-inbox-header" onclick="toggleInbox('inbox-<?= $uid ?>')">
        <div class="avatar"><?= $initials ?></div>
        <div class="inbox-meta">
          <strong><?= htmlspecialchars($email) ?></strong>
          <span>Last activity: <?= $last_time_str ?></span>
        </div>
        <div class="inbox-right">
          <span class="inbox-count"><?= $total ?> msg<?= $total > 1 ? 's' : '' ?></span>
          <?php if($pending > 0): ?>
            <span class="status-badge pending"><?= $pending ?> pending</span>
          <?php else: ?>
            <span class="status-badge replied">✓ All replied</span>
          <?php endif; ?>
          <span class="chevron">▼</span>
        </div>
      </div>
      <div class="user-inbox-body">
        <div class="conversation-thread">
        <?php foreach($msgs as $idx => $m):
          $is_replied = !empty($m['reply']);
        ?>
          <?php if($idx > 0): ?>
            <div class="thread-divider">
              <?= date('M j, Y', strtotime($m['created_at'])) ?>
            </div>
          <?php endif; ?>
          <div class="msg-pair">
            <div class="bubble-wrap">
              <div class="bubble">
                <div class="avatar" style="width:30px;height:30px;font-size:12px;"><?= $initials ?></div>
                <div>
                  <div class="bubble-text"><?= htmlspecialchars($m['message']) ?></div>
                  <div class="bubble-time">
                    <?= $m['created_at'] ? date('M j · g:i A', strtotime($m['created_at'])) : '' ?>
                  </div>
                </div>
              </div>
              <?php if($is_replied): ?>
              <div class="bubble admin-bubble">
                <div class="avatar admin-av" style="width:30px;height:30px;font-size:12px;">A</div>
                <div>
                  <div class="bubble-text"><?= htmlspecialchars($m['reply']) ?></div>
                  <div class="bubble-time">
                    <?= $m['replied_at'] ? date('M j · g:i A', strtotime($m['replied_at'])) : '' ?>
                  </div>
                </div>
              </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
        <form method="POST" class="reply-box">
          <input type="hidden" name="message_id" value="<?= $last_msg['id'] ?>">
          <input type="text" name="reply_text" class="reply-input"
            placeholder="Reply to <?= htmlspecialchars($email) ?>..." required>
          <button name="reply_message" class="btn-send">Send ↑</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

<?php endif; ?>

</div>
</div>

<script>
function toggleSidebar(){
  document.getElementById('sidebar').classList.toggle('open');
}
function toggleInbox(id){
  document.getElementById(id).classList.toggle('open');
}
</script>
</body>
</html>