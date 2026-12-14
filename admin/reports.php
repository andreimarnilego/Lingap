<?php
include("../shared/admin-guard.php");

$from = get_date("from") ?? date("Y-m-d", strtotime("-1 year"));
$to   = get_date("to")   ?? date("Y-m-d");
if ($from > $to) {
[$from, $to] = [$to, $from];
}

$raw = q('admin', "SELECT * FROM fn_request_report($1::date, $2::date)", [$from, $to]);
$opError = ($raw === false) ? db_error() : "";
$raw = $raw ?: [];

$statuses = ["Pending", "Approved", "Distributed", "Denied"];
$matrix = [];                      
foreach ($raw as $r) {
$matrix[$r["type_name"]][$r["status"]] = ["n" => (int)$r["total_requests"], "qty" => (int)$r["total_quantity"]];
}
$colTotals = array_fill_keys($statuses, 0);
$grandRequests = 0;
$grandDistributed = 0;

$don = q('admin', "SELECT * FROM fn_donation_report($1::date, $2::date)", [$from, $to]);
$donError = ($don === false) ? db_error() : "";
$don = $don ?: [];
$stock = q('admin', "SELECT * FROM fn_relief_types()") ?: [];

$dist = q('admin', "SELECT * FROM fn_distribution_report($1::date, $2::date)", [$from, $to]);
$distError = ($dist === false) ? db_error() : "";
$dist = $dist ?: [];

$log = q('admin', "SELECT * FROM fn_list_donations(NULL::text, NULL::int, $1::date, $2::date, 30, 0)", [$from, $to]);
$logError = ($log === false) ? db_error() : "";
$log = $log ?: [];
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Reports";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
<div class="container admin-page">
<?php $active = "reports";
include("../shared/admin-bar.php"); ?>

<section class="dash-card mb-4">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-chart-column"></i></div>
    <div>
        <h5>Reports</h5>
        <p>Pick a date range for the tables below</p>
    </div>
    </div>
    <form method="get" class="filter-bar mb-0">
    <div>
        <label for="from">From</label>
        <input id="from" type="date" name="from" class="form-control" value="<?= h($from) ?>">
    </div>
    <div>
        <label for="to">To</label>
        <input id="to" type="date" name="to" class="form-control" value="<?= h($to) ?>">
    </div>
    <button class="btn-mini btn-mini-ok" style="padding:10px 18px;">Run report</button>
    <button type="button" class="btn-mini btn-mini-no" style="padding:10px 18px;" onclick="window.print()">Print</button>
    </form>
</section>

<section class="dash-card area-reqs mb-4">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-clipboard-list"></i></div>
    <div>
        <h5>Aid request report</h5>
        <p>Requests per aid type and status, <?= h(date("M j, Y", strtotime($from))) ?> to <?= h(date("M j, Y", strtotime($to))) ?></p>
    </div>
    </div>

    <?php if ($opError): ?>
    <div class="alert alert-danger"><?= h($opError) ?></div>
    <?php elseif (empty($matrix)): ?>
    <div class="empty-state">No requests in this period.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <thead>
            <tr>
            <th>Aid type</th>
            <?php foreach ($statuses as $s): ?><th class="num"><?= $s ?></th><?php endforeach; ?>
            <th class="num">Total requests</th>
            <th class="num">Distributed qty</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($matrix as $type => $byStatus):
            $rowTotal = 0;
            foreach ($statuses as $s) {
                $n = $byStatus[$s]["n"] ?? 0;
                $rowTotal += $n;
                $colTotals[$s] += $n;
            }
            $distQty = $byStatus["Distributed"]["qty"] ?? 0;
            $grandRequests += $rowTotal;
            $grandDistributed += $distQty;
            ?>
            <tr>
                <td><strong><?= h($type) ?></strong></td>
                <?php foreach ($statuses as $s): ?>
                <td class="num"><?= number_format($byStatus[$s]["n"] ?? 0) ?></td>
                <?php endforeach; ?>
                <td class="num"><strong><?= number_format($rowTotal) ?></strong></td>
                <td class="num"><?= number_format($distQty) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
            <td>Total</td>
            <?php foreach ($statuses as $s): ?><td class="num"><?= number_format($colTotals[$s]) ?></td><?php endforeach; ?>
            <td class="num"><?= number_format($grandRequests) ?></td>
            <td class="num"><?= number_format($grandDistributed) ?></td>
            </tr>
        </tfoot>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="dash-card area-reqs mb-4">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-people-carry-box"></i></div>
    <div>
        <h5>Relief operation log</h5>
        <p>Distributions scheduled in this period and what happened to their stubs</p>
    </div>
    </div>
    <?php if ($distError): ?>
    <div class="alert alert-warning">Could not load: <?= h($distError) ?><br>Run <code>database/lingap_setup.sql</code> first.</div>
    <?php elseif (empty($dist)): ?>
    <div class="empty-state">No distributions in this period.</div>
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
            <th class="num">Not claimed</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dist as $d): ?>
            <tr>
                <td><strong><?= h($d["title"]) ?></strong><span class="sub"><?= h($d["location"]) ?></span></td>
                <td><?= h(date("M j, Y g:i A", strtotime($d["schedule"]))) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_total"]) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_sent"]) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_claimed"]) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_unclaimed"]) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="dash-card area-reqs mb-4">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
    <div>
        <h5>Donation log</h5>
        <p>Latest 30 donations received in this period</p>
    </div>
    </div>
    <?php if ($logError): ?>
    <div class="alert alert-warning">Could not load: <?= h($logError) ?></div>
    <?php elseif (empty($log)): ?>
    <div class="empty-state">No donations in this period.</div>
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
            <?php foreach ($log as $d): ?>
            <tr>
                <td><?= h(date("M j, Y", strtotime($d["received_at"]))) ?></td>
                <td><?= h($d["donor_name"]) ?></td>
                <td><?= h($d["type_name"]) ?></td>
                <td class="num"><?= number_format((int)$d["quantity"]) ?> <small><?= h($d["unit"]) ?></small></td>
                <td><?= h($d["received_by_name"] ?? "") ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<div class="row g-4">
    <div class="col-lg-7">
    <section class="dash-card area-reqs h-100">
        <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
        <div>
            <h5>Donation report</h5>
            <p>Donations received in the same period</p>
        </div>
        </div>
        <?php if ($donError): ?>
        <div class="alert alert-warning">Could not load: <?= h($donError) ?><br>Run <code>donations.sql</code> first.</div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
            <thead>
                <tr>
                <th>Aid type</th>
                <th class="num">Donations</th>
                <th class="num">Quantity received</th>
                </tr>
            </thead>
            <tbody>
                <?php $sumN = 0;
                $sumQ = 0;
                foreach ($don as $d):
                $sumN += (int)$d["donations"];
                $sumQ += (int)$d["total_quantity"]; ?>
                <tr>
                    <td><?= h($d["type_name"]) ?></td>
                    <td class="num"><?= number_format((int)$d["donations"]) ?></td>
                    <td class="num"><?= number_format((int)$d["total_quantity"]) ?> <small><?= h($d["unit"]) ?></small></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                <td>Total</td>
                <td class="num"><?= number_format($sumN) ?></td>
                <td class="num"><?= number_format($sumQ) ?></td>
                </tr>
            </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </section>
    </div>

    <div class="col-lg-5">
    <section class="dash-card h-100">
        <div class="section-heading">
        <div class="section-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
        <div>
            <h5>Relief inventory</h5>
            <p>Stock right now</p>
        </div>
        </div>
        <?php foreach ($stock as $t): ?>
        <div class="stock-row">
            <span><?= h($t["type_name"]) ?> <small>(<?= h($t["unit"]) ?>)</small></span>
            <strong><?= number_format((int)$t["stock_qty"]) ?></strong>
        </div>
        <?php endforeach; ?>
    </section>
    </div>
</div>
</div>
<?php include("../shared/scripts.php") ?>
</body>

</html>