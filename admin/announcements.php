<?php
include("../shared/admin-guard.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_check();
    $action = $_POST["action"] ?? "";

    if ($action === "create") {
        $r = q(
            'admin',
            "CALL sp_create_announcement($1::text, $2::text, NULL)",
            [trim($_POST["title"] ?? ""), trim($_POST["body"] ?? "")]
        );
        $r === false ? flash("danger", db_error())
            : flash("success", "Announcement #" . ($r[0]["p_id"] ?? "") . " posted.");
    } elseif ($action === "delete") {
        $id = (int)($_POST["id"] ?? 0);
        q('admin', "CALL sp_delete_announcement($1::int)", [$id]) === false
            ? flash("danger", db_error())
            : flash("success", "Announcement #$id deleted.");
    }
    header("Location: announcements.php");
    exit;
}

$perPage = 8;
$page = max(1, (int)($_GET["page"] ?? 1));
$list = q('admin', "SELECT * FROM fn_list_announcements($1::int, $2::int)", [$perPage + 1, ($page - 1) * $perPage]);
$loadError = ($list === false) ? db_error() : "";
$list = $list ?: [];
$hasNext = count($list) > $perPage;
$list = array_slice($list, 0, $perPage);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Announcements";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
    <div class="container admin-page">
        <?php $active = "announcements";
        include("../shared/admin-bar.php"); ?>

        <?php if ($loadError): ?>
            <div class="alert alert-danger"><?= h($loadError) ?><br>Run <code>database/lingap_setup.sql</code> first.</div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <section class="dash-card">
                    <div class="section-heading">
                        <div class="section-icon"><i class="fa-solid fa-bullhorn"></i></div>
                        <div>
                            <h5>New announcement</h5>
                            <p>Shown to residents on their dashboard</p>
                        </div>
                    </div>
                    <form method="post" class="admin-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input name="title" class="form-control" maxlength="150" placeholder="Relief Distribution Schedule" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea name="body" class="form-control" rows="6" required
                                placeholder="Relief packs will be distributed on ... Please present your stub number."></textarea>
                        </div>
                        <button class="btn-request"><i class="fa-solid fa-paper-plane"></i> Post announcement</button>
                    </form>
                </section>
            </div>

            <div class="col-lg-7">
                <section class="dash-card">
                    <div class="section-heading">
                        <div class="section-icon"><i class="fa-solid fa-list"></i></div>
                        <div>
                            <h5>Posted announcements</h5>
                            <p>Newest first</p>
                        </div>
                    </div>

                    <?php if (empty($list)): ?>
                        <div class="empty-state">No announcements yet.</div>
                    <?php else: ?>
                        <?php foreach ($list as $a): ?>
                            <div class="post-item">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <h6 class="post-title"><?= h($a["title"]) ?></h6>
                                        <div class="post-body"><?= nl2br(h($a["body"])) ?></div>
                                        <small class="text-muted"><?= h(date("M j, Y g:i A", strtotime($a["created_at"]))) ?></small>
                                    </div>
                                    <form method="post" onsubmit="return confirm('Delete this announcement?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$a["id"] ?>">
                                        <button class="btn-mini btn-mini-no">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?= pager($page, $hasNext) ?>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </div>
    <?php include("../shared/scripts.php") ?>
</body>

</html>