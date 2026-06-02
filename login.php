<?php
require_once __DIR__ . '/config/db.php';
if (!empty($_SESSION['user_id'])) { redirect('/dashboard.php'); }

$mode = $_GET['mode'] ?? 'login';
$error = $success = '';

if (isPost()) {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $email = sanitize($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $stmt  = db()->prepare("SELECT * FROM users WHERE email=? AND status='active' LIMIT 1");
        $stmt->execute([$email]); $user = $stmt->fetch();
        if ($user && password_verify($pass, $user['password_hash'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $redir = $_GET['redirect'] ?? '/dashboard.php';
            redirect($redir);
        } else {
            $error = 'Invalid email or password.';
        }
    }

    if ($action === 'register') {
        $name    = sanitize($_POST['reg_name'] ?? '');
        $email   = sanitize($_POST['reg_email'] ?? '');
        $phone   = sanitize($_POST['reg_phone'] ?? '');
        $pass    = $_POST['reg_password'] ?? '';
        $confirm = $_POST['reg_confirm'] ?? '';
        if (strlen($name) < 2)                               $error = 'Enter your full name.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))  $error = 'Enter a valid email.';
        elseif (strlen($pass) < 8)                           $error = 'Password must be at least 8 characters.';
        elseif ($pass !== $confirm)                          $error = 'Passwords do not match.';
        else {
            $exists = db()->prepare("SELECT id FROM users WHERE email=?");
            $exists->execute([$email]);
            if ($exists->fetch()) { $error = 'Email already registered. Please login.'; }
            else {
                db()->prepare("INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)")
                    ->execute([$name,$email,$phone,password_hash($pass,PASSWORD_BCRYPT)]);
                $uid = db()->lastInsertId();
                $_SESSION['user_id']=$uid; $_SESSION['user_name']=$name;
                redirect('/dashboard.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $mode==='register'?'Create Account':'Login' ?> | Wanderlust Travel</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<style>
.auth-page{min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#EFF6FF 0%,#F8FAFC 100%);padding:90px 24px 40px}
.auth-card{background:#fff;border:1px solid #E2E8F0;border-radius:20px;width:100%;max-width:440px;padding:2.5rem;box-shadow:0 8px 32px rgba(0,0,0,.08)}
.auth-logo{text-align:center;margin-bottom:1.5rem}
.auth-logo a{display:inline-flex;align-items:center;gap:8px;font-family:'Clash Display',sans-serif;font-size:1.3rem;font-weight:700;color:#0F172A;text-decoration:none}
.auth-card h1{font-family:'Clash Display',sans-serif;font-size:1.5rem;font-weight:700;text-align:center;margin-bottom:.35rem}
.auth-card .subtitle{text-align:center;color:#94A3B8;font-size:.875rem;margin-bottom:1.5rem}
.auth-tabs{display:flex;background:#F8FAFC;border-radius:10px;padding:4px;margin-bottom:1.5rem;border:1px solid #E2E8F0}
.auth-tab{flex:1;padding:9px;text-align:center;font-size:.875rem;font-weight:600;color:#94A3B8;border-radius:8px;text-decoration:none;transition:all .2s}
.auth-tab.active{background:#fff;color:#2563EB;box-shadow:0 1px 4px rgba(0,0,0,.08)}
.auth-field{margin-bottom:14px}
.auth-field label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94A3B8;margin-bottom:5px}
.auth-field input{width:100%;height:44px;border:1.5px solid #E2E8F0;border-radius:9px;padding:0 14px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.9rem;color:#0F172A;background:#F8FAFC}
.auth-field input:focus{outline:none;border-color:#2563EB;background:#fff}
.forgot{display:block;text-align:right;font-size:.78rem;color:#2563EB;text-decoration:none;margin-top:-8px;margin-bottom:1rem}
.btn-auth{width:100%;height:48px;background:#2563EB;color:#fff;border:none;border-radius:10px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.95rem;font-weight:700;cursor:pointer;margin-top:.5rem;transition:background .2s}
.btn-auth:hover{background:#1D4ED8}
.auth-divider{text-align:center;font-size:.78rem;color:#94A3B8;margin:1rem 0;position:relative}
.auth-divider::before,.auth-divider::after{content:'';position:absolute;top:50%;width:40%;height:1px;background:#E2E8F0}
.auth-divider::before{left:0}.auth-divider::after{right:0}
.btn-google{width:100%;height:44px;border:1.5px solid #E2E8F0;border-radius:10px;background:#fff;font-family:'Plus Jakarta Sans',sans-serif;font-size:.9rem;font-weight:600;color:#0F172A;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:10px;text-decoration:none;transition:border-color .2s}
.btn-google:hover{border-color:#2563EB}
.alert-err{background:#FEF2F2;border:1px solid #FCA5A5;color:#DC2626;border-radius:8px;padding:10px 14px;font-size:.85rem;margin-bottom:1rem}
.auth-switch{text-align:center;font-size:.85rem;color:#94A3B8;margin-top:1rem}
.auth-switch a{color:#2563EB;font-weight:600;text-decoration:none}
</style>
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <a href="/"><svg width="26" height="26" viewBox="0 0 28 28" fill="none"><circle cx="14" cy="14" r="14" fill="#2563EB"/><path d="M7 14c0-3.866 3.134-7 7-7s7 3.134 7 7" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="14" cy="19" r="1.5" fill="#fff"/></svg> Wanderlust</a>
    </div>
    <div class="auth-tabs">
      <a href="/login.php?mode=login" class="auth-tab <?= $mode==='login'?'active':'' ?>">Login</a>
      <a href="/login.php?mode=register" class="auth-tab <?= $mode==='register'?'active':'' ?>">Create Account</a>
    </div>
    <?php if ($error): ?><div class="alert-err">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>

    <?php if ($mode === 'register'): ?>
    <h1>Join Wanderlust</h1>
    <p class="subtitle">Create your account to manage bookings &amp; get exclusive deals</p>
    <form method="POST">
      <input type="hidden" name="action" value="register">
      <div class="auth-field"><label>Full Name</label><input type="text" name="reg_name" required placeholder="Your full name" value="<?= htmlspecialchars($_POST['reg_name']??'') ?>"></div>
      <div class="auth-field"><label>Email Address</label><input type="email" name="reg_email" required placeholder="you@email.com" value="<?= htmlspecialchars($_POST['reg_email']??'') ?>"></div>
      <div class="auth-field"><label>Mobile Number</label><input type="tel" name="reg_phone" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['reg_phone']??'') ?>"></div>
      <div class="auth-field"><label>Password</label><input type="password" name="reg_password" required placeholder="Min 8 characters"></div>
      <div class="auth-field"><label>Confirm Password</label><input type="password" name="reg_confirm" required placeholder="Repeat password"></div>
      <button type="submit" class="btn-auth">Create My Account</button>
    </form>
    <?php else: ?>
    <h1>Welcome Back</h1>
    <p class="subtitle">Login to manage your bookings and wishlist</p>
    <form method="POST">
      <input type="hidden" name="action" value="login">
      <div class="auth-field"><label>Email Address</label><input type="email" name="email" required placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email']??'') ?>"></div>
      <div class="auth-field"><label>Password</label><input type="password" name="password" required placeholder="Your password"></div>
      <a href="/forgot-password.php" class="forgot">Forgot password?</a>
      <button type="submit" class="btn-auth">Login to Account</button>
    </form>
    <div class="auth-divider">or continue with</div>
    <a href="/auth/google.php" class="btn-google">
      <svg width="18" height="18" viewBox="0 0 18 18"><path d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z" fill="#4285F4"/><path d="M9 18c2.43 0 4.467-.806 5.956-2.18l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 009 18z" fill="#34A853"/><path d="M3.964 10.71A5.41 5.41 0 013.682 9c0-.593.102-1.17.282-1.71V4.958H.957A8.996 8.996 0 000 9c0 1.452.348 2.827.957 4.042l3.007-2.332z" fill="#FBBC05"/><path d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 00.957 4.958L3.964 7.29C4.672 5.163 6.656 3.58 9 3.58z" fill="#EA4335"/></svg>
      Continue with Google
    </a>
    <?php endif; ?>
    <p class="auth-switch"><?= $mode==='register' ? 'Already have an account? <a href="/login.php">Login</a>' : 'New here? <a href="/login.php?mode=register">Create account</a>' ?></p>
  </div>
</div>
</body>
</html>
