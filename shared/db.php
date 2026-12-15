<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$cfg = require __DIR__ . '/config.local.php';

const DB_HOST = 'localhost';
const DB_PORT = '5432';
define('DB_NAME', $cfg['db_name'] ?? 'lingap_db');

define('DB_USERS', [
    'guest'    => ['app_guest',    $cfg['app_guest']],
    'resident' => ['app_resident', $cfg['app_resident']],
    'admin'    => ['app_admin',    $cfg['app_admin']],
]);

function db(string $level = 'guest')
{
    static $conns = [];
    if (!isset($conns[$level])) {
        [$user, $pass] = DB_USERS[$level];
        $c = pg_connect(sprintf(
            "host=%s port=%s dbname=%s user=%s password=%s",
            DB_HOST,
            DB_PORT,
            DB_NAME,
            $user,
            $pass
        ));
        if (!$c) die("Cannot connect to the database.");
        $conns[$level] = $c;
    }
    return $conns[$level];
}

function q(string $level, string $sql, array $params = [])
{
    $res = @pg_query_params(db($level), $sql, $params);
    if ($res === false) {
        $msg = strtok(pg_last_error(db($level)), "\n");
        $GLOBALS['db_err'] = trim(preg_replace('/^ERROR:\s*/', '', $msg));
        return false;
    }
    return pg_fetch_all($res) ?: [];
}

function db_error(): string
{
    return $GLOBALS['db_err'] ?? 'Database error.';
}
function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function require_login(string $role = 'resident'): array
{
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
    if ($role === 'admin' && $_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        die('Admins only.');
    }
    return $_SESSION['user'];
}

$conn = pg_connect("host=localhost port=5432 dbname=" . DB_NAME . " user=postgres password=" . $cfg['postgres']);
if (!$conn) die("Connection failed.");
