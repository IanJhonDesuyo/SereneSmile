<?php
require __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identity = post_string('identity', 190); $password = (string)($_POST['password'] ?? '');
    if ($identity === '' || $password === '') $error = 'Enter your username or email and password.';
    else {
        $stmt = $pdo->prepare('SELECT id,full_name,password_hash FROM admins WHERE (username=? OR email=?) AND is_active=1 LIMIT 1');
        $stmt->execute([$identity, strtolower($identity)]); $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true); $_SESSION['admin_id']=(int)$admin['id']; $_SESSION['admin_name']=$admin['full_name']; $_SESSION['last_seen']=time();
            $pdo->prepare('UPDATE admins SET last_login_at=NOW() WHERE id=?')->execute([$admin['id']]); audit($pdo,'admin.login','admin',(int)$admin['id']); redirect('index.php');
        }
        usleep(350000); $error = 'The username/email or password is incorrect.';
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · Serene Smile</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?=e(url('assets/app.css?v=29'))?>"></head>
<body class="auth-page<?= $error ? ' auth-invalid' : '' ?>"><main class="auth-shell"><section class="auth-welcome"><a class="auth-brand" href="<?=e(url('index.php'))?>"><img src="<?=e(url('assets/serene-mark.svg'))?>" alt=""><span>serene<strong>smile</strong><small>Dental Studio</small></span></a><div class="auth-message"><h1>Care begins<br>with calm.</h1><span>A thoughtful space for the people who care for every smile.</span></div><div class="auth-bottom">Nasugbu, Batangas </div></section><section class="auth-panel"><a class="auth-back" href="<?=e(url('index.php'))?>">← Back to home</a><div class="auth-form"><p class="auth-label">Clinic team</p><h2>Welcome back.</h2><p class="auth-intro">Sign in to your administrator account.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php elseif(isset($_GET['expired'])):?><div class="alert error">Your session expired. Please sign in again.</div><?php elseif(isset($_GET['created'])):?><div class="alert">Account created. You can now sign in.</div><?php endif?><form method="post" autocomplete="on"><?=csrf_field()?><label for="identity">Username or email</label><input id="identity" name="identity" maxlength="190" required autocomplete="username" value="<?=e($_POST['identity']??'')?>"><label for="password">Password</label><div class="password-wrap"><input id="password" type="password" name="password" required autocomplete="current-password"><button type="button" data-password-toggle="password">Show</button></div><button class="auth-submit" type="submit">Sign in <span aria-hidden="true">↗</span></button></form><p class="auth-register">New administrator? <a href="<?=e(url('register.php'))?>">Create an account</a></p></div></section></main><script src="<?=e(url('assets/app.js?v=4'))?>"></script></body></html>
