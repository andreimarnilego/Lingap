<?php
include("../shared/admin-guard.php");

/* ---------- actions (all through stored procedures) ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
csrf_check();
$id = (int)($_POST["id"] ?? 0);
$ok = false;
$msg = "";

switch ($_POST["action"] ?? "") {
case "approve":
    $ok = q('admin', "CALL sp_review_user($1::int, 'approved', NULL)", [$id]) !== false;
    $msg = "Resident #$id approved. They now have a Lingap account.";
    break;
case "deny":
    $ok = q('admin', "CALL sp_review_user($1::int, 'denied', $2::text)", [$id, trim($_POST["reason"] ?? "")]) !== false;
    $msg = "Resident #$id denied.";
    break;
case "delete":
    $ok = q('admin', "CALL sp_delete_user($1::int)", [$id]) !== false;
    $msg = "Lingap account #$id deleted.";
    break;
default:
    $GLOBALS["db_err"] = "Unknown action.";
}

$ok ? flash("success", $msg) : flash("danger", db_error());
header("Location: users.php?" . clean_qs($_POST["qs"] ?? ""));
exit;
}

/* ---------- which list ---------- */
// residents = everyone who registered as a San Roque resident (verify them here)
// accounts  = approved residents, i.e. the active Lingap accounts
$tab     = pick("tab", ["residents", "accounts"], "residents");
$search  = get_text("q");
$status  = $tab === "accounts" ? "approved" : pick("status", ["pending", "approved", "denied"]);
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
$qs    = $_SERVER["QUERY_STRING"] ?? "";

function photo_url(?string $p): string
{
if (!$p) return "";
if (preg_match('#^(https?:)?//#', $p)) return $p;
$p = ltrim($p, "/");
// the signup form saves photos under auth/uploads/ids/, so look there too
$candidates = [$p, "auth/" . $p, "uploads/ids/" . $p, "auth/uploads/ids/" . $p];
foreach ($candidates as $c) {
if (is_file(__DIR__ . "/../" . $c)) return "../" . $c;
}
return "../auth/" . $p;
}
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

<!-- tabs -->
<div class="d-flex gap-2 mb-4">
    <a href="users.php?tab=residents" class="btn-mini <?= $tab === "residents" ? "btn-mini-ok" : "btn-mini-no" ?> text-decoration-none" style="padding:9px 16px;">
    <i class="fa-solid fa-people-roof"></i> Residents</a>
    <a href="users.php?tab=accounts" class="btn-mini <?= $tab === "accounts" ? "btn-mini-ok" : "btn-mini-no" ?> text-decoration-none" style="padding:9px 16px;">
    <i class="fa-solid fa-id-card"></i> Lingap accounts</a>
</div>

<section class="dash-card area-reqs">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid <?= $tab === "accounts" ? "fa-id-card" : "fa-people-roof" ?>"></i></div>
    <div>
        <?php if ($tab === "accounts"): ?>
        <h5>Lingap accounts</h5>
        <p><?= number_format($total) ?> active account<?= $total === 1 ? "" : "s" ?>. Deleting an account also removes the person from the Residents list.</p>
        <?php else: ?>
        <h5>Residents</h5>
        <p><?= number_format($total) ?> found. Check the ID photo, then approve or deny (a denial needs a reason).</p>
        <?php endif; ?>
    </div>
    </div>

    <form method="get" class="filter-bar">
    <input type="hidden" name="tab" value="<?= h($tab) ?>">
    <div>
        <label for="q">Search name</label>
        <input id="q" name="q" class="form-control" value="<?= h($search) ?>" placeholder="e.g. Cruz">
    </div>
    <?php if ($tab === "residents"): ?>
        <div>
        <label for="status">Status</label>
        <select id="status" name="status" class="form-select">
            <option value="">All</option>
            <?php foreach (["pending", "approved", "denied"] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        </div>
    <?php endif; ?>
    <input type="hidden" name="sort" value="<?= h($sort) ?>">
    <input type="hidden" name="dir" value="<?= h($dir) ?>">
    <button class="btn-mini btn-mini-ok" style="padding:10px 18px;">Filter</button>
    <a href="users.php?tab=<?= h($tab) ?>" class="btn-mini btn-mini-no text-decoration-none" style="padding:10px 18px;">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
    <div class="empty-state">
        <?= $tab === "accounts" ? "No Lingap accounts match these filters." : "No residents match these filters." ?>
    </div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <thead>
            <tr>
            <th><?= sort_link("Name", "name", $sort, $dir) ?></th>
            <th>Contact</th>
            <th>Address</th>
            <th><?= sort_link("Registered", "date", $sort, $dir) ?></th>
            <?php if ($tab === "residents"): ?>
                <th><?= sort_link("Status", "status", $sort, $dir) ?></th>
            <?php endif; ?>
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
                    &middot; <button type="button" class="btn-id"
                        data-photo="<?= h(photo_url($u["id_photo"])) ?>"
                        data-name="<?= h($u["fullname"]) ?>">View ID</button>
                    <?php endif; ?>
                </span>
                </td>
                <td><?= h($u["email"]) ?><span class="sub"><?= h($u["phone"]) ?></span></td>
                <td><?= h($u["address"]) ?></td>
                <td><?= h(date("M j, Y", strtotime($u["created_at"]))) ?></td>

                <?php if ($tab === "residents"): ?>
                <td>
                    <?= status_badge($u["status"]) ?>
                    <?php if ($u["status"] === "denied" && $u["deny_reason"]): ?>
                    <span class="sub"><?= h($u["deny_reason"]) ?></span>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    </div>
    <?= pager($page, $page < $pages, $pages) ?>
    <?php endif; ?>
</section>
</div>

<!-- ID photo viewer -->
<dialog id="idDialog" class="id-dialog">
<div class="id-dialog-head">
    <strong id="idTitle">ID photo</strong>
    <button type="button" id="idClose" class="btn-mini btn-mini-no">Close</button>
</div>
<img id="idImage" alt="Valid ID photo">
<p id="idMissing" class="id-missing" hidden>The ID photo could not be found on the server.</p>
</dialog>

<?php include("../shared/scripts.php") ?>
<script>
(function() {
    var dlg = document.getElementById("idDialog");
    var img = document.getElementById("idImage");
    var missing = document.getElementById("idMissing");
    var title = document.getElementById("idTitle");

    document.querySelectorAll(".btn-id").forEach(function(btn) {
    btn.addEventListener("click", function() {
        title.textContent = "ID photo: " + btn.dataset.name;
        missing.hidden = true;
        img.hidden = false;
        img.src = btn.dataset.photo;
        dlg.showModal();
    });
    });
    img.addEventListener("error", function() {
    img.hidden = true;
    missing.hidden = false;
    // show where the browser looked, so a wrong path is easy to spot
    missing.innerHTML = "The ID photo could not be found on the server.<br><small>Looked for: " +
        decodeURIComponent(img.getAttribute("src") || "").replace(/[<>&]/g, "") + "</small>";
    });
    document.getElementById("idClose").addEventListener("click", function() {
    dlg.close();
    });
    dlg.addEventListener("click", function(e) {
    if (e.target === dlg) dlg.close(); // click outside the box closes it
    });
})();
</script>
</body>

</html>