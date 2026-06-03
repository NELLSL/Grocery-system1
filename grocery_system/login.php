<?php
session_start();
include "db.php";

if(isset($_POST['login'])){
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $query    = mysqli_query($conn,"SELECT * FROM users WHERE email='$email' AND password='$password'");
    $row      = mysqli_fetch_assoc($query);
    if($row){
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user']    = $row['id'];
        $_SESSION['role']    = $row['role'];
        if($row['role'] == "admin"){
            header("Location: admin_dashboard.php");
        } else {
            header("Location: products.php");
        }
        exit;
    } else {
        $error = "Invalid email or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>JOLY Grocery — Login</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#F8F9FC;
  --surface:#FFFFFF;
  --surface2:#F2F4F8;
  --border:#E2E6EF;
  --border-strong:#C8CFDF;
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
  --text:#111827;
  --text-secondary:#6B7280;
  --text-muted:#9CA3AF;
  --shadow-sm:0 1px 3px rgba(0,0,0,.08),0 1px 2px rgba(0,0,0,.05);
  --shadow:0 4px 16px rgba(0,0,0,.08),0 2px 6px rgba(0,0,0,.05);
  --radius:10px;
  --radius-lg:14px;
}

*{box-sizing:border-box;margin:0;padding:0;}

body{
  background:var(--bg);
  color:var(--text);
  font-family:'Inter',sans-serif;
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:14px;
}

.login-wrap{
  width:100%;max-width:400px;
  padding:24px;
  animation:fadeUp .4s ease both;
}

@keyframes fadeUp{
  from{opacity:0;transform:translateY(16px);}
  to{opacity:1;transform:translateY(0);}
}

.login-logo{
  text-align:center;
  margin-bottom:28px;
}
.login-logo .icon{
  display:inline-flex;
  align-items:center;justify-content:center;
  width:58px;height:58px;
  background:var(--accent);
  border-radius:16px;
  font-size:26px;
  margin-bottom:16px;
  box-shadow:0 4px 14px rgba(37,99,235,.3);
}
.login-logo h1{
  font-size:22px;font-weight:700;
  letter-spacing:-.4px;color:var(--text);
}
.login-logo h1 span{color:var(--accent);}
.login-logo p{color:var(--text-secondary);font-size:14px;margin-top:5px;}

.login-card{
  background:var(--surface);
  border:1.5px solid var(--border);
  border-radius:var(--radius-lg);
  padding:32px;
  box-shadow:var(--shadow);
}

.alert{
  padding:12px 15px;
  border-radius:var(--radius);
  font-size:13px;font-weight:500;
  margin-bottom:20px;
  display:flex;align-items:center;gap:9px;
}
.alert.error{
  background:var(--danger-light);
  border:1.5px solid var(--danger-border);
  color:var(--danger);
}
.alert.success{
  background:var(--success-light);
  border:1.5px solid var(--success-border);
  color:var(--success);
}

.field{margin-bottom:18px;}
.field label{
  display:block;
  font-size:12px;font-weight:600;
  color:var(--text-secondary);
  letter-spacing:.3px;
  margin-bottom:7px;
}
.field input{
  width:100%;
  background:var(--surface2);
  border:1.5px solid var(--border);
  color:var(--text);
  border-radius:var(--radius);
  padding:11px 14px;
  font-size:14px;
  font-family:'Inter',sans-serif;
  outline:none;
  transition:border-color .2s, background .2s, box-shadow .2s;
}
.field input:focus{
  border-color:var(--accent);
  background:var(--surface);
  box-shadow:0 0 0 3px var(--accent-ring);
}
.field input::placeholder{color:var(--text-muted);}

.btn-login{
  width:100%;
  background:var(--accent);
  color:white;
  border:none;
  border-radius:var(--radius);
  padding:13px;
  font-size:14px;font-weight:600;
  font-family:'Inter',sans-serif;
  cursor:pointer;
  margin-top:6px;
  transition:background .2s, transform .15s;
  letter-spacing:.1px;
}
.btn-login:hover{background:var(--accent-hover);transform:translateY(-1px);}
.btn-login:active{transform:translateY(0);}

.login-footer{
  text-align:center;
  margin-top:20px;
  font-size:13px;
  color:var(--text-muted);
}
.login-footer a{
  color:var(--accent);
  text-decoration:none;font-weight:600;
}
.login-footer a:hover{text-decoration:underline;}

.divider{
  height:1.5px;background:var(--border);
  margin:22px 0;border-radius:2px;
}
</style>
</head>
<body>

<div class="login-wrap">
  <div class="login-logo">
    <div class="icon">🛒</div>
    <h1><span>JOLY</span> Grocery</h1>
    <p>Sign in to your account</p>
  </div>

  <div class="login-card">
    <?php if(isset($_GET['registered'])): ?>
    <div class="alert success">✓ Account created! You can now sign in.</div>
    <?php endif; ?>

    <?php if(isset($error)): ?>
    <div class="alert error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="on">
      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" required
          value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
      </div>
      <div class="field" style="margin-bottom:22px;">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <button type="submit" name="login" class="btn-login">Sign In →</button>
    </form>
  </div>

  <div class="login-footer">
    Don't have an account? <a href="register.php">Create one</a>
  </div>
</div>

</body>
</html>