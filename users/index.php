<?php
require __DIR__ . '/../config/config.php';
auth('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = array_map('trim', $_POST);
    if (($f['action'] ?? '') === 'toggle') {
        if ((int)$f['id'] === $_SESSION['u']['id']) flash('You cannot deactivate your own account.', false);
        else {
            q('UPDATE users SET active=1-active WHERE id=?', 'i', (int)$f['id']);
            flash('Account status changed.');
        }
    } elseif (($f['action'] ?? '') === 'reset') {
        if (strlen($f['password']) < 8) flash('Password must be at least 8 characters.', false);
        else {
            q('UPDATE users SET password_hash=? WHERE id=?', 'si', password_hash($f['password'], PASSWORD_DEFAULT), (int)$f['id']);
            flash('Password reset.');
        }
    } else {
        $err = '';
        if ($f['full_name'] === '') $err = 'Enter a full name.';
        elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $f['username'])) $err = 'Username: 3-30 letters, numbers or underscores.';
        elseif (!in_array($f['role'], ['admin', 'receptionist'])) $err = 'Choose a role. Create doctors on the Doctors page.';
        elseif (strlen($f['password']) < 8) $err = 'Password must be at least 8 characters.';
        elseif (one(q('SELECT id FROM users WHERE username=?', 's', $f['username']))) $err = 'That username is taken.';
        if ($err) flash($err, false);
        else {
            q('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)', 'ssss', $f['full_name'], $f['username'], password_hash($f['password'], PASSWORD_DEFAULT), $f['role']);
            flash('User created.');
        }
    }
    header('Location: index.php');
    exit;
}
$list = rows(q('SELECT * FROM users ORDER BY role,full_name'));
header_html('Users');
?>
<div class="scroll">
    <table>
        <tr>
            <th>Name</th>
            <th>Username</th>
            <th>Role</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($list as $u) {
            echo '<tr><td>' . e($u['full_name']) . '</td><td>' . e($u['username']) . '</td><td>' . e($u['role']) . '</td><td>' . ($u['active'] ? 'Active' : 'Inactive') . '</td><td>
<form method="post" class="inline">' . csrf() . '<input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="' . $u['id'] . '"><button class="link">' . ($u['active'] ? 'Deactivate' : 'Activate') . '</button></form>
<form method="post" class="inline">' . csrf() . '<input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="' . $u['id'] . '"><input type="password" name="password" placeholder="New password" minlength="8" required><button class="link">Reset</button></form></td></tr>';
        } ?>
    </table>
</div>
<h2>Add user</h2>
<form method="post" class="card" data-validate><?= csrf() ?><input type="hidden" name="action" value="add">
    <label>Full name<input name="full_name" required></label><label>Username<input name="username" required pattern="[A-Za-z0-9_]{3,30}"></label>
    <label>Role<select name="role" required>
            <option value="receptionist">Receptionist</option>
            <option value="admin">Administrator</option>
        </select></label>
    <label>Password (8+ characters)<input type="password" name="password" minlength="8" required></label><button>Create user</button>
</form>
<?php footer_html();
