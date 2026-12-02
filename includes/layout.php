<?php
declare(strict_types=1);

function page_header(string $title, string $active = ''): void {
    $adminName = e($_SESSION['admin_name'] ?? 'Administrator');
    $items = [
        'dashboard'=>['Dashboard','layout-dashboard'],
        'appointments'=>['Appointments','calendar-check'],
        'patients'=>['Patients','users'],
        'dentists'=>['Dentists','stethoscope'],
        'services'=>['Dental Services','sparkles'],
        'schedules'=>['Schedules','clock-3'],
        'settings'=>['Settings','settings'],
    ];
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>'.e($title).' · Serene Smile</title>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&amp;family=Playfair+Display:wght@500;600&amp;display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="'.e(url('assets/app.css')).'"><link rel="stylesheet" href="'.e(url('assets/theme.css?v='.filemtime(dirname(__DIR__).'/assets/theme.css'))).'"></head><body class="admin-page">';
    echo '<a class="skip-link" href="#main-content">Skip to content</a><div class="nav-backdrop" data-nav-close></div>';
    echo '<aside class="sidebar" aria-label="Primary navigation"><a class="brand" href="'.e(url('index.php')).'" aria-label="Serene Smile Admin Dashboard">';
    echo '<span class="brand-mark"><img src="'.e(url('assets/serene-mark.svg')).'" alt="" width="44" height="44"></span><span>serene<strong>smile</strong><small>Dental Studio</small></span></a><nav>';
    foreach ($items as $key=>$item) {
        [$label,$icon]=$item;
        echo '<a class="'.($active===$key?'active':'').'" '.($active===$key?'aria-current="page"':'').' href="'.e(url($key==='dashboard'?'index.php':$key.'.php')).'"><i data-lucide="'.e($icon).'" aria-hidden="true"></i><span>'.e($label).'</span></a>';
    }
    echo '</nav><div class="sidebar-user"><span class="user-chip"><span class="user-avatar" aria-hidden="true">'.e(strtoupper(substr($adminName,0,1))).'</span><span><strong>'.$adminName.'</strong><small>Administrator</small></span></span>';
    echo '<button class="logout-link" type="button" aria-haspopup="dialog" aria-controls="logout-dialog"><i data-lucide="log-out" aria-hidden="true"></i><span>Log out</span></button></div></aside>';
    echo '<main class="main" id="main-content">';
    if (in_array($active, ['dashboard', 'appointments', 'patients', 'dentists', 'services', 'schedules'], true) || $title === 'Settings') {
        echo '<div class="dashboard-mobile-nav"><button class="menu" type="button" aria-label="Open navigation" aria-expanded="false"><i data-lucide="menu" aria-hidden="true"></i></button></div>';
    } else {
        echo '<header class="topbar"><button class="menu" type="button" aria-label="Open navigation" aria-expanded="false"><i data-lucide="menu" aria-hidden="true"></i></button><div class="page-heading"><p class="eyebrow">Clinic administration</p><h1>'.e($title).'</h1></div><div class="avatar" title="'.$adminName.'" aria-label="Signed in as '.$adminName.'">'.e(strtoupper(substr($adminName,0,1))).'</div></header>';
    }
    echo '<div class="content">';
    foreach (flashes() as $f) echo '<div class="alert '.e($f['type']).'" role="status"><span class="alert-icon" aria-hidden="true"></span><span>'.e($f['message']).'</span><button class="alert-close" type="button" aria-label="Dismiss notification"><i data-lucide="x" aria-hidden="true"></i></button></div>';
}
function page_footer(): void {
    echo '</div><footer class="app-footer"><span>Serene Smile Dental Studio</span></footer></main>';
    ?>
    <dialog id="logout-dialog" class="logout-dialog" aria-labelledby="logout-title" aria-describedby="logout-description">
        <h2 id="logout-title">Log out of Serene Smile?</h2>
        <p id="logout-description">You’ll need to sign in again to access the admin dashboard.</p>
        <form method="dialog" class="modal-actions">
            <button class="btn secondary" type="submit" autofocus>Cancel</button>
            <a class="btn danger" href="<?=e(url('logout.php'))?>">Log out</a>
        </form>
    </dialog>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script src="<?=e(url('assets/app.js?v='.filemtime(dirname(__DIR__).'/assets/app.js')))?>"></script>
    </body></html>
    <?php
}
function status_badge(string $status): string {
    $icons=['Pending'=>'clock-3','Approved'=>'circle-check','Confirmed'=>'circle-check','Completed'=>'badge-check','Rejected'=>'circle-x','Cancelled'=>'circle-x','Rescheduled'=>'calendar-sync'];
    $icon=$icons[$status]??'circle';
    return '<span class="badge '.strtolower(e($status)).'"><i data-lucide="'.e($icon).'" aria-hidden="true"></i>'.e($status).'</span>';
}
function pagination(int $page, int $pages): void {
    if ($pages < 2) return; $q = $_GET;
    echo '<nav class="pagination" aria-label="Pagination">';
    for ($i=1;$i<=$pages;$i++) { $q['page']=$i; echo '<a class="'.($i===$page?'current':'').'" '.($i===$page?'aria-current="page"':'').' href="?'.e(http_build_query($q)).'">'.$i.'</a>'; }
    echo '</nav>';
}
