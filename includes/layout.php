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
    echo '<title>'.e($title).' · Serene Smile</title><link rel="stylesheet" href="'.e(url('assets/app.css')).'"><link rel="stylesheet" href="'.e(url('assets/theme.css')).'"></head><body>';
    echo '<a class="skip-link" href="#main-content">Skip to content</a><div class="nav-backdrop" data-nav-close></div>';
    echo '<aside class="sidebar" aria-label="Primary navigation"><a class="brand" href="'.e(url('index.php')).'"><span class="brand-mark" aria-hidden="true">S</span><span>Serene Smile<small>Clinic Admin</small></span></a><nav>';
    foreach ($items as $key=>$item) {
        [$label,$icon]=$item;
        echo '<a class="'.($active===$key?'active':'').'" '.($active===$key?'aria-current="page"':'').' href="'.e(url($key==='dashboard'?'index.php':$key.'.php')).'"><i data-lucide="'.e($icon).'" aria-hidden="true"></i><span>'.e($label).'</span></a>';
    }
    echo '</nav><div class="sidebar-user"><span class="user-chip"><span class="user-avatar" aria-hidden="true">'.e(strtoupper(substr($adminName,0,1))).'</span><span><strong>'.$adminName.'</strong><small>Administrator</small></span></span><a class="logout-link" href="'.e(url('logout.php')).'" aria-label="Log out"><i data-lucide="log-out" aria-hidden="true"></i><span>Log out</span></a></div></aside>';
    echo '<main class="main" id="main-content"><header class="topbar"><button class="menu" type="button" aria-label="Open navigation" aria-expanded="false"><i data-lucide="menu" aria-hidden="true"></i></button><div class="page-heading"><p class="eyebrow">Serene Smile Dental Clinic</p><h1>'.e($title).'</h1></div><div class="avatar" title="'.$adminName.'" aria-label="Signed in as '.$adminName.'">'.e(strtoupper(substr($adminName,0,1))).'</div></header><div class="content">';
    foreach (flashes() as $f) echo '<div class="alert '.e($f['type']).'" role="status"><span class="alert-icon" aria-hidden="true"></span><span>'.e($f['message']).'</span><button class="alert-close" type="button" aria-label="Dismiss notification"><i data-lucide="x" aria-hidden="true"></i></button></div>';
}
function page_footer(): void { echo '</div><footer class="app-footer"><span>Serene Smile Dental Clinic</span><span>Calm care, organized.</span></footer></main><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script><script src="'.e(url('assets/app.js')).'"></script></body></html>'; }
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
