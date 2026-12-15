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
case "update_role":
    $role = $_POST["role"] ?? "";
    if (!is_string($role) || !in_array($role, ["resident", "family_rep"], true)) {
        $GLOBALS["db_err"] = "Select a valid resident role.";
    } else {
        $ok = q('admin', "CALL sp_update_user_role($1::int, $2::text)", [$id, $role]) !== false;
        $msg = "Account #$id role updated to " . ($role === "family_rep" ? "Family Representative" : "Resident") . ".";
    }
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

$view    = pick("view", ["all", "accounts"], "all");
$search  = get_text("q");
$status  = pick("status", ["pending", "approved", "denied"]);
$sort    = pick("sort", $view === "all" ? ["name", "date"] : ["name", "date", "status"], $view === "all" ? "name" : "date");
$dir     = pick("dir", ["ASC", "DESC"], $view === "all" ? "ASC" : "DESC");
$perPage = 10;
$page    = max(1, (int)($_GET["page"] ?? 1));

$rows = $view === "all"
    ? q(
        'admin',
        "SELECT * FROM fn_search_residents($1::text, $2::text, $3::text, $4::int, $5::int)",
        [$search ?: null, $sort, $dir, $perPage, ($page - 1) * $perPage]
    )
    : q(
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
    <nav class="admin-subnav" aria-label="Residents submodules">
    <a href="users.php?view=all" class="<?= $view === "all" ? "active" : "" ?>">All residents</a>
    <a href="users.php?view=accounts" class="<?= $view === "accounts" ? "active" : "" ?>">Lingap Accounts</a>
    </nav>

    <?php if ($view === "all"): ?>
    <div class="mb-3 text-end">
        <a href="resident-details.php" class="btn-mini btn-mini-ok text-decoration-none"><i class="fa-solid fa-user-plus"></i> Add resident</a>
    </div>
    <?php endif; ?>

    <div class="section-heading">
    <div class="section-icon"><i class="fa-solid <?= $tab === "accounts" ? "fa-id-card" : "fa-people-roof" ?>"></i></div>
    <div>
        <h5><?= $view === "accounts" ? "Lingap Accounts" : "All residents" ?></h5>
        <p>
        <?php if ($view === "accounts"): ?>
            Review resident ID photos and manage roles for approved accounts.
        <?php else: ?>
            <?= number_format($total) ?> resident record<?= $total === 1 ? "" : "s" ?> found.
        <?php endif; ?>
        </p>
    </div>
    </div>

    <form method="get" class="filter-bar">
    <input type="hidden" name="view" value="<?= h($view) ?>">
    <div>
        <label for="q">Search name</label>
        <input id="q" name="q" class="form-control" value="<?= h($search) ?>" placeholder="e.g. Cruz">
    </div>
    <?php if ($view === "accounts"): ?>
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
    <a href="users.php?view=<?= h($view) ?>" class="btn-mini btn-mini-no text-decoration-none" style="padding:10px 18px;">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
    <div class="empty-state">
        <?= $tab === "accounts" ? "No Lingap accounts match these filters." : "No residents match these filters." ?>
    </div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
        <?php if ($view === "all"): ?>
        <thead>
            <tr>
            <th><?= sort_link("Full name", "name", $sort, $dir) ?></th>
            <th>Date of birth / age</th>
            <th>Place of birth</th>
            <th>Sex / gender</th>
            <th>Civil status</th>
            <th>Citizenship / nationality</th>
            <th>Complete address</th>
            <th>Date moved in / length of stay</th>
            <th>Residency status / tenure</th>
            <th>Household head / landlord</th>
            <th>Resident details</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $u): ?>
            <tr>
                <td>
                <?php if (!empty($u["first_name"]) && !empty($u["last_name"])): ?>
                    <strong><?= h(implode(" ", array_filter([$u["last_name"] . ",", $u["first_name"], $u["middle_name"], $u["name_suffix"]]))) ?></strong>
                <?php else: ?>
                    <strong><?= h($u["fullname"]) ?></strong>
                <?php endif; ?>
                </td>
                <?php
                $age = !empty($u["date_of_birth"])
                    ? (new DateTime($u["date_of_birth"]))->diff(new DateTime("today"))->y
                    : null;
                ?>
                <td><?= $u["date_of_birth"] ? h(date("F j, Y", strtotime($u["date_of_birth"]))) . "<span class=\"sub\">" . h((string)$age) . " years old</span>" : "Not recorded" ?></td>
                <td><?= h(implode(", ", array_filter([$u["birth_city"], $u["birth_province"]]))) ?: "Not recorded" ?></td>
                <td><?= h($u["sex_gender"]) ?: "Not recorded" ?></td>
                <td><?= h($u["civil_status"]) ?: "Not recorded" ?></td>
                <td><?= h($u["citizenship"]) ?: "Not recorded" ?></td>
                <td><?= h(implode(", ", array_filter([
                    $u["house_lot_unit"], $u["block_building"], $u["street_name"],
                    $u["purok_zone_sitio"], $u["subdivision_village"], $u["barangay"],
                    $u["city_municipality"], $u["province"]
                ]))) ?: "Not recorded" ?></td>
                <td>
                <?php if ($u["moved_in"]): ?>
                    <?= h(date("F Y", strtotime($u["moved_in"]))) ?>
                    <?php $stay = (new DateTime($u["moved_in"]))->diff(new DateTime("today")); ?>
                    <span class="sub"><?= (int)$stay->y ?> year<?= $stay->y === 1 ? "" : "s" ?>, <?= (int)$stay->m ?> month<?= $stay->m === 1 ? "" : "s" ?></span>
                <?php else: ?>
                    Not recorded
                <?php endif; ?>
                </td>
                <td><?= h($u["residency_tenure"]) ?: "Not recorded" ?></td>
                <td><?= h($u["household_head_landlord"]) ?: "Not recorded" ?></td>
                <td><a class="btn-mini btn-mini-ok text-decoration-none" href="resident-details.php?id=<?= (int)$u["resident_id"] ?>">Edit details</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <?php else: ?>
        <thead>
            <tr>
            <th><?= sort_link("Name", "name", $sort, $dir) ?></th>
            <th>Contact</th>
            <th>ID photo</th>
            <th>Role</th>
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
                <td><strong><?= h($u["fullname"]) ?></strong><span class="sub">ID #<?= (int)$u["id"] ?></span></td>
                <td><?= h($u["email"]) ?><span class="sub"><?= h($u["phone"]) ?></span></td>
                <td>
                <?php if (!empty($u["id_photo"])): ?>
                    <a href="../<?= h($u["id_photo"]) ?>" target="_blank" rel="noopener">
                    <img class="resident-id-thumb" src="../<?= h($u["id_photo"]) ?>" alt="ID photo for <?= h($u["fullname"]) ?>" loading="lazy">
                    </a>
                <?php else: ?>
                    &mdash;
                <?php endif; ?>
                </td>
                <td>
                <?php if ($view === "accounts" && $u["status"] === "approved"): ?>
                    <form method="post" class="account-role-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="qs" value="<?= h($_SERVER["QUERY_STRING"] ?? "") ?>">
                    <input type="hidden" name="id" value="<?= (int)$u["id"] ?>">
                    <select name="role" class="form-select" aria-label="Role for <?= h($u["fullname"]) ?>">
                        <option value="resident" <?= $u["role"] === "resident" ? "selected" : "" ?>>Resident</option>
                        <option value="family_rep" <?= $u["role"] === "family_rep" ? "selected" : "" ?>>Family Representative</option>
                    </select>
                    <button name="action" value="update_role" class="btn-mini btn-mini-ok">Save</button>
                    </form>
                <?php else: ?>
                    <?= $u["role"] === "family_rep" ? "Family Representative" : "Resident" ?>
                <?php endif; ?>
                </td>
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
        <?php endif; ?>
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