<?php
include("../shared/admin-guard.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
csrf_check();
$id     = (int)($_POST["id"] ?? 0);
$status = $_POST["status"] ?? "";
$reason = trim($_POST["reason"] ?? "");

if (!in_array($status, ["Approved", "Distributed", "Denied"], true)) {
flash("danger", "Unknown action.");
} else {
$ok = q(
    'admin',
    "CALL sp_update_request_status($1::bigint, $2::text, $3::int, $4::text)",
    [$id, $status, (int)$_SESSION["user_id"], $reason !== "" ? $reason : null]
) !== false;
$ok ? flash("success", "Request #$id marked $status.") : flash("danger", db_error());
}
header("Location: requests.php?" . clean_qs($_POST["qs"] ?? ""));
exit;
}

$search  = get_text("q");
$status  = pick("status", ["Pending", "Approved", "Distributed", "Denied"]);
$typeId  = get_int("type");
$eventId = get_int("event");
$from    = get_date("from");
$to      = get_date("to");
$sort    = pick("sort", ["date", "status", "type", "name"], "date");
$dir     = pick("dir", ["ASC", "DESC"], "DESC");
$perPage = 15;
$page    = max(1, (int)($_GET["page"] ?? 1));

$rows = q(
'admin',
"SELECT * FROM fn_search_requests($1::text, $2::text, $3::int, $4::int, $5::date, $6::date,
                                $7::text, $8::text, $9::int, $10::int)",
[$search ?: null, $status ?: null, $typeId, $eventId, $from, $to, $sort, $dir, $perPage + 1, ($page - 1) * $perPage]
);
$loadError = ($rows === false) ? db_error() : "";
$rows    = $rows ?: [];
$hasNext = count($rows) > $perPage;
$rows    = array_slice($rows, 0, $perPage);

$types  = q('admin', "SELECT * FROM fn_relief_types()") ?: [];
$events = q('admin', "SELECT * FROM fn_relief_events()") ?: [];
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Relief Operation";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
<div class="container admin-page">
<?php $active = "requests";
include("../shared/admin-bar.php"); ?>

<?php if ($loadError): ?><div class="alert alert-danger"><?= h($loadError) ?></div><?php endif; ?>

<section class="dash-card area-reqs">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-clipboard-list"></i></div>
    <div>
        <h5>Aid requests</h5>
        <p>Search, filter and process relief requests</p>
    </div>
    </div>

    <form method="get" class="filter-bar">
    <div>
        <label for="q">Resident name</label>
        <input id="q" name="q" class="form-control" value="<?= h($search) ?>" placeholder="e.g. Cruz">
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status" class="form-select">
        <option value="">All</option>
        <?php foreach (["Pending", "Approved", "Distributed", "Denied"] as $s): ?>
            <option <?= $status === $s ? "selected" : "" ?>><?= $s ?></option>
        <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="type">Aid type</label>
        <select id="type" name="type" class="form-select">
        <option value="">All</option>
        <?php foreach ($types as $t): ?>
            <option value="<?= (int)$t["type_id"] ?>" <?= $typeId === (int)$t["type_id"] ? "selected" : "" ?>><?= h($t["type_name"]) ?></option>
        <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="event">Event</label>
        <select id="event" name="event" class="form-select">
        <option value="">All</option>
        <?php foreach ($events as $e): ?>
            <option value="<?= (int)$e["event_id"] ?>" <?= $eventId === (int)$e["event_id"] ? "selected" : "" ?>><?= h($e["event_name"]) ?></option>
        <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="from">From</label>
        <input id="from" type="date" name="from" class="form-control" value="<?= h($from ?? "") ?>">
    </div>
    <div>
        <label for="to">To</label>
        <input id="to" type="date" name="to" class="form-control" value="<?= h($to ?? "") ?>">
    </div>
    <input type="hidden" name="sort" value="<?= h($sort) ?>">
    <input type="hidden" name="dir" value="<?= h($dir) ?>">
    <button class="btn-mini btn-mini-ok" style="padding:10px 18px;">Filter</button>
    <a href="requests.php" class="btn-mini btn-mini-no text-decoration-none" style="padding:10px 18px;">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
    <div class="empty-state">No requests match these filters.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <thead>
            <tr>
            <th>#</th>
            <th><?= sort_link("Resident", "name", $sort, $dir) ?></th>
            <th><?= sort_link("Aid / Event", "type", $sort, $dir) ?></th>
            <th>Household</th>
            <th>Qty</th>
            <th><?= sort_link("Requested", "date", $sort, $dir) ?></th>
            <th><?= sort_link("Status", "status", $sort, $dir) ?></th>
            <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= (int)$r["request_id"] ?></td>
                <td><strong><?= h($r["resident_name"]) ?></strong><span class="sub"><?= h($r["address"]) ?></span></td>
                <td><?= h($r["type_name"]) ?><span class="sub"><?= h($r["event_name"]) ?></span></td>
                <td><?= (int)$r["household_size"] ?></td>
                <td><?= (int)$r["quantity"] ?></td>
                <td><?= h(date("M j, Y", strtotime($r["requested_at"]))) ?></td>
                <td>
                <?= status_badge($r["status"]) ?>
                <?php if ($r["status"] === "Denied" && $r["deny_reason"]): ?>
                    <span class="sub"><?= h($r["deny_reason"]) ?></span>
                <?php endif; ?>
                </td>
                <td class="row-actions">
                <?php if ($r["status"] === "Pending" || $r["status"] === "Approved"): ?>
                    <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="qs" value="<?= h($_SERVER["QUERY_STRING"] ?? "") ?>">
                    <input type="hidden" name="id" value="<?= (int)$r["request_id"] ?>">
                    <?php if ($r["status"] === "Pending"): ?>
                        <button name="status" value="Approved" class="btn-mini btn-mini-ok">Approve</button>
                    <?php else: ?>
                        <button name="status" value="Distributed" class="btn-mini btn-mini-ok">Distribute</button>
                    <?php endif; ?>
                    </form>
                    <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="qs" value="<?= h($_SERVER["QUERY_STRING"] ?? "") ?>">
                    <input type="hidden" name="id" value="<?= (int)$r["request_id"] ?>">
                    <input name="reason" class="form-control" placeholder="Reason" maxlength="100" required>
                    <button name="status" value="Denied" class="btn-mini btn-mini-no">Deny</button>
                    </form>
                <?php else: ?>
                    <span class="sub">Closed<?= $r["processed_at"] ? " " . h(date("M j", strtotime($r["processed_at"]))) : "" ?></span>
                <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    </div>
    <?= pager($page, $hasNext) ?>
    <?php endif; ?>
</section>
</div>
<?php include("../shared/scripts.php") ?>
</body>

</html>