<?php
require __DIR__.'/includes/bootstrap.php';require_admin();require __DIR__.'/includes/layout.php';$id=(int)($_GET['edit']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$id=(int)($_POST['id']??0);$action=$_POST['action']??'save';if($action==='toggle'&&$id){$pdo->prepare('UPDATE dental_services SET is_active=1-is_active WHERE id=?')->execute([$id]);audit($pdo,'service.availability_toggled','service',$id);flash('success','Service availability updated.');redirect('services.php');}if($action==='delete'&&$id){$q=$pdo->prepare('SELECT COUNT(*) FROM appointments WHERE service_id=?');$q->execute([$id]);if($q->fetchColumn())flash('error','This service has appointment history and cannot be removed. Deactivate it instead.');else{$pdo->prepare('DELETE FROM dental_services WHERE id=?')->execute([$id]);flash('success','Unused service removed.');}redirect('services.php');}$name=post_string('name',120);$desc=post_string('description',3000);$price=filter_var($_POST['price']??null,FILTER_VALIDATE_FLOAT);$duration=filter_var($_POST['duration_minutes']??null,FILTER_VALIDATE_INT);$errors=[];if($name===''||$price===false||$price<0||$duration===false||$duration<5)$errors[]='Enter a name, non-negative price and a valid duration.';if(!$errors){try{if($id){$q=$pdo->prepare('UPDATE dental_services SET name=?,description=?,price=?,duration_minutes=? WHERE id=?');$q->execute([$name,$desc?:null,$price,$duration,$id]);}else{$q=$pdo->prepare('INSERT INTO dental_services(name,description,price,duration_minutes) VALUES(?,?,?,?)');$q->execute([$name,$desc?:null,$price,$duration]);$id=(int)$pdo->lastInsertId();}audit($pdo,'service.saved','service',$id);flash('success','Dental service saved.');redirect('services.php');}catch(PDOException $e){$errors[]='A service with that name already exists.';}}}
$edit=$id?$pdo->prepare('SELECT * FROM dental_services WHERE id=?'):null;if($edit){$edit->execute([$id]);$edit=$edit->fetch();}$services=$pdo->query('SELECT s.*,(SELECT COUNT(*) FROM appointments a WHERE a.service_id=s.id) bookings FROM dental_services s ORDER BY s.name')->fetchAll();$demo = isset($_GET['demo']) && $_GET['demo'] === '1';
if ($demo) { $edit = null; $services = [
 ['id'=>0,'name'=>'Dental cleaning','description'=>'Routine cleaning and polishing','price'=>1200,'duration_minutes'=>60,'is_active'=>1],
 ['id'=>0,'name'=>'Dental consultation','description'=>'Examination and care advice','price'=>500,'duration_minutes'=>30,'is_active'=>1],
 ['id'=>0,'name'=>'Tooth filling','description'=>'Restorative treatment','price'=>1800,'duration_minutes'=>60,'is_active'=>1],
 ['id'=>0,'name'=>'Teeth whitening','description'=>'Professional whitening','price'=>5000,'duration_minutes'=>90,'is_active'=>0]
]; }
$serviceDialogOpen = $edit || !empty($errors) || ($_GET['add'] ?? '') === '1';
$serviceValues = $edit ?: [];
if (!empty($errors)) {
    $serviceValues = [
        'name' => $name, 'price' => $price, 'duration_minutes' => $duration, 'description' => $desc,
    ];
}
page_header('Dental Services','services');
?>
<div class="records-page services-page">
  <?php if ($demo): ?>
    <div class="dashboard-demo-notice"><span><strong>Sample data preview</strong> — Changes are disabled.</span><a href="<?=e(url('services.php'))?>">Exit preview</a></div>
  <?php endif ?>
  <div class="records-intro">
    <div>
      <p class="appointments-kicker">Care and pricing</p>
      <h1>Dental services<span>.</span></h1>
      <p>Keep services, prices, and durations up to date.</p>
    </div>
    <?php if (!$demo): ?>
      <a class="dashboard-action" href="<?=e(url('services.php?add=1'))?>" aria-haspopup="dialog" aria-controls="service-dialog" data-open-entry-dialog>Add service <span aria-hidden="true">↗</span></a>
    <?php endif ?>
  </div>

  <section class="records-list">
    <h2>Services and pricing</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Service</th><th>Price</th><th>Duration</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($services as $s): ?>
          <tr>
            <td><strong><?=e($s['name'])?></strong><br><small><?=e($s['description'])?></small></td>
            <td>₱<?=number_format((float)$s['price'],2)?></td>
            <td><?=$s['duration_minutes']?> min</td>
            <td><span class="badge <?=$s['is_active']?'approved':'cancelled'?>"><?=$s['is_active']?'Active':'Inactive'?></span></td>
            <td><div class="actions">
              <?php if ($demo): ?>
                <button type="button" class="btn warning sm" disabled>Edit</button>
              <?php else: ?>
                <a class="btn warning sm" href="?edit=<?=$s['id']?>" aria-haspopup="dialog" aria-controls="service-dialog">Edit</a>
              <?php endif ?>
              <form method="post">
                <?=csrf_field()?>
                <input type="hidden" name="id" value="<?=$s['id']?>">
                <input type="hidden" name="action" value="toggle">
                <button class="btn sm<?=$s['is_active'] ? ' danger' : ''?>" <?=$demo ? 'disabled' : ''?>><?=$s['is_active']?'Disable':'Enable'?></button>
              </form>
              <form method="post">
                <?=csrf_field()?>
                <input type="hidden" name="id" value="<?=$s['id']?>">
                <input type="hidden" name="action" value="delete">
                <button class="btn danger sm" <?=$demo ? 'disabled' : ''?> data-confirm="Remove this unused service?">Remove</button>
              </form>
            </div></td>
          </tr>
        <?php endforeach ?>
        <?php if (!$services): ?><tr><td colspan="5" class="empty">No services configured.</td></tr><?php endif ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if (!$demo): ?>
    <dialog id="service-dialog" class="entry-dialog" aria-labelledby="service-dialog-title" <?=$serviceDialogOpen ? 'open' : ''?>>
      <div class="modal-header">
        <h2 id="service-dialog-title"><?=$edit ? 'Edit service' : 'Add service'?></h2>
        <a class="modal-close" href="<?=e(url('services.php'))?>" aria-label="Close service form" data-close-entry-dialog>×</a>
      </div>
      <form method="post" action="<?=e(url('services.php'))?>" class="form-grid">
        <?=csrf_field()?>
        <input type="hidden" name="id" value="<?=e((string)($edit['id'] ?? ''))?>">
        <?php if (!empty($errors)): ?><div class="full alert error" role="alert"><?=e(implode(' ', $errors))?></div><?php endif ?>
        <label class="full">Service name<input name="name" required autofocus value="<?=e($serviceValues['name'] ?? '')?>"></label>
        <label>Price (PHP)<input type="number" min="0" step="0.01" name="price" required value="<?=e((string)($serviceValues['price'] ?? ''))?>"></label>
        <label>Duration (minutes)<input type="number" min="5" step="5" name="duration_minutes" required value="<?=e((string)($serviceValues['duration_minutes'] ?? 60))?>"></label>
        <label class="full">Description<textarea name="description" rows="2"><?=e($serviceValues['description'] ?? '')?></textarea></label>
        <div class="full modal-actions">
          <a class="btn secondary" href="<?=e(url('services.php'))?>" data-close-entry-dialog>Cancel</a>
          <button type="submit">Save service</button>
        </div>
      </form>
    </dialog>
  <?php endif ?>
</div>
<?php page_footer();
