<?php
include("../shared/admin-guard.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
csrf_check();
$dist   = (int)($_POST["distribution"] ?? 0);
$userId = (int)($_POST["user_id"] ?? 0);
$action = $_POST["action"] ?? "";

switch ($action) {
case "generate_all":
    $r = q('admin', "CALL sp_generate_stubs($1::int, NULL::int[], NULL)", [$dist]);
    $r === false ? flash("danger", db_error())
    : flash("success", (int)($r[0]["p_created"] ?? 0) . " stub(s) generated.");
    break;
case "generate_one":
    $r = q('admin', "CALL sp_generate_stubs($1::int, ARRAY[$2::int], NULL)", [$dist, $userId]);
    $r === false ? flash("danger", db_error())
    : flash("success", (int)($r[0]["p_created"] ?? 0) ? "Stub generated." : "No stub was generated (already has one?).");
    break;
case "send_all":
    $r = q('admin', "CALL sp_send_stubs($1::int, NULL::int[], NULL)", [$dist]);
    $r === false ? flash("danger", db_error())
    : flash("success", (int)($r[0]["p_sent"] ?? 0) . " stub(s) sent to the residents' accounts.");
    break;
case "send_one":
    $r = q('admin', "CALL sp_send_stubs($1::int, ARRAY[$2::int], NULL)", [$dist, $userId]);
    $r === false ? flash("danger", db_error())
    : flash("success", (int)($r[0]["p_sent"] ?? 0) ? "Stub sent to the resident's account." : "Nothing to send for this resident.");
    break;
case "claim":
    $r = q('admin', "CALL sp_claim_stub($1::text, NULL)", [trim($_POST["code"] ?? "")]);
    $r === false ? flash("danger", db_error())
    : flash("success", "Stub marked as claimed by " . ($r[0]["p_fullname"] ?? "the resident") . ".");
    break;
default:
    flash("danger", "Unknown action.");
}
header("Location: family-reps.php?" . clean_qs($_POST["qs"] ?? ("distribution=" . $dist)));
exit;
}

$dists = q('admin', "SELECT * FROM fn_list_distributions()");
$loadError = ($dists === false) ? db_error() : "";
$dists = $dists ?: [];

$distId = get_int("distribution") ?? (int)($dists[0]["id"] ?? 0);
$current = null;
foreach ($dists as $d) {
if ((int)$d["id"] === $distId) $current = $d;
}
if (!$current && $dists) {
$current = $dists[0];
$distId = (int)$current["id"];
}

$search  = get_text("q");
$filter  = pick("filter", ["nostub", "unsent", "sent", "claimed"]);
$perPage = 15;
$page    = max(1, (int)($_GET["page"] ?? 1));

$rows = [];
if ($current) {
$rows = q(
'admin',
"SELECT * FROM fn_family_reps($1::int, $2::text, $3::text, $4::int, $5::int)",
[$distId, $search ?: null, $filter ?: null, $perPage, ($page - 1) * $perPage]
);
if ($rows === false) {
$loadError = db_error();
$rows = [];
}
}
$total = (int)($rows[0]["total_count"] ?? 0);
$pages = max(1, (int)ceil($total / $perPage));
$qs = $_SERVER["QUERY_STRING"] ?? "";
if ($qs === "") $qs = "distribution=" . $distId;

function stub_badge(array $r): string
{
if (empty($r["stub_code"]))           return '<span class="sub">No stub</span>';
if ($r["stub_status"] === "claimed")  return '<span class="status-badge status-complete">Claimed</span>';
if (!empty($r["sent_at"]))            return '<span class="status-badge status-progress">Sent to resident</span>';
return '<span class="status-badge status-pending">Generated, not sent</span>';
}
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Family Representatives";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
<div class="container admin-page">
<?php $active = "distributions";
include("../shared/admin-bar.php"); ?>

<?php if ($loadError): ?>
    <div class="alert alert-danger"><?= h($loadError) ?><br>Run <code>database/lingap_setup.sql</code> first.</div>
<?php endif; ?>

<?php if (!$current): ?>
    <div class="dash-card">
    <div class="empty-state mb-0">No distributions yet. <a href="distributions.php">Create one first</a>.</div>
    </div>
<?php else: ?>

    <section class="dash-card mb-4">
    <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-ticket"></i></div>
        <div>
        <h5><?= h($current["title"]) ?></h5>
        <p>
            <?= h(date("M j, Y g:i A", strtotime($current["schedule"]))) ?> &middot; <?= h($current["location"]) ?>
            &middot; <?= number_format((int)$current["stubs_total"]) ?> generated,
            <?= number_format((int)$current["stubs_sent"]) ?> sent,
            <?= number_format((int)$current["stubs_claimed"]) ?> claimed
        </p>
        </div>
    </div>

    <div class="row g-3 align-items-end">
        <div class="col-lg-4">
        <form method="get" class="filter-bar mb-0">
            <div style="flex:1">
            <label for="distribution">Distribution</label>
            <select id="distribution" name="distribution" class="form-select w-100" onchange="this.form.submit()">
                <?php foreach ($dists as $d): ?>
                <option value="<?= (int)$d["id"] ?>" <?= (int)$d["id"] === $distId ? "selected" : "" ?>><?= h($d["title"]) ?></option>
                <?php endforeach; ?>
            </select>
            </div>
        </form>
        </div>

        <div class="col-lg-4">
        <form method="post" onsubmit="return confirm('Generate a stub for every approved family representative who does not have one yet?');">
            <?= csrf_field() ?>
            <input type="hidden" name="distribution" value="<?= $distId ?>">
            <input type="hidden" name="qs" value="<?= h($qs) ?>">
            <button name="action" value="generate_all" class="btn-request"><i class="fa-solid fa-ticket"></i> Generate stubs for everyone</button>
        </form>
        </div>

        <div class="col-lg-4">
        <form method="post" onsubmit="return confirm('Send all generated stubs to the residents\' accounts now?');">
            <?= csrf_field() ?>
            <input type="hidden" name="distribution" value="<?= $distId ?>">
            <input type="hidden" name="qs" value="<?= h($qs) ?>">
            <button name="action" value="send_all" class="btn-request"><i class="fa-solid fa-paper-plane"></i> Distribute all generated stubs</button>
        </form>
        </div>
    </div>

    </section>

    <section class="dash-card area-reqs">
    <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-people-roof"></i></div>
        <div>
        <h5>Family representatives</h5>
        <p><?= number_format($total) ?> found. Each approved account represents one family.</p>
        </div>
    </div>

    <form method="get" class="filter-bar">
        <input type="hidden" name="distribution" value="<?= $distId ?>">
        <div>
        <label for="q">Search name</label>
        <input id="q" name="q" class="form-control" value="<?= h($search) ?>">
        </div>
        <div>
        <label for="filter">Stub</label>
        <select id="filter" name="filter" class="form-select">
            <option value="">All</option>
            <option value="nostub" <?= $filter === "nostub" ? "selected" : "" ?>>No stub yet</option>
            <option value="unsent" <?= $filter === "unsent" ? "selected" : "" ?>>Generated, not sent</option>
            <option value="sent" <?= $filter === "sent" ? "selected" : "" ?>>Sent, not claimed</option>
            <option value="claimed" <?= $filter === "claimed" ? "selected" : "" ?>>Claimed</option>
        </select>
        </div>
        <button class="btn-mini btn-mini-ok" style="padding:10px 18px;">Filter</button>
        <a href="family-reps.php?distribution=<?= $distId ?>" class="btn-mini btn-mini-no text-decoration-none" style="padding:10px 18px;">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
        <div class="empty-state">No family representatives match.</div>
    <?php else: ?>
        <div class="table-wrap">
        <table class="admin-table">
            <thead>
            <tr>
                <th>Family representative</th>
                <th>Address</th>
                <th>Stub no.</th>
                <th>Status</th>
                <th>Update status</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                <td><strong><?= h(ucwords($r["fullname"])) ?></strong><span class="sub"><?= h($r["phone"]) ?></span></td>
                <td><?= h(ucwords($r["address"])) ?></td>
                <td><?= $r["stub_code"] ? "<strong>" . h($r["stub_code"]) . "</strong>" : "&mdash;" ?></td>
                <td>
                    <?= stub_badge($r) ?>
                    <?php if ($r["stub_status"] === "claimed" && $r["claimed_at"]): ?>
                    <span class="sub"><?= h(date("M j, g:i A", strtotime($r["claimed_at"]))) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($r["stub_code"]) && !empty($r["sent_at"]) && $r["stub_status"] !== "claimed"): ?>
                    <form method="post" class="m-0" onsubmit="return confirm('Mark this relief stub as claimed?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="distribution" value="<?= $distId ?>">
                        <input type="hidden" name="code" value="<?= h($r["stub_code"]) ?>">
                        <input type="hidden" name="qs" value="<?= h($qs) ?>">
                        <button name="action" value="claim" class="btn-mini btn-mini-ok">Mark as claimed</button>
                    </form>
                    <?php endif; ?>
                </td>
                <td class="row-actions">
                    <?php if (empty($r["stub_code"])): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="distribution" value="<?= $distId ?>">
                        <input type="hidden" name="user_id" value="<?= (int)$r["user_id"] ?>">
                        <input type="hidden" name="qs" value="<?= h($qs) ?>">
                        <button name="action" value="generate_one" class="btn-mini btn-mini-no">Generate stub</button>
                    </form>
                    <?php elseif (empty($r["sent_at"])): ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="distribution" value="<?= $distId ?>">
                        <input type="hidden" name="user_id" value="<?= (int)$r["user_id"] ?>">
                        <input type="hidden" name="qs" value="<?= h($qs) ?>">
                        <button name="action" value="send_one" class="btn-mini btn-mini-ok">Distribute stub</button>
                    </form>
                    <?php endif; ?>
                </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?= pager($page, $page < $pages, $pages) ?>
    <?php endif; ?>
    </section>
<?php endif; ?>
</div>
<?php include("../shared/scripts.php") ?>
</body>

</html>