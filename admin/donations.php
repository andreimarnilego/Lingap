<?php
include("../shared/admin-guard.php");
if ($_SERVER["REQUEST_METHOD"] === "POST") {
csrf_check();
$rows = q(
'admin',
"CALL sp_add_donation($1::text, $2::int, $3::int, $4::text, $5::int, NULL)",
[
    trim($_POST["donor"] ?? ""),
    (int)($_POST["type_id"] ?? 0),
    (int)($_POST["quantity"] ?? 0),
    trim($_POST["notes"] ?? "") ?: null,
    (int)$_SESSION["user_id"],
]
);
if ($rows === false) {
flash("danger", db_error());
} else {
flash("success", "Donation #" . ($rows[0]["p_donation_id"] ?? "") . " recorded. Inventory updated.");
}
header("Location: donations.php");
exit;
}

$search  = get_text("q");
$typeId  = get_int("type");
$perPage = 10;
$page    = max(1, (int)($_GET["page"] ?? 1));

$list = q(
'admin',
"SELECT * FROM fn_list_donations($1::text, $2::int, NULL::date, NULL::date, $3::int, $4::int)",
[$search ?: null, $typeId, $perPage + 1, ($page - 1) * $perPage]
);
$listError = ($list === false) ? db_error() : "";
$list    = $list ?: [];
$hasNext = count($list) > $perPage;
$list    = array_slice($list, 0, $perPage);

$types = q('admin', "SELECT * FROM fn_relief_types()") ?: [];
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Donations";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
<div class="container admin-page">
<?php $active = "donations";
include("../shared/admin-bar.php"); ?>
<?php $tab = "records";
include("../shared/donation-tabs.php"); ?>

<?php if ($listError): ?>
    <div class="alert alert-warning">
    The donations list could not be loaded: <?= h($listError) ?><br>
    Run <code>donations.sql</code> on the database first.
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
    <section class="dash-card mb-4">
        <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
        <div>
            <h5>Record a donation</h5>
            <p>Adds to the relief inventory</p>
        </div>
        </div>
        <form method="post" class="admin-form">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label">Donor</label>
            <input name="donor" class="form-control" maxlength="100" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Aid type</label>
            <select name="type_id" class="form-select" required>
            <?php foreach ($types as $t): ?>
                <option value="<?= (int)$t["type_id"] ?>"><?= h($t["type_name"]) ?> (<?= h($t["unit"]) ?>)</option>
            <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Quantity</label>
            <input name="quantity" type="number" min="1" max="100000" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Notes (optional)</label>
            <input name="notes" class="form-control" maxlength="255">
        </div>
        <button class="btn-request"><i class="fa-solid fa-plus"></i> Save donation</button>
        </form>
    </section>

    <section class="dash-card">
        <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
        <div>
            <h5>Relief inventory</h5>
            <p>Current stock</p>
        </div>
        </div>
        <?php foreach ($types as $t): ?>
        <div class="stock-row">
            <span><?= h($t["type_name"]) ?> <small>(<?= h($t["unit"]) ?>)</small></span>
            <span>
            <strong><?= number_format((int)$t["stock_qty"]) ?></strong>
            <?php if ((int)$t["stock_qty"] < 500): ?>
                <span class="status-badge status-pending">Low</span>
            <?php endif; ?>
            </span>
        </div>
        <?php endforeach; ?>
    </section>
    </div>

    <div class="col-lg-8">
    <section class="dash-card area-reqs">
        <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-list"></i></div>
        <div>
            <h5>Donations</h5>
            <p>Latest first</p>
        </div>
        </div>

        <form method="get" class="filter-bar">
        <div>
            <label for="q">Donor</label>
            <input id="q" name="q" class="form-control" value="<?= h($search) ?>">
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
        <button class="btn-mini btn-mini-ok" style="padding:10px 18px;">Filter</button>
        <a href="donations.php" class="btn-mini btn-mini-no text-decoration-none" style="padding:10px 18px;">Reset</a>
        </form>

        <?php if (empty($list)): ?>
        <div class="empty-state">No donations recorded yet.</div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
            <thead>
                <tr>
                <th>Date</th>
                <th>Donor</th>
                <th>Aid</th>
                <th class="num">Qty</th>
                <th>Received by</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($list as $d): ?>
                <tr>
                    <td><?= h(date("M j, Y", strtotime($d["received_at"]))) ?></td>
                    <td><?= h($d["donor_name"]) ?>
                    <?php if ($d["notes"]): ?><span class="sub"><?= h($d["notes"]) ?></span><?php endif; ?>
                    </td>
                    <td><?= h($d["type_name"]) ?></td>
                    <td class="num"><?= number_format((int)$d["quantity"]) ?> <small><?= h($d["unit"]) ?></small></td>
                    <td><?= h($d["received_by_name"] ?? "") ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            </table>
        </div>
        <?= pager($page, $hasNext) ?>
        <?php endif; ?>
    </section>
    </div>
</div>
</div>
<?php include("../shared/scripts.php") ?>
</body>

</html>