<?php
require __DIR__ . '/../config/config.php';
auth();
header_html('Dashboard');
$n = fn($s) => one(q($s))['c'];
$doc = my_doctor_id();
$up = role() === 'doctor'
    ? rows(q("SELECT a.*,CONCAT(p.first_name,' ',p.last_name) pn,u.full_name dn FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id WHERE a.status='Scheduled' AND a.appt_date>=CURDATE() AND a.doctor_id=? ORDER BY appt_date,appt_time LIMIT 8", 'i', $doc))
    : rows(q("SELECT a.*,CONCAT(p.first_name,' ',p.last_name) pn,u.full_name dn FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id WHERE a.status='Scheduled' AND a.appt_date>=CURDATE() ORDER BY appt_date,appt_time LIMIT 8"));
?>
<div class="stats">
    <div><b><?= $n('SELECT COUNT(*) c FROM patients') ?></b>Patients</div>
    <div><b><?= $n('SELECT COUNT(*) c FROM doctors d JOIN users u ON u.id=d.user_id WHERE u.active=1') ?></b>Active doctors</div>
    <div><b><?= $n("SELECT COUNT(*) c FROM appointments WHERE status='Scheduled' AND appt_date>=CURDATE()") ?></b>Upcoming appointments</div>
    <div><b><?= $n('SELECT COUNT(*) c FROM prescriptions') ?></b>Prescriptions</div>
</div>
<h2>Next appointments</h2>
<div class="scroll">
    <table>
        <tr>
            <th>Date</th>
            <th>Time</th>
            <th>Patient</th>
            <th>Doctor</th>
        </tr>
        <?php foreach ($up as $a) echo '<tr><td>' . e($a['appt_date']) . '</td><td>' . e(substr($a['appt_time'], 0, 5)) . '</td><td>' . e($a['pn']) . '</td><td>' . e($a['dn']) . '</td></tr>';
        if (!$up) echo '<tr><td colspan="4">No upcoming appointments. Book one from the Appointments page.</td></tr>'; ?>
    </table>
</div>
<?php footer_html();
