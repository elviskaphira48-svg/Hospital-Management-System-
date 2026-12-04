<?php
require __DIR__ . '/../config/config.php';
auth('admin', 'doctor');
$isdoc = role() === 'doctor';
$mydoc = $isdoc ? my_doctor_id() : 0;
if ($isdoc && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = array_map('trim', $_POST);
    $a = one(q('SELECT id,patient_id FROM appointments WHERE id=? AND doctor_id=?', 'ii', (int)$f['appointment_id'], $mydoc));
    if (!$a) flash('Choose one of your appointments.', false);
    elseif ($f['medicine'] === '' || $f['dosage'] === '' || $f['frequency'] === '' || $f['duration'] === '') flash('Enter medicine, dosage, frequency and duration.', false);
    else {
        q('INSERT INTO prescriptions(appointment_id,patient_id,doctor_id,medicine,dosage,frequency,duration,instructions) VALUES(?,?,?,?,?,?,?,?)', 'iiisssss', $a['id'], $a['patient_id'], $mydoc, $f['medicine'], $f['dosage'], $f['frequency'], $f['duration'], $f['instructions']);
        flash('Prescription saved.');
    }
    header('Location: index.php');
    exit;
}
$sql = 'SELECT r.*,CONCAT(p.first_name," ",p.last_name) pn,u.full_name dn FROM prescriptions r JOIN patients p ON p.id=r.patient_id JOIN doctors d ON d.id=r.doctor_id JOIN users u ON u.id=d.user_id';
$list = $isdoc ? rows(q("$sql WHERE r.doctor_id=? ORDER BY r.created_at DESC LIMIT 200", 'i', $mydoc)) : rows(q("$sql ORDER BY r.created_at DESC LIMIT 200"));
header_html('Prescriptions');
?>
<div class="scroll">
    <table>
        <tr>
            <th>Date</th>
            <th>Patient</th>
            <th>Medicine</th>
            <th>Dosage</th>
            <th>Frequency</th>
            <th>Duration</th>
            <th>Instructions</th>
            <th>Doctor</th>
        </tr>
        <?php foreach ($list as $r) echo '<tr><td>' . e(substr($r['created_at'], 0, 10)) . '</td><td>' . e($r['pn']) . '</td><td>' . e($r['medicine']) . '</td><td>' . e($r['dosage']) . '</td><td>' . e($r['frequency']) . '</td><td>' . e($r['duration']) . '</td><td>' . e($r['instructions']) . '</td><td>' . e($r['dn']) . '</td></tr>';
        if (!$list) echo '<tr><td colspan="8">No prescriptions recorded yet.</td></tr>'; ?>
    </table>
</div>
<?php if ($isdoc):
    $aps = rows(q("SELECT a.id,a.appt_date,a.appt_time,CONCAT(p.first_name,' ',p.last_name) pn FROM appointments a JOIN patients p ON p.id=a.patient_id WHERE a.doctor_id=? AND a.status<>'Cancelled' ORDER BY a.appt_date DESC,a.appt_time DESC", 'i', $mydoc)); ?>
    <h2>Record prescription</h2>
    <form method="post" class="card" data-validate><?= csrf() ?>
        <label>Appointment<select name="appointment_id" required>
                <option value="">Choose appointment</option><?php foreach ($aps as $a) echo '<option value="' . $a['id'] . '">' . e($a['appt_date'] . ' ' . substr($a['appt_time'], 0, 5) . ' - ' . $a['pn']) . '</option>'; ?>
            </select></label>
        <label>Medicine<input name="medicine" required></label><label>Dosage (e.g. 500 mg)<input name="dosage" required></label>
        <label>Frequency (e.g. 3 times daily)<input name="frequency" required></label><label>Duration (e.g. 5 days)<input name="duration" required></label>
        <label>Instructions for patient<textarea name="instructions" rows="3"></textarea></label><button>Save prescription</button>
    </form>
<?php endif;
footer_html();
