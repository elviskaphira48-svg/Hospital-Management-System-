<?php
require __DIR__ . '/../config/config.php';
auth('admin', 'receptionist');
$admin = role() === 'admin';
if ($admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $f = array_map('trim', $_POST);
  $act = $f['action'] ?? '';
  if ($act === 'toggle') {
    q('UPDATE users u JOIN doctors d ON d.user_id=u.id SET u.active=1-u.active WHERE d.id=?', 'i', (int)$f['id']);
    flash('Doctor status changed.');
  } elseif ($act === 'update') {
    if ($f['specialisation'] === '' || !preg_match('/^[0-9+\- ]{7,20}$/', $f['phone'])) flash('Check specialisation and phone.', false);
    else {
      q('UPDATE doctors SET specialisation=?,phone=?,email=? WHERE id=?', 'sssi', $f['specialisation'], $f['phone'], $f['email'], (int)$f['id']);
      q('UPDATE users u JOIN doctors d ON d.user_id=u.id SET u.full_name=? WHERE d.id=?', 'si', $f['full_name'], (int)$f['id']);
      flash('Doctor updated.');
    }
  } else {

    $err = '';
    if ($f['full_name'] === '' || $f['specialisation'] === '') $err = 'Enter name and specialisation.';
    elseif (!preg_match('/^[0-9+\- ]{7,20}$/', $f['phone'])) $err = 'Enter a valid phone number.';
    elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $f['username'])) $err = 'Username: 3-30 letters, numbers or underscores.';
    elseif (strlen($f['password']) < 8) $err = 'Password must be at least 8 characters.';
    elseif (one(q('SELECT id FROM users WHERE username=?', 's', $f['username']))) $err = 'That username is taken.';
    if ($err) flash($err, false);
    else {

      $db->begin_transaction();
      q('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,"doctor")', 'sss', $f['full_name'], $f['username'], password_hash($f['password'], PASSWORD_DEFAULT));
      q('INSERT INTO doctors(user_id,specialisation,phone,email) VALUES(?,?,?,?)', 'isss', $db->insert_id, $f['specialisation'], $f['phone'], $f['email']);
      $db->commit();
      flash('Doctor registered.');
    }
  }
  header('Location: index.php');
  exit;
}
$list = rows(q('SELECT d.*,u.full_name,u.username,u.active FROM doctors d JOIN users u ON u.id=d.user_id ORDER BY u.full_name'));
$edit = (int)($_GET['edit'] ?? 0);
header_html('Doctors');
?>
<div class="scroll">
  <table>
    <tr>
      <th>Name</th>
      <th>Specialisation</th>
      <th>Phone</th>
      <th>Email</th>
      <th>Status</th><?= $admin ? '<th></th>' : '' ?>
    </tr>
    <?php foreach ($list as $d) {
      if ($admin && $edit == $d['id']) {
        echo '<tr><form method="post">' . csrf() . '<input type="hidden" name="action" value="update"><input type="hidden" name="id" value="' . $d['id'] . '"><td><input name="full_name" value="' . e($d['full_name']) . '" required></td><td><input name="specialisation" value="' . e($d['specialisation']) . '" required></td><td><input name="phone" value="' . e($d['phone']) . '" required></td><td><input name="email" value="' . e($d['email']) . '"></td><td></td><td><button>Save</button></td></form></tr>';
        continue;
      }
      echo '<tr><td>' . e($d['full_name']) . '</td><td>' . e($d['specialisation']) . '</td><td>' . e($d['phone']) . '</td><td>' . e($d['email']) . '</td><td>' . ($d['active'] ? 'Active' : 'Inactive') . '</td>';
      if ($admin) echo '<td><a href="?edit=' . $d['id'] . '">Edit</a> <form method="post" class="inline">' . csrf() . '<input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="' . $d['id'] . '"><button class="link">' . ($d['active'] ? 'Deactivate' : 'Activate') . '</button></form></td>';
      echo '</tr>';
    }
    if (!$list) echo '<tr><td colspan="6">No doctors registered yet.</td></tr>'; ?>
  </table>
</div>
<?php if ($admin): ?>
  <h2>Register doctor</h2>

  <form method="post" class="card" data-validate><?= csrf() ?><input type="hidden" name="action" value="add">
    <label>Full name<input name="full_name" required></label><label>Specialisation<input name="specialisation" required></label>
    <label>Phone<input name="phone" required pattern="[0-9+\- ]{7,20}"></label><label>Email<input type="email" name="email"></label>
    <label>Login username<input name="username" required pattern="[A-Za-z0-9_]{3,30}"></label>
    <label>Login password (8+ characters)<input type="password" name="password" minlength="8" required></label>
    <button>Register doctor</button>
  </form>
<?php endif;
footer_html();
