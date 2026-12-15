<?php
include("../shared/admin-guard.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_check();
    $id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST["status"] ?? "";
    $adminNote = $_POST["admin_note"] ?? "";

    if ($id === false || $id < 1 || !in_array($status, ["pending", "in progress", "resolved"], true) || !is_string($adminNote)) {
        flash("danger", "Invalid emergency request update.");
    } else {
        $ok = q(
            'admin',
            "CALL sp_update_emergency_request($1::int, $2::text, $3::text)",
            [$id, $status, trim($adminNote)]
        ) !== false;
        $ok ? flash("success", "Emergency request #$id updated.") : flash("danger", db_error());
    }
    $query = $_POST["qs"] ?? "";
    header("Location: requests.php?" . (is_string($query) ? clean_qs($query) : ""));
    exit;
}

$search  = get_text("q");
$status  = pick("status", ["pending", "in progress", "resolved"]);
$urgency = pick("urgency", ["Low", "High", "Critical"]);
$from    = get_date("from");
$to      = get_date("to");
$sort    = pick("sort", ["date", "status", "urgency", "resident"], "date");
$dir     = pick("dir", ["ASC", "DESC"], "DESC");
$perPage = 15;
$page    = max(1, (int)($_GET["page"] ?? 1));

$rows = q(
    'admin',
    "SELECT * FROM fn_admin_emergency_requests($1::text, $2::text, $3::text, $4::date, $5::date, $6::text, $7::text, $8::int, $9::int)",
    [$search ?: null, $status ?: null, $urgency ?: null, $from, $to, $sort, $dir, $perPage + 1, ($page - 1) * $perPage]
);
$loadError = ($rows === false) ? db_error() : "";
$rows    = $rows ?: [];
$hasNext = count($rows) > $perPage;
$rows    = array_slice($rows, 0, $perPage);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Emergency Requests";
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
                    <h5>Emergency assistance requests</h5>
                    <p>Review resident requests and update their status and barangay note.</p>
                </div>
                <a href="reports.php#aid-request-log" class="btn-mini btn-mini-no text-decoration-none ms-auto">Request log report</a>
            </div>

            <form method="get" class="filter-bar">
                <div>
                    <label for="q">Search requests</label>
                    <input id="q" name="q" class="form-control" value="<?= h($search) ?>" placeholder="Resident, need, description, or location">
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All</option>
                        <?php foreach (["pending" => "Pending", "in progress" => "In progress", "resolved" => "Resolved"] as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= $status === $value ? "selected" : "" ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="urgency">Urgency</label>
                    <select id="urgency" name="urgency" class="form-select">
                        <option value="">All</option>
                        <?php foreach (["Low", "High", "Critical"] as $level): ?>
                            <option value="<?= h($level) ?>" <?= $urgency === $level ? "selected" : "" ?>><?= h($level) ?></option>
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
                                <th><?= sort_link("Resident", "resident", $sort, $dir) ?></th>
                                <th>Need / urgency</th>
                                <th>Description</th>
                                <th>Location</th>
                                <th><?= sort_link("Requested", "date", $sort, $dir) ?></th>
                                <th><?= sort_link("Status", "status", $sort, $dir) ?></th>
                                <th>Barangay note / action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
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
                                    <td>
                                        <form method="post" class="admin-form" style="min-width:220px;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="qs" value="<?= h($_SERVER["QUERY_STRING"] ?? "") ?>">
                                            <input type="hidden" name="id" value="<?= (int)$r["request_id"] ?>">
                                            <?php if (strtolower($r["status"]) === "resolved"): ?>
                                                <input type="hidden" name="status" value="resolved">
                                                <div class="small text-muted mb-1">Resolved</div>
                                            <?php else: ?>
                                                <select name="status" class="form-select mb-2" aria-label="Status for request #<?= (int)$r["request_id"] ?>">
                                                    <?php if (strtolower($r["status"]) === "pending"): ?>
                                                        <option value="pending" selected>Pending</option>
                                                    <?php endif; ?>
                                                    <option value="in progress" <?= strtolower($r["status"]) === "in progress" ? "selected" : "" ?>>In progress</option>
                                                    <option value="resolved">Resolved</option>
                                                </select>
                                            <?php endif; ?>
                                            <textarea name="admin_note" class="form-control mb-2" rows="2" maxlength="2000" placeholder="Note for resident"><?= h($r["admin_note"] ?? "") ?></textarea>
                                            <button class="btn-mini btn-mini-ok">Save update</button>
                                        </form>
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