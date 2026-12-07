<?php
require __DIR__.'/includes/bootstrap.php'; require_admin(); require __DIR__.'/includes/layout.php';
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$patientUrl = static function (array $params = []) use ($search): string {
    if ($search !== '') $params['q'] = $search;
    return url('patients.php' . ($params ? '?' . http_build_query($params) : ''));
};
$listUrl = $patientUrl();
$closeUrl = $listUrl . '#patient-list';
$id = (int)($_GET['edit'] ?? 0);
$view = $id ? 0 : (int)($_GET['view'] ?? 0);
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$id=(int)($_POST['id']??0);$first=post_string('first_name',80);$last=post_string('last_name',80);$email=strtolower(post_string('email',190));$phone=post_string('phone',30);$birth=post_string('birth_date',10);$address=post_string('address',255);$errors=[];if($first===''||$last===''||$phone==='')$errors[]='First name, last name and phone are required.';if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))$errors[]='Enter a valid email address.';if($birth!==''&&!valid_date($birth))$errors[]='Enter a valid birth date.';if(!$errors){try{if($id){$q=$pdo->prepare('UPDATE patients SET first_name=?,last_name=?,email=?,phone=?,birth_date=?,address=? WHERE id=?');$q->execute([$first,$last,$email?:null,$phone,$birth?:null,$address?:null,$id]);}else{$q=$pdo->prepare('INSERT INTO patients(first_name,last_name,email,phone,birth_date,address) VALUES(?,?,?,?,?,?)');$q->execute([$first,$last,$email?:null,$phone,$birth?:null,$address?:null]);$id=(int)$pdo->lastInsertId();}audit($pdo,'patient.saved','patient',$id);flash('success','Patient information saved.');redirect('patients.php');}catch(PDOException $e){$errors[]='That email is already used by another patient.';}}}
$edit=$id?$pdo->prepare('SELECT * FROM patients WHERE id=?'):null;if($edit){$edit->execute([$id]);$edit=$edit->fetch();}
$formValues = $edit ?: [];
if (!empty($errors)) {
    $formValues = [
        'first_name' => $first, 'last_name' => $last, 'email' => $email,
        'phone' => $phone, 'birth_date' => $birth, 'address' => $address,
    ];
}
$profile=null;$history=[];if($view){$q=$pdo->prepare('SELECT * FROM patients WHERE id=?');$q->execute([$view]);$profile=$q->fetch();$q=$pdo->prepare("SELECT a.*,CONCAT(d.first_name,' ',d.last_name) dentist FROM appointments a JOIN dentists d ON d.id=a.dentist_id WHERE patient_id=? ORDER BY appointment_date DESC,start_time DESC");$q->execute([$view]);$history=$q->fetchAll();}
$q=$pdo->prepare("SELECT p.*,(SELECT COUNT(*) FROM appointments a WHERE a.patient_id=p.id) appointment_count FROM patients p WHERE CONCAT(p.first_name,' ',p.last_name) LIKE ? OR p.email LIKE ? OR p.phone LIKE ? ORDER BY p.last_name,p.first_name");$like='%'.$search.'%';$q->execute([$like,$like,$like]);$patients=$q->fetchAll();$demo = isset($_GET['demo']) && $_GET['demo'] === '1';
if ($demo) {
    $samples = [
        ['id'=>0,'first_name'=>'Anna','last_name'=>'Reyes','phone'=>'0917 555 0101','email'=>'anna@example.com','created_at'=>'2025-04-15','appointment_count'=>5],
        ['id'=>0,'first_name'=>'Miguel','last_name'=>'Santos','phone'=>'0917 555 0102','email'=>'miguel@example.com','created_at'=>'2025-08-10','appointment_count'=>3],
        ['id'=>0,'first_name'=>'Maria','last_name'=>'Flores','phone'=>'0917 555 0103','email'=>'maria@example.com','created_at'=>'2026-02-20','appointment_count'=>1],
        ['id'=>0,'first_name'=>'Paolo','last_name'=>'Bautista','phone'=>'0917 555 0104','email'=>'paolo@example.com','created_at'=>'2026-06-02','appointment_count'=>2],
    ];
    $patients = array_values(array_filter($samples, static fn($patient) => $search === '' || stripos($patient['first_name'].' '.$patient['last_name'].' '.$patient['email'].' '.$patient['phone'], $search) !== false));
    $profile = null; $edit = null;
}
page_header('Patient Management','patients');
?>
<div class="records-page patients-page" id="patient-list">
  <?php if ($demo): ?>
    <div class="dashboard-demo-notice">
      <span><strong>Sample data preview</strong> — These records are examples and cannot be edited.</span>
      <a href="<?=e(url('patients.php'))?>">Exit preview</a>
    </div>
  <?php endif ?>
  <div class="records-intro">
    <div>
      <p class="appointments-kicker">Patient care</p>
      <h1>Every smile has a story<span>.</span></h1>
      <p>Find patient details and keep their records up to date.</p>
    </div>
    <a class="dashboard-action" href="<?=$edit ? e($listUrl . '#patient-form') : '#patient-form'?>">Add patient <span aria-hidden="true">↗</span></a>
  </div>

  <div class="records-layout">
    <section class="records-list">
      <div class="toolbar">
        <h2>Registered patients</h2>
        <form class="filters">
          <?php if ($demo): ?><input type="hidden" name="demo" value="1"><?php endif ?>
          <input name="q" placeholder="Search name or contact" value="<?=e($search)?>">
          <button>Search</button>
        </form>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Patient</th><th>Contact</th><th>Appointments</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($patients as $p): ?>
            <tr>
              <td><strong><?=e($p['first_name'].' '.$p['last_name'])?></strong><br><small>Joined <?=date('M Y', strtotime($p['created_at']))?></small></td>
              <td><?=e($p['phone'])?><br><small><?=e($p['email'])?></small></td>
              <td><?=$p['appointment_count']?></td>
              <td><div class="actions">
                <?php if ($demo): ?>
                  <button type="button" class="btn secondary sm" disabled>Profile</button>
                  <button type="button" class="btn secondary sm" disabled>Edit</button>
                <?php else: ?>
                  <a class="btn secondary sm" aria-haspopup="dialog" href="<?=e($patientUrl(['view' => $p['id']]))?>">Profile</a>
                  <a class="btn secondary sm" aria-haspopup="dialog" href="<?=e($patientUrl(['edit' => $p['id']]))?>">Edit</a>
                <?php endif ?>
              </div></td>
            </tr>
          <?php endforeach ?>
          <?php if (!$patients): ?><tr><td colspan="4" class="empty">No patients match your search.</td></tr><?php endif ?>
          </tbody>
        </table>
      </div>
    </section>

    <?php if ($edit): ?>
      <dialog open class="patient-dialog" data-patient-dialog data-close-url="<?=e($closeUrl)?>" aria-labelledby="patient-edit-title">
        <div class="modal-header">
          <h2 id="patient-edit-title">Edit patient</h2>
          <a class="modal-close" href="<?=e($closeUrl)?>" aria-label="Close edit patient">×</a>
        </div>
    <?php else: ?>
      <section class="appointments-create patient-create" id="patient-form">
        <div class="appointments-create-intro">
          <p class="appointments-kicker">Patient information</p>
          <h2>Add a <span>patient.</span></h2>
          <p>Keep contact details and patient information together in one place.</p>
        </div>
    <?php endif ?>
    <?php if ($demo): ?>
      <p>Exit the preview to add or edit a patient.</p>
    <?php else: ?>
      <form method="post" action="<?=e($edit ? $patientUrl(['edit' => $id]) : $listUrl)?>" class="form-grid<?= $edit ? '' : ' appointments-form' ?>">
        <?=csrf_field()?>
        <input type="hidden" name="id" value="<?=e((string)($edit ? $id : 0))?>">
        <?php if (!empty($errors)): ?><div class="full alert error" role="alert"><?=e(implode(' ', $errors))?></div><?php endif ?>
        <label>First name<input name="first_name" maxlength="80" required value="<?=e($formValues['first_name']??'')?>"></label>
        <label>Last name<input name="last_name" maxlength="80" required value="<?=e($formValues['last_name']??'')?>"></label>
        <label>Email<input type="email" name="email" maxlength="190" value="<?=e($formValues['email']??'')?>"></label>
        <label>Phone<input name="phone" maxlength="30" required value="<?=e($formValues['phone']??'')?>"></label>
        <label>Birth date<input type="date" name="birth_date" value="<?=e($formValues['birth_date']??'')?>"></label>
        <label class="full">Address<input name="address" maxlength="255" value="<?=e($formValues['address']??'')?>"></label>
        <div class="full<?= $edit ? ' modal-actions' : '' ?>">
          <?php if ($edit): ?><a class="btn secondary" href="<?=e($closeUrl)?>">Cancel</a><?php endif ?>
          <button type="submit">Save patient</button>
        </div>
      </form>
    <?php endif ?>
    <?php if ($edit): ?></dialog><?php else: ?></section><?php endif ?>
  </div>

  <?php if ($profile): ?>
    <dialog open class="patient-dialog patient-profile-dialog" data-patient-dialog data-close-url="<?=e($closeUrl)?>" aria-labelledby="patient-profile-title">
      <div class="modal-header">
        <div>
          <p class="appointments-kicker">Patient profile</p>
          <h2 id="patient-profile-title"><?=e($profile['first_name'].' '.$profile['last_name'])?></h2>
        </div>
        <a class="modal-close" href="<?=e($closeUrl)?>" aria-label="Close patient profile" autofocus>×</a>
      </div>
      <dl class="patient-profile-details">
        <div><dt>Phone</dt><dd><?=e($profile['phone'] ?: 'Not provided')?></dd></div>
        <div><dt>Email</dt><dd><?=e($profile['email'] ?: 'Not provided')?></dd></div>
        <div><dt>Birth date</dt><dd><?=e($profile['birth_date'] ? date('M j, Y', strtotime($profile['birth_date'])) : 'Not provided')?></dd></div>
        <div><dt>Address</dt><dd><?=e($profile['address'] ?: 'Not provided')?></dd></div>
      </dl>
      <h3>Appointment history</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Date</th><th>Service</th><th>Dentist</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($history as $a): ?>
            <tr><td><?=date('M j, Y · g:i A', strtotime($a['appointment_date'].' '.$a['start_time']))?></td><td><?=e($a['service_name_snapshot'])?></td><td>Dr. <?=e($a['dentist'])?></td><td><?=status_badge($a['status'])?></td></tr>
          <?php endforeach ?>
          <?php if (!$history): ?><tr><td colspan="4" class="empty">No appointment history.</td></tr><?php endif ?>
          </tbody>
        </table>
      </div>
      <div class="modal-actions">
        <a class="btn secondary" href="<?=e($closeUrl)?>">Close</a>
        <a class="btn" href="<?=e($patientUrl(['edit' => $profile['id']]))?>">Edit patient</a>
      </div>
    </dialog>
  <?php endif ?>
  <?php if (!$demo): ?><a class="dashboard-demo-link" href="<?=e(url('patients.php?demo=1'))?>">Preview patients with sample data</a><?php endif ?>
</div>
<?php page_footer();
