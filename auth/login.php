<?php
require __DIR__ . '/../config/config.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = one(q('SELECT * FROM users WHERE username=? AND active=1', 's', trim($_POST['username'] ?? '')));
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['u'] = ['id' => $u['id'], 'name' => $u['full_name'], 'role' => $u['role']];
        header('Location: ' . BASE . '/dashboard/index.php');
        exit;
    }
    $err = 'Wrong username or password, or the account is deactivated.';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Log in - Hospital Management System</title>
    <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>

<body class="login">
    <form method="post" class="card" data-validate>
        <h1>Hospital Management System</h1>
        <?php if ($err) echo '<div class="msg err">' . e($err) . '</div>'; ?>
        <?= csrf() ?>
        <label>Username<input name="username" required autofocus></label>
        <label>Password<input name="password" type="password" required></label>
        <button>Log in</button>
    </form>
    <script src="<?= BASE ?>/assets/js/app.js"></script>
</body>

</html>