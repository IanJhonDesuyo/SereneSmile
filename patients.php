<?php
require __DIR__.'/includes/bootstrap.php';
require_admin();
require __DIR__.'/includes/layout.php';
require __DIR__.'/includes/patient_records.php';

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$patientUrl = static function (array $params = []) use ($search): string {
    if ($search !== '') $params['q'] = $search;
    return url('patients.php' . ($params ? '?' . http_build_query($params) : ''));
};
$closeUrl = $patientUrl() . '#patient-list';
$id = (int)($_GET['edit'] ?? 0);
$view = $id ? 0 : (int)($_GET['view'] ?? 0);
$demo = ($_GET['demo'] ?? '') === '1';
$errors = [];
$submittedDetails = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $view = 0;
    $remove = ($_POST['action'] ?? '') === 'remove';
    if ($demo || $id < 1) {
        flash('error', 'Select an existing patient.');
        header('Location: ' . $closeUrl, true, 303);
        exit;
    }

    if (!$remove) {
        $submittedDetails = patient_details_from_post();
        $errors = patient_details_errors($submittedDetails);
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if (!lock_active_patient($pdo, $id)) {
                $pdo->rollBack();
                flash('error', 'This patient is no longer in the active list.');
                header('Location: ' . $closeUrl, true, 303);
                exit;
            }

            if ($remove) {
                audit($pdo, 'patient.archived', 'patient', $id);
            } else {
                $update = $pdo->prepare(
                    'UPDATE patients SET first_name=?,last_name=?,email=?,phone=?,birth_date=?,address=? WHERE id=?'
                );
                $update->execute([...patient_details_values($submittedDetails), $id]);
                audit($pdo, 'patient.saved', 'patient', $id);
            }
            $pdo->commit();
            flash('success', $remove ? 'Patient removed from the list. Appointment history was kept.' : 'Patient information saved.');
            header('Location: ' . $closeUrl, true, 303);
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($remove) {
                error_log('Patient archive failed with SQLSTATE ' . $exception->getCode());
                flash('error', 'Patient removal failed. Please try again.');
                header('Location: ' . $closeUrl, true, 303);
                exit;
            }
            $errors[] = (int)($exception->errorInfo[1] ?? 0) === 1062
                ? 'That email is already used by another patient.'
                : 'Patient information could not be saved. Please try again.';
        }
    }
}

$hasAppointments = 'EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id = p.id)';
$edit = $profile = null;
$history = [];
if (($id > 0 || $view > 0) && !$demo) {
    $query = $pdo->prepare("SELECT p.* FROM patients p WHERE p.id = ? AND $hasAppointments AND " . PATIENT_NOT_ARCHIVED);
    $query->execute([$id ?: $view]);
    $record = $query->fetch();
    if ($id) {
        $edit = $record;
    } elseif ($record) {
        $profile = $record;
        $query = $pdo->prepare(
            "SELECT a.*, CONCAT(d.first_name, ' ', d.last_name) AS dentist
             FROM appointments a JOIN dentists d ON d.id = a.dentist_id
             WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.start_time DESC"
        );
        $query->execute([$view]);
        $history = $query->fetchAll();
    }
}
$formValues = $submittedDetails ?? ($edit ?: []);
$query = $pdo->prepare(
    "SELECT p.*, booking.appointment_count
     FROM patients p
     JOIN (SELECT patient_id, COUNT(*) AS appointment_count FROM appointments GROUP BY patient_id) booking
         ON booking.patient_id = p.id
     WHERE (CONCAT(p.first_name, ' ', p.last_name) LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)
     AND " . PATIENT_NOT_ARCHIVED . " ORDER BY p.last_name, p.first_name"
);
$like = '%' . $search . '%';
$query->execute([$like, $like, $like]);
$patients = $query->fetchAll();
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
    <a class="dashboard-action" href="<?=e(url('appointments.php#patient-intake'))?>">Add patient with appointment <span aria-hidden="true">↗</span></a>
  </div>
  <?php if (!$edit && $errors): ?><div class="alert error" role="alert"><?=e(implode(' ', $errors))?></div><?php endif ?>

  <div class="records-layout">
    <section class="records-list">
      <div class="toolbar">
        <h2>Patients with appointments</h2>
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
                    <form method="post" action="<?=e($patientUrl())?>">
                      <?=csrf_field()?>
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="id" value="<?=(int)$p['id']?>">
                      <button type="submit" class="btn danger sm" data-confirm="<?=e('Remove '.$p['first_name'].' '.$p['last_name'].' from the Patients list? Their appointment history will be kept.')?>">Remove</button>
                    </form>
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
      <form method="post" action="<?=e($patientUrl(['edit' => $id]))?>" class="form-grid">
        <?=csrf_field()?>
        <input type="hidden" name="id" value="<?=(int)$id?>">
        <?php if (!empty($errors)): ?><div class="full alert error" role="alert"><?=e(implode(' ', $errors))?></div><?php endif ?>
        <?php render_patient_fields($formValues); ?>
        <div class="full modal-actions">
          <a class="btn secondary" href="<?=e($closeUrl)?>">Cancel</a>
          <button type="submit">Save patient</button>
        </div>
      </form>
      </dialog>
    <?php endif ?>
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
