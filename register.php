<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) redirect('index.php');

$registrationToken = (string)(getenv('SERENE_REGISTRATION_TOKEN') ?: getenv('SERENE_SETUP_TOKEN'));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $token = (string)($_POST['registration_token'] ?? '');
    $fullName = post_string('full_name', 120);
    $username = post_string('username', 50);
    $email = strtolower(post_string('email', 190));
    $password = (string)($_POST['password'] ?? '');
    $confirmation = (string)($_POST['password_confirmation'] ?? '');

    if ($registrationToken === '') $error = 'Account registration is not configured.';
    elseif (!hash_equals($registrationToken, $token)) $error = 'The registration token is incorrect.';
    elseif ($fullName === '') $error = 'Enter the administrator name.';
    elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) $error = 'Use 3-50 letters, numbers, dots, dashes, or underscores for the username.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address.';
    elseif (strlen($password) < 12) $error = 'Use a password with at least 12 characters.';
    elseif ($password !== $confirmation) $error = 'The passwords do not match.';
    else {
        try {
            $stmt = $pdo->prepare('INSERT INTO admins (username, email, password_hash, full_name) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $fullName]);
            $adminId = (int)$pdo->lastInsertId();
            audit($pdo, 'admin.registered', 'admin', $adminId);
            redirect('login.php?created=1');
        } catch (PDOException $e) {
            $error = 'That username or email is already in use.';
        }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create account · Serene Smile</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?=e(url('assets/app.css?v=29'))?>"></head>
<body class="auth-page register-page<?= $error ? ' auth-invalid' : '' ?>"><main class="auth-shell"><section class="auth-welcome"><a class="auth-brand" href="<?=e(url('index.php'))?>"><img src="<?=e(url('assets/serene-mark.svg'))?>" alt=""><span>serene<strong>smile</strong><small>Dental Studio</small></span></a><div class="auth-message"><h1>Good care<br>starts together.</h1><span>A welcoming place for the team behind every smile.</span></div><div class="auth-bottom">Nasugbu, Batangas</div></section><section class="auth-panel"><a class="auth-back" href="<?=e(url('login.php'))?>">← Back to sign in</a><div class="auth-form"><p class="auth-label">Clinic team</p><h2>Join the team.</h2><p class="auth-intro">Create an administrator account with your registration token.</p><?php if($error):?><div class="alert error" role="alert"><?=e($error)?></div><?php endif?><form method="post" autocomplete="off"><?=csrf_field()?><label for="registration-token">Registration token</label><input id="registration-token" type="password" name="registration_token" required autocomplete="off"><label for="full-name">Full name</label><input id="full-name" name="full_name" maxlength="120" required autocomplete="name" value="<?=e($_POST['full_name']??'')?>"><label for="username">Username</label><input id="username" name="username" maxlength="50" required autocomplete="username" value="<?=e($_POST['username']??'')?>"><label for="email">Email</label><input id="email" type="email" name="email" maxlength="190" required autocomplete="email" value="<?=e($_POST['email']??'')?>"><label for="register-password">Password</label><div class="password-wrap"><input id="register-password" type="password" name="password" minlength="12" required autocomplete="new-password"><button type="button" data-password-toggle="register-password">Show</button></div><div class="confirm-password-field" id="confirm-password-field" aria-hidden="true" inert><label for="register-confirmation">Confirm password</label><div class="password-wrap"><input id="register-confirmation" type="password" name="password_confirmation" minlength="12" required autocomplete="new-password" tabindex="-1"><button type="button" data-password-toggle="register-confirmation" tabindex="-1">Show</button></div><p class="password-mismatch" id="password-mismatch" aria-live="polite">Passwords don’t match.</p></div><button class="auth-submit" type="submit">Create administrator account <span aria-hidden="true">↗</span></button></form><p class="auth-register">Already have an account? <a href="<?=e(url('login.php'))?>">Sign in</a></p></div></section></main><script src="<?=e(url('assets/app.js?v=10'))?>"></script></body></html>
