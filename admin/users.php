<?php
include("../shared/admin-guard.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
csrf_check();
$id = (int)($_POST["id"] ?? 0);
$ok = false;
$msg = "";

switch ($_POST["action"] ?? "") {
case "approve":
    $ok = q('admin', "CALL sp_review_user($1::int, 'approved', NULL)", [$id]) !== false;
    $msg = "Account #$id approved.";
    break;
case "deny":
    $ok = q('admin', "CALL sp_review_user($1::int, 'denied', $2::text)", [$id, trim($_POST["reason"] ?? "")]) !== false;
    $msg = "Account #$id denied.";
    break;
case "delete":
    $ok = q('admin', "CALL sp_delete_user($1::int)", [$id]) !== false;
    $msg = "Account #$id deleted.";
    break;
default:
    $GLOBALS["db_err"] = "Unknown action.";
}

$ok ? flash("success", $msg) : flash("danger", db_error());
header("Location: users.php?" . clean_qs($_POST["qs"] ?? ""));
exit;
}

$search  = get_text("q");
$status  = pick("status", ["pending", "approved", "denied"]);
$sort    = pick("sort", ["name", "date", "status"], "date");
$dir     = pick("dir", ["ASC", "DESC"], "DESC");
$perPage = 10;
$page    = max(1, (int)($_GET["page"] ?? 1));

$rows = q(
'admin',
  "SELECT * FROM fn_search_users($1::text, $2::text, $3::text, $4::text, $5::int, $6::int)",
  [$search ?: null, $status ?: null, $sort, $dir, $perPage, ($page - 1) * $perPage]
);
$loadError = ($rows === false) ? db_error() : "";
$rows  = $rows ?: [];
$total = (int)($rows[0]["total_count"] ?? 0);
$pages = max(1, (int)ceil($total / $perPage));
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Residents";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
<div class="container admin-page">
<?php $active = "users";
include("../shared/admin-bar.php"); ?>

<?php if ($loadError): ?><div class="alert alert-danger"><?= h($loadError) ?></div><?php endif; ?>

<section class="dash-card area-reqs">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-users"></i></div>
    <div>
        <h5>Residents</h5>
        <p><?= number_format($total) ?> account<?= $total === 1 ? "" : "s" ?> found</p>
    </div>
    </div>

    <form method="get" class="filter-bar">
    <div>
        <label for="q">Search name</label>
        <input id="q" name="q" class="form-control" value="<?= h($search) ?>" placeholder="e.g. Cruz">
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status" class="form-select">
        <option value="">All</option>
        <?php foreach (["pending", "approved", "denied"] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
        </select>
    </div>
    <input type="hidden" name="sort" value="<?= h($sort) ?>">
    <input type="hidden" name="dir" value="<?= h($dir) ?>">
    <button class="btn-mini btn-mini-ok" style="padding:10px 18px;">Filter</button>
    <a href="users.php" class="btn-mini btn-mini-no text-decoration-none" style="padding:10px 18px;">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
    <div class="empty-state">No residents match these filters.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <thead>
            <tr>
            <th><?= sort_link("Name", "name", $sort, $dir) ?></th>
            <th>Contact</th>
            <th>Address</th>
            <th><?= sort_link("Registered", "date", $sort, $dir) ?></th>
            <th><?= sort_link("Status", "status", $sort, $dir) ?></th>
            <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $u): ?>
            <tr>
                <td>
                <strong><?= h($u["fullname"]) ?></strong>
                <span class="sub">ID #<?= (int)$u["id"] ?>
                    <?php if (!empty($u["id_photo"])): ?>
                    &middot; <a href="../<?= h($u["id_photo"]) ?>" target="_blank" rel="noopener">View ID</a>
                    <?php endif; ?>
                </span>
                </td>
                <td><?= h($u["email"]) ?><span class="sub"><?= h($u["phone"]) ?></span></td>
                <td><?= h($u["address"]) ?></td>
                <td><?= h(date("M j, Y", strtotime($u["created_at"]))) ?></td>
                <td>
                <?= status_badge($u["status"]) ?>
                <?php if ($u["status"] === "denied" && $u["deny_reason"]): ?>
                    <span class="sub"><?= h($u["deny_reason"]) ?></span>
                <?php endif; ?>
                </td>
                <td class="row-actions">
                <?php if ($u["status"] !== "approved"): ?>
                    <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="qs" value="<?= h($_SERVER["QUERY_STRING"] ?? "") ?>">
                    <input type="hidden" name="id" value="<?= (int)$u["id"] ?>">
                    <button name="action" value="approve" class="btn-mini btn-mini-ok">Approve</button>
                    </form>
                <?php endif; ?>
                <?php if ($u["status"] !== "denied"): ?>
                    <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="qs" value="<?= h($_SERVER["QUERY_STRING"] ?? "") ?>">
                    <input type="hidden" name="id" value="<?= (int)$u["id"] ?>">
                    <input name="reason" class="form-control" placeholder="Reason" maxlength="50" required>
                    <button name="action" value="deny" class="btn-mini btn-mini-no">Deny</button>
                    </form>
                <?php endif; ?>
                <form method="post" onsubmit="return confirm('Delete this account permanently?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="qs" value="<?= h($_SERVER["QUERY_STRING"] ?? "") ?>">
                    <input type="hidden" name="id" value="<?= (int)$u["id"] ?>">
                    <button name="action" value="delete" class="btn-mini btn-mini-no">Delete</button>
                </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    </div>
    <?= pager($page, $page < $pages, $pages) ?>
    <?php endif; ?>
</section>
</div>
<?php include("../shared/scripts.php") ?>
</body>

</html>