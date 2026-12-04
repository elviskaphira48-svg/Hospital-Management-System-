<?php
require __DIR__ . '/../config/config.php';
auth();
$manage = in_array(role(), ['admin', 'receptionist']);
if ($manage && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = array_map('trim', $_POST);
    $err = [];
    if ($f['first_name'] === '' || $f['last_name'] === '') $err[] = 'Enter first and last name.';
    if (!in_array($f['gender'], ['Female', 'Male', 'Other'])) $err[] = 'Choose a gender.';
    if (!strtotime($f['dob']) || $f['dob'] > date('Y-m-d')) $err[] = 'Enter a valid date of birth.';
    if (!preg_match('/^[0-9+\- ]{7,20}$/', $f['phone'])) $err[] = 'Enter a valid phone number.';
    if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
    if ($err) flash(implode(' ', $err), false);
    else {
        q('INSERT INTO patients(first_name,last_name,gender,dob,phone,email,address) VALUES(?,?,?,?,?,?,?)', 'sssssss', $f['first_name'], $f['last_name'], $f['gender'], $f['dob'], $f['phone'], $f['email'], $f['address']);
        flash('Patient registered.');
    }
    header('Location: index.php');
    exit;
}
$s = trim($_GET['s'] ?? '');
$like = "%$s%";
$list = rows(q('SELECT * FROM patients WHERE first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR CONCAT(first_name," ",last_name) LIKE ? ORDER BY last_name,first_name LIMIT 100', 'ssss', $like, $like, $like, $like));
header_html('Patients');
?>
<form method="get" class="row"><input name="s" placeholder="Search by name or phone" value="<?= e($s) ?>"><button>Search</button></form>
<div class="scroll">
    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Gender</th>
            <th>Date of birth</th>
            <th>Phone</th>
            <th></th>
        </tr>
        <?php foreach ($list as $p) echo '<tr><td>' . $p['id'] . '</td><td>' . e($p['first_name'] . ' ' . $p['last_name']) . '</td><td>' . e($p['gender']) . '</td><td>' . e($p['dob']) . '</td><td>' . e($p['phone']) . '</td><td><a href="view.php?id=' . $p['id'] . '">Open record</a></td></tr>';
        if (!$list) echo '<tr><td colspan="6">No patients found.</td></tr>'; ?>
    </table>
</div>
<?php if ($manage): ?>
    <h2>Register patient</h2>
    <form method="post" class="card" data-validate><?= csrf() ?>
        <label>First name<input name="first_name" required></label><label>Last name<input name="last_name" required></label>
        <label>Gender<select name="gender" required>
                <option value="">Choose</option>
                <option>Female</option>
                <option>Male</option>
                <option>Other</option>
            </select></label>
        <label>Date of birth<input type="date" name="dob" max="<?= date('Y-m-d') ?>" required></label>
        <label>Phone<input name="phone" required pattern="[0-9+\- ]{7,20}"></label><label>Email<input type="email" name="email"></label>
        <label>Address<input name="address"></label><button>Register patient</button>
    </form>
<?php endif;
footer_html();
