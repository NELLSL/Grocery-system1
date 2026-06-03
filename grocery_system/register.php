<?php
session_start();
include "db.php";

if(isset($_POST['register'])){
    $name     = mysqli_real_escape_string($conn, $_POST['name']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $confirm  = mysqli_real_escape_string($conn, $_POST['confirm']);

    if($password != $confirm){
        $error = "Passwords do not match.";
    } elseif(strlen($password) < 6){
        $error = "Password must be at least 6 characters.";
    } else {
        $check = mysqli_query($conn,"SELECT id FROM users WHERE email='$email'");
        if(mysqli_num_rows($check) > 0){
            $error = "That email is already registered.";
        } else {
            mysqli_query($conn,"INSERT INTO users(name,email,password,role) VALUES('$name','$email','$password','user')");
            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Account — JOLY Grocery</title>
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
  --danger-border:#FECACA;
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

body{
  background:var(--bg);
  color:var(--text);
  font-family:'Inter',sans-serif;
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:14px;
  padding:24px;
}

.wrap{
  width:100%;max-width:420px;
  animation:fadeUp .4s ease both;
}
@keyframes fadeUp{
  from{opacity:0;transform:translateY(16px);}
  to{opacity:1;transform:translateY(0);}
}

.logo{text-align:center;margin-bottom:28px;}
.logo-icon{
  display:inline-flex;align-items:center;justify-content:center;
  width:58px;height:58px;border-radius:16px;
  background:var(--accent);font-size:26px;margin-bottom:14px;
  box-shadow:0 4px 14px rgba(37,99,235,.3);
}
.logo h1{font-size:22px;font-weight:700;letter-spacing:-.4px;color:var(--text);}
.logo h1 span{color:var(--accent);}
.logo p{color:var(--text-secondary);font-size:14px;margin-top:5px;}

.card{
  background:var(--surface);
  border:1.5px solid var(--border);
  border-radius:var(--radius-lg);
  padding:32px;
  box-shadow:var(--shadow);
}

/* Steps indicator */
.steps{
  display:flex;align-items:center;gap:6px;margin-bottom:26px;
}
.step{
  flex:1;height:4px;border-radius:2px;
  background:var(--border);transition:background .3s;
}
.step.done{background:var(--success);}
.step.active{background:var(--accent);}

/* Alert */
.alert{
  padding:12px 15px;border-radius:var(--radius);
  font-size:13px;font-weight:500;margin-bottom:20px;
  display:flex;align-items:center;gap:9px;
}
.alert.error{
  background:var(--danger-light);
  border:1.5px solid var(--danger-border);
  color:var(--danger);
}

/* Section divider */
.section-label{
  font-size:11px;font-weight:600;letter-spacing:.5px;
  color:var(--text-muted);text-transform:uppercase;
  display:flex;align-items:center;gap:10px;
  margin:6px 0 18px;
}
.section-label::before,.section-label::after{
  content:'';flex:1;height:1px;background:var(--border);
}

/* Fields */
.field{margin-bottom:16px;position:relative;}
.field label{
  display:block;font-size:12px;font-weight:600;
  color:var(--text-secondary);letter-spacing:.3px;
  margin-bottom:7px;
}
.field input{
  width:100%;
  background:var(--surface2);
  border:1.5px solid var(--border);
  color:var(--text);
  border-radius:var(--radius);
  padding:11px 42px 11px 14px;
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
.field input.valid{border-color:var(--success);}
.field input.invalid{border-color:var(--danger);}

/* Password strength */
.strength-wrap{margin-top:7px;display:none;}
.strength-bar{height:4px;border-radius:2px;background:var(--border);overflow:hidden;}
.strength-fill{height:100%;border-radius:2px;width:0;transition:width .35s, background .35s;}
.strength-label{font-size:11px;color:var(--text-muted);margin-top:5px;font-weight:500;}

/* Toggle password */
.toggle-pw{
  position:absolute;right:13px;bottom:12px;
  background:none;border:none;color:var(--text-muted);
  cursor:pointer;font-size:15px;padding:0;
  transition:color .2s;line-height:1;
}
.toggle-pw:hover{color:var(--text-secondary);}

/* Submit */
.btn-register{
  width:100%;
  background:var(--accent);color:white;border:none;
  border-radius:var(--radius);padding:13px;
  font-size:14px;font-weight:600;
  font-family:'Inter',sans-serif;
  cursor:pointer;margin-top:6px;
  transition:background .2s, transform .15s;
  letter-spacing:.1px;
}
.btn-register:hover{background:var(--accent-hover);transform:translateY(-1px);}
.btn-register:active{transform:translateY(0);}
.btn-register:disabled{opacity:.5;cursor:not-allowed;transform:none;}

.footer{text-align:center;margin-top:20px;font-size:13px;color:var(--text-muted);}
.footer a{color:var(--accent);text-decoration:none;font-weight:600;}
.footer a:hover{text-decoration:underline;}
</style>
</head>
<body>

<div class="wrap">

  <div class="logo">
    <div class="logo-icon">🛒</div>
    <h1><span>JOLY</span> Grocery</h1>
    <p>Create your account to start shopping</p>
  </div>

  <div class="card">

    <div class="steps">
      <div class="step active" id="s1"></div>
      <div class="step" id="s2"></div>
      <div class="step" id="s3"></div>
      <div class="step" id="s4"></div>
    </div>

    <?php if(isset($error)): ?>
    <div class="alert error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="regForm" novalidate>

      <div class="field">
        <label>Full Name</label>
        <input type="text" name="name" id="inp_name"
          placeholder="Juan dela Cruz" required
          value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
      </div>

      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" id="inp_email"
          placeholder="juan@example.com" required
          value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
      </div>

      <div class="section-label">Security</div>

      <div class="field">
        <label>Password</label>
        <input type="password" name="password" id="inp_pw"
          placeholder="At least 6 characters" required>
        <button type="button" class="toggle-pw" onclick="togglePw('inp_pw',this)">👁</button>
        <div class="strength-wrap" id="strengthWrap">
          <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
          <div class="strength-label" id="strengthLabel"></div>
        </div>
      </div>

      <div class="field" style="margin-bottom:22px;">
        <label>Confirm Password</label>
        <input type="password" name="confirm" id="inp_confirm"
          placeholder="Repeat your password" required>
        <button type="button" class="toggle-pw" onclick="togglePw('inp_confirm',this)">👁</button>
      </div>

      <button type="submit" name="register" class="btn-register" id="submitBtn">
        Create Account →
      </button>

    </form>
  </div>

  <div class="footer">
    Already have an account? <a href="login.php">Sign in</a>
  </div>

</div>

<script>
function togglePw(id, btn){
  const inp = document.getElementById(id);
  const show = inp.type === 'password';
  inp.type = show ? 'text' : 'password';
  btn.textContent = show ? '🙈' : '👁';
}

const pw       = document.getElementById('inp_pw');
const fill     = document.getElementById('strengthFill');
const label    = document.getElementById('strengthLabel');
const wrap     = document.getElementById('strengthWrap');
const confirm  = document.getElementById('inp_confirm');
const name_inp = document.getElementById('inp_name');
const email_inp= document.getElementById('inp_email');

pw.addEventListener('input', () => {
  const v = pw.value;
  wrap.style.display = v ? 'block' : 'none';
  let score = 0;
  if(v.length >= 6)           score++;
  if(v.length >= 10)          score++;
  if(/[A-Z]/.test(v))         score++;
  if(/[0-9]/.test(v))         score++;
  if(/[^A-Za-z0-9]/.test(v)) score++;

  const levels = [
    { pct:'20%', color:'#DC2626', text:'Very weak' },
    { pct:'40%', color:'#D97706', text:'Weak' },
    { pct:'60%', color:'#F59E0B', text:'Fair' },
    { pct:'80%', color:'#16A34A', text:'Strong' },
    { pct:'100%', color:'#15803D', text:'Very strong ✓' },
  ];
  const l = levels[Math.min(score, levels.length - 1)];
  fill.style.width      = l.pct;
  fill.style.background = l.color;
  label.textContent     = l.text;
  label.style.color     = l.color;

  checkMatch();
  updateSteps();
});

confirm.addEventListener('input', () => { checkMatch(); updateSteps(); });

function checkMatch(){
  if(!confirm.value){ confirm.className = ''; return; }
  if(pw.value === confirm.value){
    confirm.classList.add('valid'); confirm.classList.remove('invalid');
  } else {
    confirm.classList.add('invalid'); confirm.classList.remove('valid');
  }
}

[name_inp, email_inp].forEach(i => i.addEventListener('input', updateSteps));

function updateSteps(){
  const done = [
    name_inp.value.trim().length > 0,
    email_inp.value.includes('@'),
    pw.value.length >= 6,
    pw.value === confirm.value && confirm.value.length > 0
  ];
  const firstPending = done.indexOf(false);
  done.forEach((d, i) => {
    const el = document.getElementById('s' + (i + 1));
    if(d) el.className = 'step done';
    else if(i === firstPending) el.className = 'step active';
    else el.className = 'step';
  });
}

name_inp.addEventListener('blur', () => {
  name_inp.classList.toggle('valid', name_inp.value.trim().length > 0);
});
email_inp.addEventListener('blur', () => {
  const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email_inp.value);
  email_inp.classList.toggle('valid', ok);
  email_inp.classList.toggle('invalid', !ok && email_inp.value.length > 0);
});
</script>

</body>
</html>