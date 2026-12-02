<?php
require __DIR__.'/includes/bootstrap.php';require_admin();require __DIR__.'/includes/layout.php';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$name=post_string('full_name',120);$email=strtolower(post_string('email',190));$current=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$q=$pdo->prepare('SELECT password_hash FROM admins WHERE id=?');$q->execute([$_SESSION['admin_id']]);$hash=$q->fetchColumn();$errors=[];if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL))$errors[]='Enter a valid name and email.';if(!password_verify($current,$hash))$errors[]='Your current password is incorrect.';if($new!==''&&strlen($new)<12)$errors[]='New passwords must contain at least 12 characters.';if(!$errors){try{$sql='UPDATE admins SET full_name=?,email=?'.($new!==''?',password_hash=?':'').' WHERE id=?';$args=[$name,$email];if($new!=='')$args[]=password_hash($new,PASSWORD_DEFAULT);$args[]=$_SESSION['admin_id'];$pdo->prepare($sql)->execute($args);$_SESSION['admin_name']=$name;audit($pdo,'admin.settings_updated','admin',(int)$_SESSION['admin_id']);flash('success','Account settings updated.');redirect('settings.php');}catch(PDOException $e){$errors[]='That email is already assigned to another administrator.';}}}
$q=$pdo->prepare('SELECT username,email,full_name,last_login_at,created_at FROM admins WHERE id=?');$q->execute([$_SESSION['admin_id']]);$admin=$q->fetch();
$demo = isset($_GET['demo']) && $_GET['demo'] === '1';
if ($demo) $admin = ['username'=>'sample.admin', 'full_name'=>'Alex Rivera', 'email'=>'alex@example.com'];
page_header('Settings','settings');
?>
<div class="records-page settings-page">
  <?php if ($demo): ?><div class="dashboard-demo-notice"><span><strong>Sample data preview</strong> — Changes are disabled.</span><a href="<?=e(url('settings.php'))?>">Exit preview</a></div><?php endif ?>
  <div class="records-intro"><div><p class="appointments-kicker">Your account</p><h1>Account settings<span>.</span></h1><p>Manage your administrator details and sign-in information.</p></div><?php if (!$demo): ?><a class="dashboard-action" href="<?=e(url('register.php'))?>">Add administrator <span aria-hidden="true">↗</span></a><?php else: ?><button class="records-add" type="button" disabled>Add administrator <span aria-hidden="true">↗</span></button><?php endif ?></div>
  <?php if(!empty($errors)):?><div class="alert error" role="alert"><?=e(implode(' ',$errors))?></div><?php endif?>
  <section class="settings-layout" aria-label="Administrator account">
    <form method="post" class="settings-form"><?=csrf_field()?>
      <div class="settings-group"><div><h2>Profile</h2><p>Your name and contact details.</p></div><div class="form-grid">
      <label>Username<input disabled value="<?=e($admin['username'])?>"></label><label>Full name<input name="full_name" required value="<?=e($admin['full_name'])?>"></label>
      <label class="full">Email<input type="email" name="email" required value="<?=e($admin['email'])?>"></label>
      </div></div>
      <div class="settings-group"><div><h2>Security</h2><p>Enter your current password to save changes.</p></div><div class="form-grid">
      <label class="full">Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
      <label class="full">New password <small>Leave blank to keep current password</small><input type="password" name="new_password" minlength="12" autocomplete="new-password"></label>
      </div></div>
      <div class="settings-actions"><button type="submit" <?=$demo ? 'disabled' : ''?>>Save settings</button></div>
    </form>
  </section>
  <?php if (!$demo): ?><a class="dashboard-demo-link" href="<?=e(url('settings.php?demo=1'))?>">Preview settings with sample data</a><?php endif ?>
</div>
<?php page_footer();
