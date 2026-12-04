<?php
// Run once at http://localhost/Hospital_Management_System/auth/setup.php, then DELETE this file.
require __DIR__ . '/../config/config.php';
if (one(q('SELECT id FROM users LIMIT 1'))) die('Setup already done. Delete setup.php.');
$u = [['System Admin', 'admin', 'Admin@123', 'admin'], ['Front Desk', 'reception', 'Reception@123', 'receptionist']];
foreach ($u as $x) q('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)', 'ssss', $x[0], $x[1], password_hash($x[2], PASSWORD_DEFAULT), $x[3]);
echo 'Created: admin / Admin@123 and reception / Reception@123. Delete setup.php now, then <a href="login.php">log in</a>. Add doctors from the Doctors page.';
