<?php
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set("Asia/Manila");
require_once __DIR__ . "/db.php";

if (empty($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../index.php");
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(16));
    return $_SESSION["csrf"];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}
function csrf_check(): void
{
    if (!hash_equals($_SESSION["csrf"] ?? "", (string)($_POST["csrf"] ?? ""))) {
        http_response_code(400);
        die("Invalid form token. Go back, refresh the page and try again.");
    }
}
function flash(string $type, string $msg): void
{
    $_SESSION["flash"] = ["type" => $type, "msg" => $msg];
}
function take_flash(): ?array
{
    $f = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $f;
}

function pick(string $key, array $allowed, string $default = ""): string
{
    $v = $_GET[$key] ?? "";
    return (is_string($v) && in_array($v, $allowed, true)) ? $v : $default;
}
function get_text(string $key): string
{
    $v = $_GET[$key] ?? "";
    return is_string($v) ? trim($v) : "";
}
function get_int(string $key): ?int
{
    $v = $_GET[$key] ?? "";
    return (is_string($v) && ctype_digit($v)) ? (int)$v : null;
}
function get_date(string $key): ?string
{
    $v = $_GET[$key] ?? "";
    return (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : null;
}

function qs(array $override = []): string
{
    $p = array_merge($_GET, $override);
    $p = array_filter($p, fn($v) => is_scalar($v) && $v !== "" && $v !== null);
    return http_build_query($p);
}
function clean_qs(string $qs): string
{
    return preg_replace('/[^A-Za-z0-9=&%_.+\-]/', "", $qs);
}
function sort_link(string $label, string $key, string $curSort, string $curDir): string
{
    $dir = ($curSort === $key && $curDir === "ASC") ? "DESC" : "ASC";
    $arrow = $curSort === $key ? ($curDir === "ASC" ? " ▲" : " ▼") : "";
    return '<a href="?' . h(qs(["sort" => $key, "dir" => $dir, "page" => 1])) . '">' . h($label) . $arrow . '</a>';
}
function pager(int $page, bool $hasNext, ?int $pages = null): string
{
    $prev = $page > 1
        ? '<a class="dashboard-link" href="?' . h(qs(["page" => $page - 1])) . '"><i class="fa-solid fa-arrow-left"></i> Previous</a>'
        : "<span></span>";
    $next = $hasNext
        ? '<a class="dashboard-link" href="?' . h(qs(["page" => $page + 1])) . '">Next <i class="fa-solid fa-arrow-right"></i></a>'
        : "<span></span>";
    $mid = "Page " . $page . ($pages ? " of " . $pages : "");
    return '<div class="pager">' . $prev . "<span>" . $mid . "</span>" . $next . "</div>";
}
function status_badge(string $s): string
{
    $map = [
        "pending" => "status-pending",
        "approved" => "status-progress",
        "distributed" => "status-complete",
        "denied" => "status-denied",
        "in progress" => "status-progress",
        "resolved" => "status-complete",
        "accepted" => "status-progress",
        "received" => "status-complete",
        "declined" => "status-denied",
    ];
    $c = $map[strtolower($s)] ?? "status-pending";
    return '<span class="status-badge ' . $c . '">' . h(ucfirst($s)) . "</span>";
}
