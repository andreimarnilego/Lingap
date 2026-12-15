<?php
include("../shared/admin-guard.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_check();
    $action = $_POST["action"] ?? "";
    $id = (int)($_POST["id"] ?? 0);
    $reply = $_POST["reply"] ?? "";

    if ($action !== "reply") {
        flash("danger", "Unknown action.");
    } elseif (!is_string($reply) || trim($reply) === "") {
        flash("danger", "Enter a reply before submitting.");
    } else {
        $ok = q('admin', "CALL sp_reply_feedback($1::bigint, $2::text)", [$id, trim($reply)]) !== false;
        $ok ? flash("success", "Your reply has been sent to the resident.") : flash("danger", db_error());
    }

    $query = $_POST["qs"] ?? "";
    header("Location: feedback.php?" . (is_string($query) ? clean_qs($query) : ""));
    exit;
}

$search = get_text("q");
$status = pick("status", ["pending", "replied"]);
$perPage = 10;
$page = max(1, (int)($_GET["page"] ?? 1));
$rows = q(
    'admin',
    "SELECT * FROM fn_admin_feedback($1::text, $2::text, $3::int, $4::int)",
    [$search ?: null, $status ?: null, $perPage + 1, ($page - 1) * $perPage]
);
$loadError = ($rows === false) ? db_error() : "";
$rows = $rows ?: [];
$hasNext = count($rows) > $perPage;
$rows = array_slice($rows, 0, $perPage);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Resident Feedback";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
<div class="container admin-page">
    <?php $active = "feedback";
    include("../shared/admin-bar.php"); ?>

    <?php if ($loadError): ?>
        <div class="alert alert-danger"><?= h($loadError) ?><br>Run <code>database/lingap_setup.sql</code> first.</div>
    <?php endif; ?>

    <section class="dash-card area-reqs">
        <div class="section-heading">
            <div class="section-icon"><i class="fa-solid fa-comments"></i></div>
            <div>
                <h5>Resident feedback</h5>
                <p>Review submissions and send replies that residents can see in their Feedback history.</p>
            </div>
        </div>

        <form method="get" class="filter-bar">
            <div>
                <label for="q">Search feedback</label>
                <input id="q" name="q" class="form-control" value="<?= h($search) ?>" placeholder="Resident, category, or message">
            </div>
            <div>
                <label for="status">Review status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All</option>
                    <option value="pending" <?= $status === "pending" ? "selected" : "" ?>>Awaiting reply</option>
                    <option value="replied" <?= $status === "replied" ? "selected" : "" ?>>Replied</option>
                </select>
            </div>
            <button class="btn-mini btn-mini-ok" style="padding:10px 18px;">Filter</button>
            <a href="feedback.php" class="btn-mini btn-mini-no text-decoration-none" style="padding:10px 18px;">Reset</a>
        </form>

        <?php if (!$loadError && empty($rows)): ?>
            <div class="empty-state">No feedback matches these filters.</div>
        <?php elseif (!$loadError): ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Category</th>
                            <th>Feedback</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Reply</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $fb): ?>
                            <?php $hasReply = trim((string)$fb["reply"]) !== ""; ?>
                            <tr>
                                <td><strong><?= h($fb["resident_name"]) ?></strong><span class="sub">#<?= (int)$fb["feedback_id"] ?></span></td>
                                <td><?= h($fb["category"]) ?></td>
                                <td><?= nl2br(h($fb["message"])) ?></td>
                                <td><?= h(date("M j, Y g:i A", strtotime($fb["created_at"]))) ?></td>
                                <td>
                                    <span class="status-badge <?= $hasReply ? "status-complete" : "status-pending" ?>">
                                        <?= $hasReply ? "Replied" : "Awaiting reply" ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" class="admin-form" style="min-width:260px;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reply">
                                        <input type="hidden" name="id" value="<?= (int)$fb["feedback_id"] ?>">
                                        <input type="hidden" name="qs" value="<?= h($_SERVER["QUERY_STRING"] ?? "") ?>">
                                        <textarea name="reply" class="form-control" rows="3" maxlength="2000" aria-label="Reply to <?= h($fb["resident_name"]) ?>" required><?= h($fb["reply"] ?? "") ?></textarea>
                                        <button class="btn-mini btn-mini-ok mt-2"><?= $hasReply ? "Update reply" : "Send reply" ?></button>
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
