<?php
require __DIR__ . '/../config/config.php';
auth();
$id = (int)($_GET['id'] ?? 0);
$p = one(q('SELECT * FROM patients WHERE id=?', 'i', $id));
if (!$p) die('Patient not found. <a href="index.php">Back</a>');
$manage = in_array(role(), ['admin', 'receptionist']);
if ($manage && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = array_map('trim', $_POST);
    if ($f['first_name'] === '' || $f['last_name'] === '' || !preg_match('/^[0-9+\- ]{7,20}$/', $f['phone']) || ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL))) flash('Check the name, phone and email fields.', false);
    else {
        q('UPDATE patients SET first_name=?,last_name=?,gender=?,dob=?,phone=?,email=?,address=? WHERE id=?', 'sssssssi', $f['first_name'], $f['last_name'], $f['gender'], $f['dob'], $f['phone'], $f['email'], $f['address'], $id);
        flash('Patient updated.');
    }
    header("Location: view.php?id=$id");
    exit;
}
$ap = rows(q('SELECT a.*,u.full_name dn FROM appointments a JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id WHERE a.patient_id=? ORDER BY appt_date DESC,appt_time DESC', 'i', $id));
$rx = rows(q('SELECT r.*,u.full_name dn FROM prescriptions r JOIN doctors d ON d.id=r.doctor_id JOIN users u ON u.id=d.user_id WHERE r.patient_id=? ORDER BY r.created_at DESC', 'i', $id));
header_html($p['first_name'] . ' ' . $p['last_name']);
$dis = $manage ? '' : ' disabled';
?>
<form method="post" class="card" data-validate><?= csrf() ?>
    <label>First name<input name="first_name" value="<?= e($p['first_name']) ?>" required<?= $dis ?>></label>
    <label>Last name<input name="last_name" value="<?= e($p['last_name']) ?>" required<?= $dis ?>></label>
    <label>Gender<select name="gender" <?= $dis ?>><?php foreach (['Female', 'Male', 'Other'] as $g) echo '<option' . ($g == $p['gender'] ? ' selected' : '') . '>' . $g . '</option>'; ?></select></label>
    <label>Date of birth<input type="date" name="dob" value="<?= e($p['dob']) ?>" required<?= $dis ?>></label>
    <label>Phone<input name="phone" value="<?= e($p['phone']) ?>" required<?= $dis ?>></label>
    <label>Email<input type="email" name="email" value="<?= e($p['email']) ?>" <?= $dis ?>></label>
    <label>Address<input name="address" value="<?= e($p['address']) ?>" <?= $dis ?>></label>
    <?php if ($manage) echo '<button>Save changes</button>'; ?>
</form>
<h2>Appointments</h2>
<div class="scroll">
    <table>
        <tr>
            <th>Date</th>
            <th>Time</th>
            <th>Doctor</th>
            <th>Reason</th>
            <th>Status</th>
        </tr>
        <?php foreach ($ap as $a) echo '<tr><td>' . e($a['appt_date']) . '</td><td>' . e(substr($a['appt_time'], 0, 5)) . '</td><td>' . e($a['dn']) . '</td><td>' . e($a['reason']) . '</td><td>' . e($a['status']) . '</td></tr>';
        if (!$ap) echo '<tr><td colspan="5">No appointments yet.</td></tr>'; ?>
    </table>
</div>
<h2>Prescriptions</h2>
<div class="scroll">
    <table>
        <tr>
            <th>Date</th>
            <th>Medicine</th>
            <th>Dosage</th>
            <th>Frequency</th>
            <th>Duration</th>
            <th>Instructions</th>
            <th>Doctor</th>
        </tr>
        <?php foreach ($rx as $r) echo '<tr><td>' . e(substr($r['created_at'], 0, 10)) . '</td><td>' . e($r['medicine']) . '</td><td>' . e($r['dosage']) . '</td><td>' . e($r['frequency']) . '</td><td>' . e($r['duration']) . '</td><td>' . e($r['instructions']) . '</td><td>' . e($r['dn']) . '</td></tr>';
        if (!$rx) echo '<tr><td colspan="7">No prescriptions yet.</td></tr>'; ?>
    </table>
</div>
<?php footer_html();
