<?php
session_start();
$root = str_replace('\\', '/', realpath(dirname(__DIR__)));
$docroot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
define('BASE', rtrim(substr($root, strlen($docroot)), '/')); // e.g. /clinic
mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli('localhost', 'root', '', 'hospital_db');
if ($db->connect_error) die('Cannot connect to MySQL. Start MySQL in XAMPP, import database.sql, and check config.php.');
$db->set_charset('utf8mb4');
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('Invalid form token. Go back and reload the page.');

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function q($sql, $types = '', ...$p)
{
    global $db;
    $st = $db->prepare($sql);
    if (!$st) die('SQL error');
    if ($types) $st->bind_param($types, ...$p);
    $st->execute();
    return $st;
}
function rows($st)
{
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}
function one($st)
{
    return $st->get_result()->fetch_assoc();
}
function auth(...$roles)
{
    if (empty($_SESSION['u'])) {
        header('Location: ' . BASE . '/auth/login.php');
        exit;
    }
    if ($roles && !in_array($_SESSION['u']['role'], $roles)) {
        http_response_code(403);
        die('Access denied: your role cannot use this page.');
    }
}
function role()
{
    return $_SESSION['u']['role'] ?? '';
}
function csrf()
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}
function my_doctor_id()
{
    $r = one(q('SELECT id FROM doctors WHERE user_id=?', 'i', $_SESSION['u']['id']));
    return $r['id'] ?? 0;
}
function flash($m, $ok = true)
{
    $_SESSION['flash'] = [$m, $ok];
}
require __DIR__ . '/../includes/layout.php';
