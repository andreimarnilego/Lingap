<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/db.php";

if (empty($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
header("Location: ../index.php");
exit;
}
?>