<?php
require __DIR__.'/includes/bootstrap.php';
if (empty($_SESSION['admin_id'])) {
    require __DIR__.'/landing.php';
    exit;
}
require_admin();
require __DIR__.'/includes/layout.php';
require __DIR__.'/includes/patient_records.php';

$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
$today = $now->format('Y-m-d');
$counts = [
    'patients' => (int)$pdo->query(
        'SELECT COUNT(*) FROM patients p
         WHERE EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id = p.id) AND ' . PATIENT_NOT_ARCHIVED
    )->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Pending'")->fetchColumn(),
];
$q = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = ? AND status IN ('Approved', 'Completed')");
$q->execute([$today]);
$counts['today'] = (int)$q->fetchColumn();
$q = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE status = 'Approved' AND TIMESTAMP(appointment_date, start_time) >= ?");
$q->execute([$now->format('Y-m-d H:i:s')]);
$counts['upcoming'] = (int)$q->fetchColumn();

$appointmentSelect = "SELECT a.*, CONCAT(p.first_name, ' ', p.last_name) patient, CONCAT(d.first_name, ' ', d.last_name) dentist FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN dentists d ON d.id = a.dentist_id";
$q = $pdo->prepare($appointmentSelect . " WHERE a.appointment_date = ? AND a.status IN ('Approved', 'Completed') ORDER BY a.start_time");
$q->execute([$today]);
$todayAppointments = $q->fetchAll();
$requests = $pdo->query($appointmentSelect . " WHERE a.status = 'Pending' ORDER BY a.created_at ASC LIMIT 5")->fetchAll();
$statusCounts = $pdo->query('SELECT status, COUNT(*) total FROM appointments GROUP BY status ORDER BY total DESC')->fetchAll();
$services = $pdo->query('SELECT service_name_snapshot name, COUNT(*) total FROM appointments GROUP BY service_name_snapshot ORDER BY total DESC LIMIT 5')->fetchAll();
$demo = isset($_GET['demo']) && $_GET['demo'] === '1';
if ($demo) {
    $counts = ['patients' => 128, 'pending' => 3, 'today' => 4, 'upcoming' => 12];
    $todayAppointments = [
        ['start_time' => '09:00:00', 'patient' => 'Anna Reyes', 'service_name_snapshot' => 'Dental cleaning', 'dentist' => 'Sofia Cruz', 'status' => 'Completed'],
        ['start_time' => '10:30:00', 'patient' => 'Miguel Santos', 'service_name_snapshot' => 'Dental consultation', 'dentist' => 'Sofia Cruz', 'status' => 'Approved'],
        ['start_time' => '13:00:00', 'patient' => 'Isabella Garcia', 'service_name_snapshot' => 'Tooth filling', 'dentist' => 'Daniel Ramos', 'status' => 'Approved'],
        ['start_time' => '15:00:00', 'patient' => 'Gabriel Mendoza', 'service_name_snapshot' => 'Dental cleaning', 'dentist' => 'Daniel Ramos', 'status' => 'Approved'],
    ];
    $requests = [
        ['patient' => 'Maria Flores', 'service_name_snapshot' => 'Dental consultation', 'appointment_date' => $now->modify('+1 day')->format('Y-m-d'), 'start_time' => '09:30:00'],
        ['patient' => 'Paolo Bautista', 'service_name_snapshot' => 'Dental cleaning', 'appointment_date' => $now->modify('+2 days')->format('Y-m-d'), 'start_time' => '13:00:00'],
        ['patient' => 'Lea Navarro', 'service_name_snapshot' => 'Tooth filling', 'appointment_date' => $now->modify('+3 days')->format('Y-m-d'), 'start_time' => '10:00:00'],
    ];
    $statusCounts = [['status' => 'Completed', 'total' => 86], ['status' => 'Approved', 'total' => 12], ['status' => 'Pending', 'total' => 3], ['status' => 'Cancelled', 'total' => 4]];
    $services = [['name' => 'Dental cleaning', 'total' => 42], ['name' => 'Dental consultation', 'total' => 31], ['name' => 'Tooth filling', 'total' => 18], ['name' => 'Tooth extraction', 'total' => 9]];
}
$statusColors = ['Pending' => '#a97426', 'Approved' => '#183f3b', 'Completed' => '#668eaa', 'Cancelled' => '#bd806d', 'Rejected' => '#9a605a'];
$statusTotal = array_sum(array_column($statusCounts, 'total'));
$chartStops = [];
$chartOffset = 0;
foreach ($statusCounts as $status) {
    $nextOffset = $chartOffset + ((int)$status['total'] / max(1, $statusTotal) * 100);
    $chartStops[] = ($statusColors[$status['status']] ?? '#a4b3a7').' '.$chartOffset.'% '.$nextOffset.'%';
    $chartOffset = $nextOffset;
}
$firstName = preg_split('/\s+/', trim($_SESSION['admin_name'] ?? ''))[0] ?: 'there';
$hour = (int)$now->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
page_header('Dashboard', 'dashboard');
?>
<div class="dashboard">
  <?php if ($demo): ?><div class="dashboard-demo-notice"><span><strong>Sample data preview</strong> — These are example records. Links open your actual clinic pages.</span><a href="<?=e(url('index.php'))?>">Exit preview</a></div><?php endif ?>
  <section class="dashboard-welcome" aria-labelledby="dashboard-greeting">
    <div><p class="dashboard-date"><?=e($now->format('l, F j, Y'))?></p><h1 id="dashboard-greeting"><?=e($greeting)?>, <?=e($firstName)?><span>.</span></h1><p>Here’s what’s happening at the clinic today.</p></div>
    <a class="dashboard-action" href="<?=e(url('appointments.php'))?>">Manage appointments <span aria-hidden="true">↗</span></a>
  </section>
  <section class="dashboard-stats" aria-label="Clinic overview">
    <a class="dashboard-stat" href="<?=e(url('appointments.php?date='.$today))?>"><span class="dashboard-stat-icon"><i data-lucide="calendar-days" aria-hidden="true"></i></span><span>Today’s appointments</span><strong><?=number_format($counts['today'])?></strong><small>Approved and completed</small></a>
    <a class="dashboard-stat" href="<?=e(url('appointments.php?status=Pending'))?>"><span class="dashboard-stat-icon"><i data-lucide="clipboard-list" aria-hidden="true"></i></span><span>Pending requests</span><strong><?=number_format($counts['pending'])?></strong><small>Waiting for review</small></a>
    <a class="dashboard-stat" href="<?=e(url('appointments.php?status=Approved'))?>"><span class="dashboard-stat-icon"><i data-lucide="calendar-check" aria-hidden="true"></i></span><span>Upcoming appointments</span><strong><?=number_format($counts['upcoming'])?></strong><small>Approved, from now</small></a>
    <a class="dashboard-stat" href="<?=e(url('patients.php'))?>"><span class="dashboard-stat-icon"><i data-lucide="users" aria-hidden="true"></i></span><span>Patients with appointments</span><strong><?=number_format($counts['patients'])?></strong><small>Active patient list</small></a>
  </section>
  <div class="dashboard-primary">
    <section class="dashboard-panel dashboard-schedule" aria-labelledby="schedule-title">
      <div class="dashboard-panel-head"><div><h2 id="schedule-title">Today’s appointments</h2></div><a class="dashboard-link" href="<?=e(url('appointments.php?date='.$today))?>">View schedule</a></div>
      <?php if ($todayAppointments): ?>
      <div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Time</th><th>Patient / Service</th><th>Dentist</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($todayAppointments as $a): ?><tr><td class="dashboard-time"><?=e(date('g:i A', strtotime($a['start_time'])))?></td><td><strong><?=e($a['patient'])?></strong><small><?=e($a['service_name_snapshot'])?></small></td><td>Dr. <?=e($a['dentist'])?></td><td><?=status_badge($a['status'])?></td></tr><?php endforeach ?>
      </tbody></table></div>
      <?php else: ?><div class="dashboard-empty"><span class="dashboard-empty-icon"><i data-lucide="calendar-days" aria-hidden="true"></i></span><strong>No appointments scheduled today</strong><p>Approved appointments will appear here.</p><a class="dashboard-link" href="<?=e(url('appointments.php'))?>">View appointments</a></div><?php endif ?>
    </section>
    <section class="dashboard-panel dashboard-requests" aria-labelledby="requests-title">
      <div class="dashboard-panel-head"><div><h2 id="requests-title">Requests to review</h2></div><span class="dashboard-count"><?=number_format($counts['pending'])?></span></div>
      <?php if ($requests): ?><div class="dashboard-request-list"><?php foreach ($requests as $a): ?><div class="dashboard-request"><div><strong><?=e($a['patient'])?></strong><small><?=e($a['service_name_snapshot'])?></small></div><time datetime="<?=e($a['appointment_date'])?>"><?=e(date('M j, Y', strtotime($a['appointment_date'])))?><small><?=e(date('g:i A', strtotime($a['start_time'])))?></small></time></div><?php endforeach ?></div>
      <?php else: ?><div class="dashboard-request-empty"><i data-lucide="circle-check" aria-hidden="true"></i><strong>All caught up</strong><p>There are no requests waiting for review.</p></div><?php endif ?>
      <a class="dashboard-link dashboard-panel-footer" href="<?=e(url('appointments.php?status=Pending'))?>">View pending requests</a>
    </section>
  </div>
  <div class="dashboard-secondary">
    <section class="dashboard-panel" aria-labelledby="overview-title"><div class="dashboard-panel-head"><div><h2 id="overview-title">Appointment overview</h2></div></div><?php if ($statusCounts): ?><div class="dashboard-status-overview"><div class="dashboard-status-chart" style="background: conic-gradient(<?=e(implode(', ', $chartStops))?>)" aria-hidden="true"><div><strong><?=number_format($statusTotal)?></strong><span>appointments</span></div></div><div class="dashboard-breakdown"><?php foreach ($statusCounts as $status): ?><div><span class="dashboard-status-label"><i style="background: <?=e($statusColors[$status['status']] ?? '#a4b3a7')?>" aria-hidden="true"></i><?=e($status['status'])?></span><strong><?=number_format((int)$status['total'])?></strong></div><?php endforeach ?></div></div><?php else: ?><p class="dashboard-secondary-empty">Appointment activity will appear here once bookings are made.</p><?php endif ?></section>
    <section class="dashboard-panel" aria-labelledby="services-title"><div class="dashboard-panel-head"><div><h2 id="services-title">Most-booked services</h2></div></div><?php if ($services): ?><div class="dashboard-breakdown"><?php foreach ($services as $service): ?><div><span><?=e($service['name'])?></span><strong><?=number_format((int)$service['total'])?></strong></div><?php endforeach ?></div><?php else: ?><p class="dashboard-secondary-empty">Service bookings will appear here as appointments are created.</p><?php endif ?></section>
  </div>
  <?php if (!$demo): ?><a class="dashboard-demo-link" href="<?=e(url('index.php?demo=1'))?>">Preview dashboard with sample data</a><?php endif ?>
</div>
<?php page_footer();
