<?php
require __DIR__.'/includes/bootstrap.php';require_admin();require __DIR__.'/includes/layout.php';
require __DIR__.'/includes/appointment_availability.php';
require __DIR__.'/includes/patient_records.php';

$today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['available_month'])) {
    $month = $_GET['available_month'];
    header('Content-Type: application/json; charset=utf-8');
    if (!is_string($month) || !preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $month) || $month < substr($today, 0, 7)) {
        http_response_code(400);
        echo json_encode(['error' => 'Select a valid appointment month.']);
        exit;
    }
    $first = $month . '-01';
    $last = (new DateTimeImmutable($first, new DateTimeZone('Asia/Manila')))->format('Y-m-t');
    session_write_close();
    $openings = dentist_openings_by_date($pdo, max($first, $today), $last);
    echo json_encode(array_keys($openings), JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['available_times'])) {
    $date = $_GET['available_times'];
    $dentist = filter_input(INPUT_GET, 'dentist_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $service = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    header('Content-Type: application/json; charset=utf-8');
    if (!is_string($date) || !valid_date($date) || $date < $today || !$dentist || !$service) {
        http_response_code(400);
        echo json_encode(['error' => 'Select a valid date, dentist and service.']);
        exit;
    }
    session_write_close();
    echo json_encode(available_appointment_times($pdo, $date, $dentist, $service), JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['available_dentists'])) {
    $date = $_GET['available_dentists'];
    header('Content-Type: application/json; charset=utf-8');
    if (!is_string($date) || !valid_date($date) || $date < $today) {
        http_response_code(400);
        echo json_encode(['error' => 'Select a valid appointment date.']);
        exit;
    }
    // Release the session before running database reads for the dropdown.
    session_write_close();
    echo json_encode(available_dentists($pdo, $date), JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$selectedDate = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_string('appointment_date', 10) : '';
$selectedDentist = $_SERVER['REQUEST_METHOD'] === 'POST' ? (int)($_POST['dentist_id'] ?? 0) : 0;
$requestedForm = $_GET['form'] ?? '';
$patientChoice = is_string($_POST['patient_id'] ?? null) ? $_POST['patient_id'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $requestedForm === 'patient') $patientChoice = 'new';
$patientDetails = $patientChoice === 'new' ? patient_details_from_post() : [];
$allowed=['Pending','Approved','Rejected','Completed','Cancelled'];
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$action=$_POST['action']??'';
 if($action==='status'){$id=(int)($_POST['id']??0);$status=post_string('status',20);$q=$pdo->prepare('SELECT status FROM appointments WHERE id=?');$q->execute([$id]);$current=$q->fetchColumn();$transitions=['Pending'=>['Approved','Rejected','Cancelled'],'Approved'=>['Completed','Cancelled'],'Rejected'=>[],'Completed'=>[],'Cancelled'=>[]];if(!$current||!in_array($status,$transitions[$current]??[],true))flash('error','That appointment status change is not allowed.');else{$pdo->prepare('UPDATE appointments SET status=? WHERE id=?')->execute([$status,$id]);audit($pdo,'appointment.status_'.$status,'appointment',$id);flash('success','Appointment marked '.$status.'.');}redirect('appointments.php');}
 if ($action === 'create') {
    $patient = (int)$patientChoice;
    $dentist = $selectedDentist;
    $service = (int)($_POST['service_id'] ?? 0);
    $date = $selectedDate;
    $start = post_string('start_time', 5);
    $notes = post_string('notes', 2000);
    $newPatient = $patientChoice === 'new';
    $errors = $newPatient ? patient_details_errors($patientDetails) : [];
    if ((!$newPatient && $patient < 1) || $dentist < 1 || $service < 1
        || !valid_date($date) || $date < $today || !valid_time($start)) {
        $errors[] = 'Select a valid patient, dentist, service, date and time.';
    }
    if (!$errors) {
        $q = $pdo->prepare('SELECT * FROM dental_services WHERE id = ? AND is_active = 1');
        $q->execute([$service]);
        $svc = $q->fetch();
        if (!$svc) $errors[] = 'Select an active dental service.';
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT id FROM dentists WHERE id = ? AND is_active = 1 FOR UPDATE');
            $q->execute([$dentist]);
            if (!$q->fetchColumn()) $errors[] = 'Select an active dentist.';

            $startAt = new DateTimeImmutable($date.' '.$start);
            $endAt = $startAt->modify('+'.(int)$svc['duration_minutes'].' minutes');
            $end = $endAt->format('H:i:s');
            $q = $pdo->prepare(
                'SELECT 1 FROM dentist_schedules
                 WHERE dentist_id=? AND day_of_week=? AND is_active=1 AND start_time<=? AND end_time>=? LIMIT 1'
            );
            $q->execute([$dentist, (int)$startAt->format('w'), $start, $end]);
            if ($endAt->format('Y-m-d') !== $date || !$q->fetchColumn()) {
                $errors[] = 'The selected time is outside this dentist’s available schedule.';
            }
            $q = $pdo->prepare(
                'SELECT 1 FROM unavailable_slots
                 WHERE (dentist_id=? OR dentist_id IS NULL) AND unavailable_date=?
                 AND (start_time IS NULL OR (start_time<? AND end_time>?)) LIMIT 1'
            );
            $q->execute([$dentist, $date, $end, $start]);
            if ($q->fetchColumn()) $errors[] = 'The selected time is blocked or unavailable.';

            $q = $pdo->prepare(
                "SELECT id FROM appointments WHERE dentist_id=? AND appointment_date=?
                 AND status IN ('Pending','Approved') AND start_time<? AND end_time>? LIMIT 1 FOR UPDATE"
            );
            $q->execute([$dentist, $date, $end, $start]);
            if ($q->fetchColumn()) $errors[] = 'That dentist already has an overlapping appointment.';

            if (!$newPatient && !lock_active_patient($pdo, $patient)) {
                $errors[] = 'Select a patient from the active list.';
            }

            if ($errors) {
                $pdo->rollBack();
            } else {
                if ($newPatient) {
                    try {
                        $q = $pdo->prepare(
                            'INSERT INTO patients (first_name,last_name,email,phone,birth_date,address) VALUES (?,?,?,?,?,?)'
                        );
                        $q->execute(patient_details_values($patientDetails));
                    } catch (PDOException $exception) {
                        if ((int)($exception->errorInfo[1] ?? 0) !== 1062) throw $exception;
                        $pdo->rollBack();
                        $errors[] = 'That email belongs to an existing patient. Select their record if it is active.';
                    }
                    if (!$errors) {
                        $patient = (int)$pdo->lastInsertId();
                        audit($pdo, 'patient.saved', 'patient', $patient);
                    }
                }

                if (!$errors) {
                    $q = $pdo->prepare(
                        "INSERT INTO appointments (patient_id,dentist_id,service_id,appointment_date,start_time,end_time,status,notes,service_name_snapshot,service_price_snapshot)
                         VALUES (?,?,?,?,?,?,'Pending',?,?,?)"
                    );
                    $q->execute([$patient,$dentist,$service,$date,$start,$end,$notes ?: null,$svc['name'],$svc['price']]);
                    audit($pdo, 'appointment.created', 'appointment', (int)$pdo->lastInsertId());
                    $pdo->commit();
                    flash('success', 'Appointment request created.');
                    redirect('appointments.php');
                }
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Appointment creation failed with SQLSTATE ' . $exception->getCode());
            $errors[] = 'The appointment could not be saved. Please try again.';
        }
    }
 }
}
$where=[];$params=[];foreach(['status'=>'a.status','date'=>'a.appointment_date','dentist'=>'a.dentist_id'] as $k=>$col){if(!empty($_GET[$k])){$where[]="$col=?";$params[]=$_GET[$k];}}if(!empty($_GET['q'])){$where[]="CONCAT(p.first_name,' ',p.last_name) LIKE ?";$params[]='%'.trim($_GET['q']).'%';}$sql="SELECT a.*,CONCAT(p.first_name,' ',p.last_name) patient,CONCAT(d.first_name,' ',d.last_name) dentist FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN dentists d ON d.id=a.dentist_id".($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY a.appointment_date DESC,a.start_time DESC';$q=$pdo->prepare($sql);$q->execute($params);$appointments=$q->fetchAll();$patients=$pdo->query("SELECT p.id, CONCAT(p.first_name,' ',p.last_name) AS name FROM patients p WHERE " . PATIENT_NOT_ARCHIVED . " ORDER BY p.last_name, p.first_name")->fetchAll();$dentists=$pdo->query("SELECT id,CONCAT(first_name,' ',last_name) name FROM dentists WHERE is_active=1 ORDER BY last_name")->fetchAll();$services=$pdo->query('SELECT id,name,price FROM dental_services WHERE is_active=1 ORDER BY name')->fetchAll();page_header('Appointment Management','appointments');
 $demo = isset($_GET['demo']) && $_GET['demo'] === '1';
 if ($demo) {
     $day = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
     $appointments = [
         ['id'=>0, 'patient'=>'Anna Reyes', 'dentist'=>'Sofia Cruz', 'dentist_id'=>1, 'service_name_snapshot'=>'Dental cleaning', 'service_price_snapshot'=>1200, 'appointment_date'=>$day->format('Y-m-d'), 'start_time'=>'09:00:00', 'end_time'=>'10:00:00', 'status'=>'Completed'],
         ['id'=>0, 'patient'=>'Miguel Santos', 'dentist'=>'Sofia Cruz', 'dentist_id'=>1, 'service_name_snapshot'=>'Dental consultation', 'service_price_snapshot'=>500, 'appointment_date'=>$day->format('Y-m-d'), 'start_time'=>'10:30:00', 'end_time'=>'11:00:00', 'status'=>'Approved'],
         ['id'=>0, 'patient'=>'Maria Flores', 'dentist'=>'Daniel Ramos', 'dentist_id'=>2, 'service_name_snapshot'=>'Tooth filling', 'service_price_snapshot'=>1800, 'appointment_date'=>$day->modify('+1 day')->format('Y-m-d'), 'start_time'=>'09:30:00', 'end_time'=>'10:30:00', 'status'=>'Pending'],
         ['id'=>0, 'patient'=>'Paolo Bautista', 'dentist'=>'Daniel Ramos', 'dentist_id'=>2, 'service_name_snapshot'=>'Dental cleaning', 'service_price_snapshot'=>1200, 'appointment_date'=>$day->modify('+2 days')->format('Y-m-d'), 'start_time'=>'13:00:00', 'end_time'=>'14:00:00', 'status'=>'Pending'],
     ];
     $dentists = [['id'=>1,'name'=>'Sofia Cruz'], ['id'=>2,'name'=>'Daniel Ramos']];
     $appointments = array_values(array_filter($appointments, static function ($a) {
         return (empty($_GET['q']) || stripos($a['patient'], trim($_GET['q'])) !== false)
             && (empty($_GET['date']) || $a['appointment_date'] === $_GET['date'])
             && (empty($_GET['status']) || $a['status'] === $_GET['status'])
             && (empty($_GET['dentist']) || (string)$a['dentist_id'] === $_GET['dentist']);
     }));
 }
?>
<div class="appointments-page">
  <?php if ($demo): ?><div class="dashboard-demo-notice"><span><strong>Sample data preview</strong> — Appointment actions are disabled in this preview.</span><a href="<?=e(url('appointments.php'))?>">Exit preview</a></div><?php endif ?>
  <div class="appointments-intro">
    <div><p class="appointments-kicker">Care, organized</p><h1>Appointments at a glance<span>.</span></h1><p>Review requests, manage visits, and keep the day moving.</p></div>
    <?php if (!$demo): ?>
      <a class="dashboard-action" href="<?=e(url('appointments.php?form=new'))?>" aria-haspopup="dialog" aria-controls="create-request" data-open-entry-dialog>New appointment <span aria-hidden="true">↗</span></a>
    <?php endif ?>
  </div>
  <section class="appointments-section" aria-labelledby="appointments-list-title">
    <div class="appointments-section-heading"><div><p class="appointments-kicker">Your appointment list</p><h2 id="appointments-list-title">All appointments <span class="appointments-result-count"><?=number_format(count($appointments))?></span></h2></div><p>Find a visit or review its status.</p></div>
    <form class="appointments-filters" method="get">
      <?php if ($demo): ?><input type="hidden" name="demo" value="1"><?php endif ?>
      <label>Patient<input name="q" placeholder="Search by name" value="<?=e($_GET['q']??'')?>"></label>
      <label>Date<input type="date" name="date" value="<?=e($_GET['date']??'')?>"></label>
      <label>Status<select name="status"><option value="">All statuses</option><?php foreach($allowed as $s):?><option <?=$s===($_GET['status']??'')?'selected':''?>><?=e($s)?></option><?php endforeach?></select></label>
      <label>Dentist<select name="dentist"><option value="">All dentists</option><?php foreach($dentists as $d):?><option value="<?=$d['id']?>" <?=((string)$d['id']===($_GET['dentist']??''))?'selected':''?>>Dr. <?=e($d['name'])?></option><?php endforeach?></select></label>
      <div class="appointments-filter-actions"><button type="submit">Apply filters</button><a href="<?=e(url($demo ? 'appointments.php?demo=1' : 'appointments.php'))?>">Clear</a></div>
    </form>
    <div class="appointments-table-wrap"><table><thead><tr><th>Patient / Service</th><th>Dentist</th><th>Schedule</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php foreach($appointments as $a):?><tr><td><strong><?=e($a['patient'])?></strong><br><small><?=e($a['service_name_snapshot'])?> · ₱<?=number_format((float)$a['service_price_snapshot'],2)?></small></td><td>Dr. <?=e($a['dentist'])?></td><td><?=date('M j, Y',strtotime($a['appointment_date']))?><br><small><?=date('g:i A',strtotime($a['start_time']))?>–<?=date('g:i A',strtotime($a['end_time']))?></small></td><td><?=status_badge($a['status'])?></td><td><form method="post" class="actions"><?=csrf_field()?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$a['id']?>"><?php if($a['status']==='Pending'):?><button class="btn sm" name="status" value="Approved" <?=$demo ? 'disabled' : ''?>>Approve</button><button class="btn danger sm" name="status" value="Rejected" <?=$demo ? 'disabled' : ''?>>Reject</button><?php elseif($a['status']==='Approved'):?><button class="btn sm" name="status" value="Completed" <?=$demo ? 'disabled' : ''?>>Complete</button><button class="btn danger sm" name="status" value="Cancelled" <?=$demo ? 'disabled' : ''?>>Cancel</button><?php else:?><span>—</span><?php endif?></form></td></tr><?php endforeach?>
    <?php if(!$appointments):?><tr><td colspan="5" class="appointments-empty"><i data-lucide="calendar-days" aria-hidden="true"></i><strong>No appointments found</strong><span>Try adjusting your filters or create a new request.</span></td></tr><?php endif?>
    </tbody></table></div>
  </section>
  <?php if (!$demo): ?>
  <dialog class="entry-dialog appointment-dialog" id="create-request" aria-labelledby="create-title" <?=!empty($errors) || in_array($requestedForm, ['new', 'patient'], true) ? 'open' : ''?>>
    <div class="modal-header">
      <h2 id="create-title">New appointment</h2>
      <a class="modal-close" href="<?=e(url('appointments.php'))?>" aria-label="Close appointment form" data-close-entry-dialog>×</a>
    </div>
    <form method="post" action="<?=e(url('appointments.php'))?>" class="form-grid appointments-form">
      <?=csrf_field()?>
      <input type="hidden" name="action" value="create">
      <?php if (!empty($errors)): ?><div class="full alert error" role="alert"><?=e(implode(' ', $errors))?></div><?php endif ?>
      <div class="full appointment-patient-picker">
      <label>Patient
        <select name="patient_id" required aria-controls="patient-intake" <?=$patientChoice === 'new' ? '' : 'autofocus'?>>
          <option value="">Select patient</option>
          <option value="new" <?=$patientChoice === 'new' ? 'selected' : ''?>>New patient — enter personal information</option>
          <?php foreach ($patients as $p): ?>
            <option value="<?=$p['id']?>" <?=((string)$p['id'] === $patientChoice) ? 'selected' : ''?>><?=e($p['name'])?></option>
          <?php endforeach ?>
        </select>
      </label>
        <button type="button" class="btn secondary" id="appointment-new-patient" aria-controls="patient-intake" aria-expanded="<?=$patientChoice === 'new' ? 'true' : 'false'?>">
          <?=$patientChoice === 'new' ? 'Use existing patient' : 'Add new patient'?>
        </button>
      </div>
      <fieldset class="full" id="patient-intake" <?=$patientChoice === 'new' ? '' : 'hidden disabled'?>>
        <legend>Patient information</legend>
        <div class="form-grid"><?php render_patient_fields($patientDetails); ?></div>
      </fieldset>
      <div class="full appointment-date-picker">
        <label for="appointment-date">Date</label>
        <input id="appointment-date" type="date" name="appointment_date" min="<?=e($today)?>" value="<?=e($selectedDate)?>" required>
        <button class="btn secondary" type="button" id="appointment-calendar-toggle" aria-controls="appointment-calendar" aria-expanded="false" hidden>
          <span id="appointment-calendar-value">Choose a date</span><i data-lucide="calendar-days" aria-hidden="true"></i>
        </button>
      </div>
      <div class="full appointment-calendar-layout" id="appointment-calendar" hidden>
        <div class="appointment-calendar" role="group" aria-labelledby="appointment-calendar-month">
          <div class="appointment-calendar-header">
            <button type="button" class="btn secondary" id="appointment-calendar-previous" aria-label="Previous month">‹</button>
            <strong id="appointment-calendar-month" aria-live="polite"></strong>
            <button type="button" class="btn secondary" id="appointment-calendar-next" aria-label="Next month">›</button>
          </div>
          <p class="appointment-calendar-key"><span aria-hidden="true"></span> Available</p>
          <div class="appointment-calendar-grid" id="appointment-calendar-days"></div>
          <p id="appointment-calendar-status" role="status"></p>
        </div>
        <section class="appointment-dentists" aria-labelledby="appointment-dentists-heading">
          <h3 id="appointment-dentists-heading">Available dentists</h3>
          <p class="appointment-dentists-date" id="appointment-dentists-date"></p>
          <p class="appointment-dentists-message" id="appointment-dentists-message" role="status">Choose a date to see available dentists.</p>
          <ul id="appointment-dentists-list" data-selected="<?=$selectedDentist?>"></ul>
        </section>
      </div>
      <label>Service<select name="service_id" required><option value="">Select service</option><?php foreach($services as $s):?><option value="<?=$s['id']?>" <?=((string)$s['id']===($_POST['service_id']??''))?'selected':''?>><?=e($s['name'])?> — ₱<?=number_format((float)$s['price'],2)?></option><?php endforeach?></select></label>
      <label>Start time
        <select name="start_time" required disabled data-selected="<?=e($_POST['start_time']??'')?>">
          <option value="">Choose a dentist and service first</option>
        </select>
        <small id="appointment-time-status" role="status"></small>
      </label>
      <label class="full">Notes (optional)<textarea name="notes" rows="2"><?=e($_POST['notes']??'')?></textarea></label>
      <div class="full modal-actions">
        <a class="btn secondary" href="<?=e(url('appointments.php'))?>" data-close-entry-dialog>Cancel</a>
        <button type="submit" disabled>Create pending request</button>
      </div>
    </form>
  </dialog>
  <?php endif ?>
</div>
<?php if (!$demo): ?>
<script src="<?=e(url('assets/appointment-availability.js?v='.filemtime(__DIR__.'/assets/appointment-availability.js')))?>" defer></script>
<?php endif; ?>
<?php page_footer();
