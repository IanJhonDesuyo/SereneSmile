<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require_admin();
require __DIR__ . '/includes/layout.php';

$activeAdmin = $pdo->prepare('SELECT id FROM admins WHERE id = ? AND is_active = 1');
$activeAdmin->execute([$_SESSION['admin_id']]);
if (!$activeAdmin->fetchColumn()) {
    session_unset();
    session_destroy();
    redirect('login.php');
}

$error = '';
$fullName = $username = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = post_string('full_name', 120);
    $username = post_string('username', 50);
    $email = strtolower(post_string('email', 190));
    $password = (string)($_POST['password'] ?? '');
    $confirmation = (string)($_POST['password_confirmation'] ?? '');

    if ($fullName === '') $error = 'Enter the administrator name.';
    elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) $error = 'Use 3-50 letters, numbers, dots, dashes, or underscores for the username.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address.';
    elseif (mb_strlen($password) < 12) $error = 'Use a password with at least 12 characters.';
    elseif (strlen($password) > 72 || str_contains($password, "\0")) $error = 'Use a password within the 72-byte limit without null characters.';
    elseif ($password !== $confirmation) $error = 'The passwords do not match.';
    else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO admins (username, email, password_hash, full_name) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $fullName]);
            $adminId = (int)$pdo->lastInsertId();
            audit($pdo, 'admin.registered', 'admin', $adminId);
            $pdo->commit();
            flash('success', 'Administrator account created. The new administrator can now sign in.');
            redirect('settings.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $error = 'That username or email is already in use.';
            } else {
                error_log('Administrator creation failed with SQLSTATE ' . $e->getCode());
                $error = 'The account could not be created. Please try again.';
            }
        }
    }
}
page_header('Add Administrator', 'settings');
?>
<section class="card compact-entry admin-create">
    <p>New administrators can manage patient records, appointments, and clinic settings.</p>
    <?php if ($error !== ''): ?>
        <div class="alert error"><?=e($error)?></div>
    <?php endif; ?>
    <form method="post" class="form-grid" autocomplete="off">
        <?=csrf_field()?>
        <label>Full name<input name="full_name" maxlength="120" required value="<?=e($fullName)?>"></label>
        <label>Username<input name="username" minlength="3" maxlength="50" required value="<?=e($username)?>"></label>
        <label class="full">Email<input type="email" name="email" maxlength="190" required value="<?=e($email)?>"></label>
        <label>Password <small>At least 12 characters</small><input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
        <label>Confirm password<input type="password" name="password_confirmation" minlength="12" maxlength="72" required autocomplete="new-password"></label>
        <div class="full">
            <button type="submit">Create administrator account</button>
            <a class="btn secondary" href="<?=e(url('settings.php'))?>">Cancel</a>
        </div>
    </form>
</section>
<?php page_footer();
