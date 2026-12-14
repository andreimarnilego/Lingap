<?php
include("../shared/admin-guard.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
csrf_check();
$id     = (int)($_POST["id"] ?? 0);
$action = $_POST["action"] ?? "";
$adminId = (int)$_SESSION["user_id"];

if ($action === "accept" || $action === "decline") {
$status = $action === "accept" ? "accepted" : "declined";
$note   = trim($_POST["note"] ?? "");
$ok = q(
    'admin',
    "CALL sp_review_donation($1::int, $2::text, $3::text, $4::int)",
    [$id, $status, $note !== "" ? $note : null, $adminId]
) !== false;
$ok ? flash("success", "Donation #$id $status.") : flash("danger", db_error());
} elseif ($action === "receive") {
$items = [];
foreach (($_POST["item_id"] ?? []) as $i => $itemId) {
    $items[] = [
    "item_id"  => (int)$itemId,
    "type_id"  => ($_POST["type_id"][$i] ?? "") === "" ? null : (int)$_POST["type_id"][$i],
    "quantity" => (int)($_POST["qty"][$i] ?? 0),
    ];
}
$r = q(
    'admin',
    "CALL sp_receive_donation($1::int, $2::int, $3::jsonb, NULL)",
    [$id, $adminId, json_encode($items)]
);
$r === false
    ? flash("danger", db_error())
    : flash("success", "Donation #$id received. " . (int)($r[0]["p_recorded"] ?? 0) . " item(s) added to the inventory.");
} else {
flash("danger", "Unknown action.");
}
header("Location: donation-offers.php?" . clean_qs($_POST["qs"] ?? ("view=" . $id)));
exit;
}

$search  = get_text("q");
$status  = pick("status", ["pending", "accepted", "declined", "received"]);
$perPage = 10;
$page    = max(1, (int)($_GET["page"] ?? 1));

$rows = q(
'admin',
"SELECT * FROM fn_list_donation_offers($1::text, $2::text, $3::int, $4::int)",
[$status ?: null, $search ?: null, $perPage, ($page - 1) * $perPage]
);
$loadError = ($rows === false) ? db_error() : "";
$rows  = $rows ?: [];
$total = (int)($rows[0]["total_count"] ?? 0);
$pages = max(1, (int)ceil($total / $perPage));

$viewId = get_int("view");
$offer = null;
$items = [];
if ($viewId) {
$o = q('admin', "SELECT * FROM fn_get_donation_offer($1::int)", [$viewId]);
$offer = $o[0] ?? null;
if ($offer) {
$items = q('admin', "SELECT * FROM fn_donation_offer_items($1::int)", [$viewId]) ?: [];
}
}
$types = $offer && $offer["status"] === "accepted" ? (q('admin', "SELECT * FROM fn_relief_types()") ?: []) : [];
$qs = $_SERVER["QUERY_STRING"] ?? "";
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Website Donations";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
<div class="container admin-page">
<?php $active = "donations";
include("../shared/admin-bar.php"); ?>
<?php $tab = "offers";
include("../shared/donation-tabs.php"); ?>

<?php if ($loadError): ?>
    <div class="alert alert-danger"><?= h($loadError) ?><br>Run <code>database/lingap_setup.sql</code> first.</div>
<?php endif; ?>

<?php if ($offer): ?>
    <section class="dash-card mb-4">
    <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
        <div>
        <h5>Donation #<?= (int)$offer["id"] ?> from <?= h($offer["organization"] ?: $offer["donor_name"]) ?></h5>
        <p>Submitted <?= h(date("M j, Y g:i A", strtotime($offer["created_at"]))) ?> &middot; <?= status_badge($offer["status"]) ?></p>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
        <strong>Donor</strong><br>
        <?= h($offer["donor_name"]) ?> (<?= h($offer["donor_type"]) ?>)<br>
        <?php if ($offer["organization"]): ?><?= h($offer["organization"]) ?><br><?php endif; ?>
        <?= h($offer["email"]) ?><br><?= h($offer["phone"]) ?>
        </div>
        <div class="col-md-4">
        <strong>How it will be handed over</strong><br>
        <?= h(ucfirst($offer["method"])) ?><br>
        <?php if ($offer["dropoff_location"]): ?>Drop-off: <?= h($offer["dropoff_location"]) ?><br><?php endif; ?>
        <?php if ($offer["pickup_address"]): ?>Pick-up: <?= h($offer["pickup_address"]) ?><br><?php endif; ?>
        <?= h(date("M j, Y", strtotime($offer["preferred_date"]))) ?>, <?= h($offer["preferred_time"]) ?>
        </div>
        <div class="col-md-4">
        <strong>Notes</strong><br>
        <?= $offer["note"] ? nl2br(h($offer["note"])) : '<span class="text-muted">None</span>' ?>
        <?php if ($offer["admin_note"]): ?>
            <br><br><strong>Admin note</strong><br><?= nl2br(h($offer["admin_note"])) ?>
        <?php endif; ?>
        </div>
    </div>

    <?php if ($offer["status"] === "accepted"): ?>
        <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="receive">
        <input type="hidden" name="id" value="<?= (int)$offer["id"] ?>">
        <input type="hidden" name="qs" value="<?= h($qs) ?>">
        <div class="table-wrap">
            <table class="admin-table">
            <thead>
                <tr>
                <th>Item</th>
                <th>Promised</th>
                <th>Received qty</th>
                <th>Add to inventory as</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td>
                    <strong><?= h($it["category"]) ?></strong>
                    <?php if ($it["sub_categories"]): ?><span class="sub"><?= h($it["sub_categories"]) ?></span><?php endif; ?>
                    <?php if ($it["details"]): ?><span class="sub"><?= h($it["details"]) ?></span><?php endif; ?>
                    </td>
                    <td><?= (int)$it["quantity"] ?> <?= h($it["unit"]) ?></td>
                    <td>
                    <input type="hidden" name="item_id[]" value="<?= (int)$it["id"] ?>">
                    <input type="number" name="qty[]" min="1" max="100000" value="<?= (int)$it["quantity"] ?>" class="form-control form-control-sm" style="width:110px">
                    </td>
                    <td>
                    <select name="type_id[]" class="form-select form-select-sm">
                        <option value="">Skip (not for inventory)</option>
                        <?php foreach ($types as $t): ?>
                        <option value="<?= (int)$t["type_id"] ?>" <?= (int)($it["suggested_type_id"] ?? 0) === (int)$t["type_id"] ? "selected" : "" ?>>
                            <?= h($t["type_name"]) ?> (<?= h($t["unit"]) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            </table>
        </div>
        <button class="btn-request mt-3" style="max-width:340px"><i class="fa-solid fa-box-open"></i> Mark received and add to inventory</button>
        </form>
    <?php else: ?>
        <div class="table-wrap">
        <table class="admin-table">
            <thead>
            <tr>
                <th>Item</th>
                <th>Quantity</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                <td>
                    <strong><?= h($it["category"]) ?></strong>
                    <?php if ($it["sub_categories"]): ?><span class="sub"><?= h($it["sub_categories"]) ?></span><?php endif; ?>
                    <?php if ($it["details"]): ?><span class="sub"><?= h($it["details"]) ?></span><?php endif; ?>
                </td>
                <td><?= (int)$it["quantity"] ?> <?= h($it["unit"]) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <?php if (in_array($offer["status"], ["pending", "accepted"], true)): ?>
        <div class="row-actions mt-3">
        <?php if ($offer["status"] === "pending"): ?>
            <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$offer["id"] ?>">
            <input type="hidden" name="qs" value="<?= h($qs) ?>">
            <input name="note" class="form-control" placeholder="Note to the donor (optional)" maxlength="200" style="min-width:240px">
            <button name="action" value="accept" class="btn-mini btn-mini-ok">Accept donation</button>
            </form>
        <?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$offer["id"] ?>">
            <input type="hidden" name="qs" value="<?= h($qs) ?>">
            <input name="note" class="form-control" placeholder="Reason for declining" maxlength="200" style="min-width:240px" required>
            <button name="action" value="decline" class="btn-mini btn-mini-no">Decline</button>
        </form>
        </div>
    <?php endif; ?>

    <div class="mt-3"><a href="donation-offers.php?<?= h(qs(["view" => null])) ?>" class="dashboard-link"><i class="fa-solid fa-arrow-left"></i> Back to the list</a></div>
    </section>
<?php elseif ($viewId): ?>
    <div class="alert alert-warning">Donation #<?= (int)$viewId ?> was not found.</div>
<?php endif; ?>

<section class="dash-card area-reqs">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-globe"></i></div>
    <div>
        <h5>Donations from the website</h5>
        <p><?= number_format($total) ?> found. Open one to accept it, or to record what arrived.</p>
    </div>
    </div>

    <form method="get" class="filter-bar">
    <div>
        <label for="q">Donor or organization</label>
        <input id="q" name="q" class="form-control" value="<?= h($search) ?>">
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status" class="form-select">
        <option value="">All</option>
        <?php foreach (["pending", "accepted", "received", "declined"] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? "selected" : "" ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
        </select>
    </div>
    <button class="btn-mini btn-mini-ok" style="padding:10px 18px;">Filter</button>
    <a href="donation-offers.php" class="btn-mini btn-mini-no text-decoration-none" style="padding:10px 18px;">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
    <div class="empty-state">No website donations match.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <thead>
            <tr>
            <th>#</th>
            <th>Donor</th>
            <th>Hand-over</th>
            <th>Items</th>
            <th>Submitted</th>
            <th>Status</th>
            <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $d): ?>
            <tr>
                <td><?= (int)$d["id"] ?></td>
                <td>
                <strong><?= h($d["organization"] ?: $d["donor_name"]) ?></strong>
                <span class="sub"><?= h($d["donor_name"]) ?> &middot; <?= h($d["phone"]) ?></span>
                </td>
                <td>
                <?= h(ucfirst($d["method"])) ?>
                <span class="sub"><?= h(date("M j, Y", strtotime($d["preferred_date"]))) ?>, <?= h($d["preferred_time"]) ?></span>
                </td>
                <td><?= (int)$d["item_count"] ?> item(s)<span class="sub">total qty <?= number_format((int)$d["total_qty"]) ?></span></td>
                <td><?= h(date("M j, Y", strtotime($d["created_at"]))) ?></td>
                <td><?= status_badge($d["status"]) ?></td>
                <td>
                <a class="btn-mini btn-mini-ok text-decoration-none" href="donation-offers.php?<?= h(qs(["view" => (int)$d["id"]])) ?>">Open</a>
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