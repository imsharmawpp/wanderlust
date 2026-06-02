<?php
require_once __DIR__ . '/config/db.php';
$msg = $err = '';

if (isPost()) {
    $email = sanitize($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid email address.';
    } else {
        $user = db()->prepare("SELECT id,name FROM users WHERE email=? AND status='active'");
        $user->execute([$email]); $user = $user->fetch();
        if ($user) {
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            db()->prepare("UPDATE users SET reset_token=?,reset_expires=? WHERE id=?")->execute([$token,$expires,$user['id']]);
            $reset_link = SITE_URL . "/reset-password.php?token=$token";
            $subject = "Reset Your Password - " . SITE_NAME;
            $body = "Hi {$user['name']},\n\nClick the link below to reset your password:\n$reset_link\n\nThis link expires in 1 hour.\n\nIf you did not request this, ignore this email.\n\nRegards,\n" . SITE_NAME;
            @mail($email, $subject, $body, "From: " . SITE_NAME . " <noreply@wanderlust.in>");
        }
        // Always show same message to prevent email enumeration
        $msg = 'If that email is registered, you will receive a password reset link shortly.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Forgot Password | Wanderlust</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<style>
.fp-page{min-height:100vh;display:flex;align-items:center;justify-content:center;background:#F8FAFC;padding:90px 24px 40px}
.fp-card{background:#fff;border:1px solid #E2E8F0;border-radius:20px;width:100%;max-width:420px;padding:2.5rem;box-shadow:0 8px 32px rgba(0,0,0,.08)}
.fp-card h1{font-family:'Clash Display',sans-serif;font-size:1.5rem;font-weight:700;margin-bottom:.35rem;text-align:center}
.fp-card p.sub{text-align:center;color:#94A3B8;font-size:.875rem;margin-bottom:1.5rem}
.fp-field{margin-bottom:1rem}
.fp-field label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94A3B8;margin-bottom:5px}
.fp-field input{width:100%;height:44px;border:1.5px solid #E2E8F0;border-radius:9px;padding:0 14px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.9rem;color:#0F172A}
.fp-field input:focus{outline:none;border-color:#2563EB}
.btn-reset{width:100%;height:48px;background:#2563EB;color:#fff;border:none;border-radius:10px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.95rem;font-weight:700;cursor:pointer;transition:background .2s}
.btn-reset:hover{background:#1D4ED8}
.success-msg{background:#F0FDF4;border:1px solid #86EFAC;color:#16A34A;border-radius:9px;padding:12px 14px;margin-bottom:1rem;font-size:.875rem;text-align:center}
.err-msg{background:#FEF2F2;border:1px solid #FCA5A5;color:#DC2626;border-radius:9px;padding:10px 14px;margin-bottom:1rem;font-size:.85rem}
.back-links{text-align:center;margin-top:1rem;font-size:.85rem;color:#94A3B8}
.back-links a{color:#2563EB;font-weight:600;text-decoration:none}
</style>
</head>
<body>
<div class="fp-page">
  <div class="fp-card">
    <div style="text-align:center;margin-bottom:1.5rem">
      <a href="/" style="text-decoration:none">
        <svg width="36" height="36" viewBox="0 0 28 28" fill="none"><circle cx="14" cy="14" r="14" fill="#2563EB"/><path d="M7 14c0-3.866 3.134-7 7-7s7 3.134 7 7" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="14" cy="19" r="1.5" fill="#fff"/></svg>
      </a>
    </div>
    <h1>Forgot Password?</h1>
    <p class="sub">Enter your email and we'll send you a reset link</p>
    <?php if ($err): ?><div class="err-msg">⚠️ <?= htmlspecialchars($err) ?></div><?php endif; ?>
    <?php if ($msg): ?><div class="success-msg">✅ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if (!$msg): ?>
    <form method="POST">
      <div class="fp-field"><label>Email Address</label><input type="email" name="email" required placeholder="you@email.com" autofocus></div>
      <button type="submit" class="btn-reset">Send Reset Link</button>
    </form>
    <?php endif; ?>
    <div class="back-links">
      <a href="/login.php">← Back to Login</a>
    </div>
  </div>
</div>
</body></html>
