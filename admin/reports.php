<?php
include("../shared/admin-guard.php");

$from = get_date("from") ?? date("Y-m-d", strtotime("-1 year"));
$to   = get_date("to")   ?? date("Y-m-d");
if ($from > $to) {
[$from, $to] = [$to, $from];
}

$raw = q('admin', "SELECT * FROM fn_emergency_request_report($1::date, $2::date)", [$from, $to]);
$requestReportError = ($raw === false) ? db_error() : "";
$raw = $raw ?: [];
$requestTotal = array_sum(array_map(static function ($r) {
    return (int)$r["total_requests"];
}, $raw));

$requestPage = max(1, (int)($_GET["page"] ?? 1));
$requestPageSize = 50;
$requestLog = q(
    'admin',
    "SELECT * FROM fn_admin_emergency_requests(NULL::text, NULL::text, NULL::text, $1::date, $2::date,
                                              'date', 'DESC', $3::int, $4::int)",
    [$from, $to, $requestPageSize + 1, ($requestPage - 1) * $requestPageSize]
);
$requestLogError = ($requestLog === false) ? db_error() : "";
$requestLog = $requestLog ?: [];
$requestLogHasNext = count($requestLog) > $requestPageSize;
$requestLog = array_slice($requestLog, 0, $requestPageSize);

$don = q('admin', "SELECT * FROM fn_donation_report($1::date, $2::date)", [$from, $to]);
$donError = ($don === false) ? db_error() : "";
$don = $don ?: [];
$stock = q('admin', "SELECT * FROM fn_relief_types()") ?: [];

$dist = q('admin', "SELECT * FROM fn_distribution_report($1::date, $2::date)", [$from, $to]);
$distError = ($dist === false) ? db_error() : "";
$dist = $dist ?: [];

$distributionPage = max(1, (int)($_GET["distribution_page"] ?? 1));
$distributionPageSize = 50;
$distributionLog = q(
    'admin',
    "SELECT * FROM fn_distribution_stub_log($1::date, $2::date, $3::int, $4::int)",
    [$from, $to, $distributionPageSize + 1, ($distributionPage - 1) * $distributionPageSize]
);
$distributionLogError = ($distributionLog === false) ? db_error() : "";
$distributionLog = $distributionLog ?: [];
$distributionLogHasNext = count($distributionLog) > $distributionPageSize;
$distributionLog = array_slice($distributionLog, 0, $distributionPageSize);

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

<section class="dash-card area-reqs mb-4" id="aid-request-report">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-clipboard-list"></i></div>
    <div>
        <h5>Emergency request report</h5>
        <p>Requests by need, urgency and status, <?= h(date("M j, Y", strtotime($from))) ?> to <?= h(date("M j, Y", strtotime($to))) ?></p>
    </div>
    </div>

    <?php if ($requestReportError): ?>
    <div class="alert alert-danger"><?= h($requestReportError) ?><br>Run <code>database/lingap_setup.sql</code> first.</div>
    <?php elseif (empty($raw)): ?>
    <div class="empty-state">No requests in this period.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <thead>
            <tr>
            <th>Type of need</th>
            <th>Urgency</th>
            <th>Status</th>
            <th class="num">Requests</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($raw as $r): ?>
            <tr>
                <td><strong><?= h($r["need_type"]) ?></strong></td>
                <td><?= h($r["urgency"]) ?></td>
                <td><?= status_badge($r["status"]) ?></td>
                <td class="num"><?= number_format((int)$r["total_requests"]) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
            <td colspan="3">Total emergency requests</td>
            <td class="num"><?= number_format($requestTotal) ?></td>
            </tr>
        </tfoot>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="dash-card area-reqs mb-4" id="aid-request-log">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
    <div>
        <h5>Emergency request log</h5>
        <p>Individual requests from <?= h(date("M j, Y", strtotime($from))) ?> to <?= h(date("M j, Y", strtotime($to))) ?></p>
    </div>
    </div>
    <?php if ($requestLogError): ?>
    <div class="alert alert-warning">Could not load: <?= h($requestLogError) ?><br>Run <code>database/lingap_setup.sql</code> first.</div>
    <?php elseif (empty($requestLog)): ?>
    <div class="empty-state">No emergency requests in this period.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <thead>
            <tr>
            <th>#</th>
            <th>Resident / Contact</th>
            <th>Need / Urgency</th>
            <th>Description</th>
            <th>Location</th>
            <th>Requested</th>
            <th>Status / barangay note</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($requestLog as $r): ?>
            <tr>
                <td><?= (int)$r["request_id"] ?></td>
                <td><strong><?= h($r["resident_name"]) ?></strong><span class="sub"><?= h($r["contact"]) ?></span></td>
                <td><?= h($r["need_type"]) ?><span class="sub"><?= h($r["urgency"]) ?> urgency</span></td>
                <td><?= nl2br(h($r["description"])) ?></td>
                <td><?= h($r["location"]) ?></td>
                <td><?= h(date("M j, Y g:i A", strtotime($r["created_at"]))) ?></td>
                <td>
                    <?= status_badge($r["status"]) ?>
                    <?php if ($r["admin_note"]): ?>
                        <span class="sub"><?= nl2br(h($r["admin_note"])) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    </div>
    <?= pager($requestPage, $requestLogHasNext) ?>
    <?php endif; ?>
</section>

<section class="dash-card area-reqs mb-4" id="relief-operation-log">
    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid fa-people-carry-box"></i></div>
    <div>
        <h5>Relief operation log</h5>
        <p>Distributions scheduled in this period and what happened to their stubs</p>
    </div>
    </div>
    <?php if ($distError): ?>
    <div class="alert alert-warning">Could not load: <?= h($distError) ?><br>Run <code>database/lingap_stub.sql</code> first.</div>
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
            <th class="num">Not sent</th>
            <th class="num">Claimed</th>
            <th class="num">Sent, not claimed</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dist as $d): ?>
            <tr>
                <td><strong><?= h($d["title"]) ?></strong><span class="sub"><?= h($d["location"]) ?></span></td>
                <td><?= h(date("M j, Y g:i A", strtotime($d["schedule"]))) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_total"]) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_sent"]) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_total"] - (int)$d["stubs_sent"]) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_claimed"]) ?></td>
                <td class="num"><?= number_format((int)$d["stubs_unclaimed"]) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="section-heading mt-4">
    <div class="section-icon"><i class="fa-solid fa-ticket"></i></div>
    <div>
        <h5>Stub transaction log</h5>
        <p>Generated stubs, distribution times, and claim outcomes</p>
    </div>
    </div>
    <?php if ($distributionLogError): ?>
    <div class="alert alert-warning">Could not load: <?= h($distributionLogError) ?><br>Run <code>database/lingap_stub.sql</code> first.</div>
    <?php elseif (empty($distributionLog)): ?>
    <div class="empty-state">No stub transactions in this period.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <thead>
            <tr>
            <th>Distribution</th>
            <th>Resident / Contact</th>
            <th>Stub code</th>
            <th>Status</th>
            <th>Sent at</th>
            <th>Claimed at</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($distributionLog as $r): ?>
            <?php
            $hasStub = $r["stub_id"] !== null;
            $isClaimed = $hasStub && $r["stub_status"] === "claimed";
            $isSent = $hasStub && !empty($r["sent_at"]);
            $stubState = !$hasStub ? "No stub generated"
                : ($isClaimed ? "Claimed" : ($isSent ? "Sent, not claimed" : "Generated, not sent"));
            $stubStateClass = !$hasStub ? "status-pending"
                : ($isClaimed ? "status-complete" : ($isSent ? "status-progress" : "status-pending"));
            ?>
            <tr>
                <td>
                    <strong><?= h($r["distribution_title"]) ?></strong>
                    <span class="sub">#<?= (int)$r["distribution_id"] ?> | <?= h($r["location"]) ?></span>
                    <span class="sub"><?= h(date("M j, Y g:i A", strtotime($r["schedule"]))) ?></span>
                </td>
                <td>
                    <?php if ($hasStub): ?>
                    <strong><?= h($r["resident_name"] ?? "") ?></strong>
                    <span class="sub"><?= h($r["resident_phone"] ?? "") ?></span>
                    <?php else: ?>
                    <span class="sub">No resident assigned</span>
                    <?php endif; ?>
                </td>
                <td><?= $hasStub ? h($r["stub_code"]) : "-" ?></td>
                <td><span class="status-badge <?= h($stubStateClass) ?>"><?= h($stubState) ?></span></td>
                <td><?= !empty($r["sent_at"]) ? h(date("M j, Y g:i A", strtotime($r["sent_at"]))) : "Not sent" ?></td>
                <td><?= !empty($r["claimed_at"]) ? h(date("M j, Y g:i A", strtotime($r["claimed_at"]))) : "Not claimed" ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
    </div>
    <div class="pager">
        <?= $distributionPage > 1
            ? '<a class="dashboard-link" href="?' . h(qs(["distribution_page" => $distributionPage - 1])) . '#relief-operation-log"><i class="fa-solid fa-arrow-left"></i> Previous</a>'
            : "<span></span>" ?>
        <span>Page <?= $distributionPage ?></span>
        <?= $distributionLogHasNext
            ? '<a class="dashboard-link" href="?' . h(qs(["distribution_page" => $distributionPage + 1])) . '#relief-operation-log">Next <i class="fa-solid fa-arrow-right"></i></a>'
            : "<span></span>" ?>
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