<?php
require_once dirname(__DIR__) . '/config/db.php';
if (!empty($_SESSION['admin_id'])) { redirect('/admin/'); }
$error = '';
if (isPost()) {
    $email = sanitize($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $stmt  = db()->prepare("SELECT * FROM admin_users WHERE email=? AND status='active'");
    $stmt->execute([$email]); $admin = $stmt->fetch();
    if ($admin && password_verify($pass, $admin['password_hash'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];
        db()->prepare("UPDATE admin_users SET last_login=NOW() WHERE id=?")->execute([$admin['id']]);
        redirect('/admin/');
    } else {
        $error = 'Invalid credentials. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login | Wanderlust</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Plus Jakarta Sans',sans-serif;background:#0F172A;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.login-card{background:#1E293B;border:1px solid rgba(255,255,255,.08);border-radius:20px;width:100%;max-width:400px;padding:2.5rem}
.login-logo{text-align:center;margin-bottom:2rem}
.login-logo span{display:block;font-size:1.3rem;font-weight:700;color:#fff;margin-top:.5rem}
.login-logo small{font-size:.78rem;color:#475569}
.login-card h1{font-size:1.25rem;font-weight:700;color:#fff;text-align:center;margin-bottom:.25rem}
.login-card p{font-size:.85rem;color:#64748B;text-align:center;margin-bottom:1.5rem}
.lf{margin-bottom:14px}
.lf label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748B;margin-bottom:5px}
.lf input{width:100%;height:44px;border:1.5px solid rgba(255,255,255,.1);border-radius:9px;background:rgba(255,255,255,.06);color:#fff;font-family:'Plus Jakarta Sans',sans-serif;font-size:.9rem;padding:0 14px}
.lf input:focus{outline:none;border-color:#2563EB}
.lf input::placeholder{color:#475569}
.btn-login{width:100%;height:48px;background:#2563EB;color:#fff;border:none;border-radius:10px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.95rem;font-weight:700;cursor:pointer;margin-top:8px;transition:background .2s}
.btn-login:hover{background:#1D4ED8}
.err{background:rgba(220,38,38,.15);border:1px solid rgba(220,38,38,.3);color:#FCA5A5;border-radius:9px;padding:10px 14px;font-size:.85rem;margin-bottom:1rem;text-align:center}
.back-link{display:block;text-align:center;margin-top:1rem;font-size:.8rem;color:#475569;text-decoration:none}
.back-link:hover{color:#94A3B8}
</style>
</head>
<body>
<div class="login-card">
  <div class="login-logo">
    <svg width="40" height="40" viewBox="0 0 28 28" fill="none"><circle cx="14" cy="14" r="14" fill="#2563EB"/><path d="M7 14c0-3.866 3.134-7 7-7s7 3.134 7 7" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="14" cy="19" r="1.5" fill="#fff"/></svg>
    <span>Wanderlust Admin</span>
    <small>Travel Management Portal</small>
  </div>
  <?php if($error): ?><div class="err">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="POST">
    <div class="lf"><label>Email Address</label><input type="email" name="email" required placeholder="admin@wanderlust.in" value="<?= htmlspecialchars($_POST['email']??'') ?>" autofocus></div>
    <div class="lf"><label>Password</label><input type="password" name="password" required placeholder="Your password"></div>
    <button type="submit" class="btn-login">Login to Admin Panel</button>
  </form>
  <a href="/" class="back-link">← Back to website</a>
</div>
</body></html>
