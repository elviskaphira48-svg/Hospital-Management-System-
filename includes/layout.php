<?php
// Shared page layout: side menu (by role), messages, footer
function header_html($title)
{
    $r = role();
    $nav = [
        'dashboard' => ['Dashboard', ['admin', 'receptionist', 'doctor']],
        'patients' => ['Patients', ['admin', 'receptionist', 'doctor']],
        'doctors' => ['Doctors', ['admin', 'receptionist']],
        'appointments' => ['Appointments', ['admin', 'receptionist', 'doctor']],
        'prescriptions' => ['Prescriptions', ['admin', 'doctor']],
        'users' => ['Users', ['admin']]
    ];
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . ' - Hospital Management System</title><link rel="stylesheet" href="' . BASE . '/assets/css/style.css"></head><body><nav class="side"><div class="brand">Hospital<br>Management</div>';
    foreach ($nav as $f => [$l, $rs]) if (in_array($r, $rs)) echo '<a href="' . BASE . '/' . $f . '/index.php"' . (basename(dirname($_SERVER['PHP_SELF'])) == $f ? ' class="on"' : '') . '>' . $l . '</a>';
    echo '<div class="who">' . e($_SESSION['u']['name']) . ' (' . e($r) . ')<br><a href="' . BASE . '/auth/logout.php">Log out</a></div></nav><main><h1>' . e($title) . '</h1>';
    if (!empty($_SESSION['flash'])) {
        [$m, $ok] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="msg ' . ($ok ? 'ok' : 'err') . '">' . e($m) . '</div>';
    }
}
function footer_html()
{
    echo '</main><script src="' . BASE . '/assets/js/app.js"></script></body></html>';
}
