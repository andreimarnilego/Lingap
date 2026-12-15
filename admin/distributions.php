<?php
include("../shared/admin-guard.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
csrf_check();
$action = $_POST["action"] ?? "";

if ($action === "create") {
$when = str_replace("T", " ", trim($_POST["schedule"] ?? ""));
if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $when)) {
    flash("danger", "Pick a valid date and time.");
} else {
    $rows = q(
    'admin',
    "CALL sp_create_distribution($1::text, $2::timestamp, $3::text, NULL)",
    [trim($_POST["title"] ?? ""), $when, trim($_POST["location"] ?? "")]
    );
    $rows === false
    ? flash("danger", db_error())
    : flash("success", "Distribution #" . ($rows[0]["p_id"] ?? "") . " created. Open it to generate stubs.");
}
} elseif ($action === "delete") {
$id = (int)($_POST["id"] ?? 0);
q('admin', "CALL sp_delete_distribution($1::int)", [$id]) === false
    ? flash("danger", db_error())
    : flash("success", "Distribution #$id deleted.");
}
header("Location: distributions.php");
exit;
}

$list = q('admin', "SELECT * FROM fn_list_distributions()");
$loadError = ($list === false) ? db_error() : "";
$list = $list ?: [];

$totalStubs = $totalSent = $totalClaimed = 0;
foreach ($list as $d) {
$totalStubs   += (int)$d["stubs_total"];
$totalSent    += (int)$d["stubs_sent"];
$totalClaimed += (int)$d["stubs_claimed"];
}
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
<?php $active = "distributions";
include("../shared/admin-bar.php"); ?>

<?php if ($loadError): ?>
    <div class="alert alert-danger"><?= h($loadError) ?><br>Run <code>database/lingap_setup.sql</code> first.</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
    <div class="dash-card small-card">
        <div class="metric-top"><span>Distributions</span><span class="metric-icon"><i class="fa-solid fa-people-carry-box"></i></span></div>
        <div class="metric-value"><?= number_format(count($list)) ?></div>
        <div class="metric-description">Relief operations</div>
    </div>
    </div>
    <div class="col-md-3 col-6">
    <div class="dash-card small-card">
        <div class="metric-top"><span>Stubs generated</span><span class="metric-icon"><i class="fa-solid fa-ticket"></i></span></div>
        <div class="metric-value"><?= number_format($totalStubs) ?></div>
        <div class="metric-description">All distributions</div>
    </div>
    </div>
    <div class="col-md-3 col-6">
    <div class="dash-card small-card">
        <div class="metric-top"><span>Stubs sent</span><span class="metric-icon"><i class="fa-solid fa-paper-plane"></i></span></div>
        <div class="metric-value"><?= number_format($totalSent) ?></div>
        <div class="metric-description">Visible to residents</div>
    </div>
    </div>
    <div class="col-md-3 col-6">
    <div class="dash-card small-card">
        <div class="metric-top"><span>Claimed</span><span class="metric-icon"><i class="fa-solid fa-circle-check"></i></span></div>
        <div class="metric-value"><?= number_format($totalClaimed) ?></div>
        <div class="metric-description">Relief received</div>
    </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
    <section class="dash-card">
        <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-plus"></i></div>
        <div>
            <h5>New distribution</h5>
            <p>A relief operation with a date and place</p>
        </div>
        </div>
        <form method="post" class="admin-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="mb-3">
            <label class="form-label">Title</label>
            <input name="title" class="form-control" maxlength="150" placeholder="Typhoon Relief Pack" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Date and time</label>
            <input name="schedule" type="datetime-local" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Location</label>
            <input name="location" class="form-control" maxlength="255" placeholder="Brgy. San Roque Elementary School" required>
        </div>
        <button class="btn-request"><i class="fa-solid fa-plus"></i> Create distribution</button>
        </form>
    </section>
    </div>

    <div class="col-lg-8">
    <section class="dash-card area-reqs">
        <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-people-carry-box"></i></div>
        <div>
            <h5>Distributions</h5>
            <p>Open one to generate and send stubs</p>
        </div>
        <a href="reports.php#relief-operation-log" class="btn-mini btn-mini-no text-decoration-none ms-auto">Operation log report</a>
        </div>

        <?php if (empty($list)): ?>
        <div class="empty-state">No distributions yet. Create the first one.</div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
            <thead>
                <tr>
                <th>Distribution</th>
                <th>Schedule</th>
                <th class="num">Stubs</th>
                <th class="num">Sent</th>
                <th class="num">Claimed</th>
                <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($list as $d): ?>
                <tr>
                    <td><strong><?= h(ucwords($d["title"])) ?></strong><span class="sub"><?= h(ucwords($d["location"])) ?></span></td>
                    <td><?= h(date("M j, Y", strtotime($d["schedule"]))) ?><span class="sub"><?= h(date("g:i A", strtotime($d["schedule"]))) ?></span></td>
                    <td class="num"><?= number_format((int)$d["stubs_total"]) ?></td>
                    <td class="num"><?= number_format((int)$d["stubs_sent"]) ?></td>
                    <td class="num"><?= number_format((int)$d["stubs_claimed"]) ?></td>
                    <td class="row-actions">
                    <form method="get" action="family-reps.php">
                        <input type="hidden" name="distribution" value="<?= (int)$d["id"] ?>">
                        <button class="btn-mini btn-mini-ok">Manage stubs</button>
                    </form>
                    <?php if ((int)$d["stubs_total"] === 0): ?>
                        <form method="post" onsubmit="return confirm('Delete this distribution?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$d["id"] ?>">
                        <button class="btn-mini btn-mini-no">Delete</button>
                        </form>
                    <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
    </div>
</div>
</div>
<?php include("../shared/scripts.php") ?>
</body>

</html>