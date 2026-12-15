<?php
include("../shared/admin-guard.php");

$stats = ["residents" => 0, "pending_accounts" => 0, "pending_requests" => 0, "stock_units" => 0];
$rows = q('admin', "SELECT * FROM fn_admin_stats()");
if ($rows === false) {
    $dbError = db_error();
} elseif (!empty($rows)) {
    $stats = $rows[0];
}

$pendingUsers = q('admin', "SELECT * FROM fn_search_users(NULL::text, 'pending', 'date', 'ASC', 4, 0)") ?: [];

$latest = q(
    'admin',
    "SELECT * FROM fn_admin_emergency_requests(NULL::text, NULL::text, NULL::text, NULL::date, NULL::date,
                                             'date', 'DESC', 5, 0)"
) ?: [];

$fullname  = $_SESSION["fullname"] ?? "Admin";
$firstName = explode(" ", trim($fullname))[0];
$profilePic = $_SESSION["profile_pic"] ?? "";

function badge_class($status)
{
    switch ($status) {
        case "in progress":
            return "status-progress";
        case "resolved":
            return "status-complete";
        default:
            return "status-pending";
    }
}
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Admin Dashboard";
$path = "../";
$css = "/assets/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">
<style>
    .status-denied {
        background: rgba(180, 30, 30, 0.12);
        color: #A12020;
    }
</style>

<body>
    <div class="container dashboard-container">

        <?php if (!empty($dbError)): ?>
            <div class="alert alert-warning">Some figures could not be loaded: <?= h($dbError) ?></div>
        <?php endif; ?>

        <div class="dashboard-welcome">
            <div>
                <p class="welcome-label">ADMIN CONSOLE</p>
                <h1>Welcome, <?= h($firstName) ?></h1>
                <p>Manage residents, emergency assistance requests and relief inventory for Brgy. San Roque.</p>
            </div>
            <div class="welcome-icon"><i class="fa-solid fa-user-shield"></i></div>
        </div>

        <div class="dash">
            <section class="dash-card area-big">
                <div class="section-heading">
                    <div class="section-icon"><i class="fa-solid fa-user-clock"></i></div>
                    <div>
                        <h5>Accounts waiting for approval</h5>
                        <p>Oldest registrations first</p>
                    </div>
                </div>

                <?php if (empty($pendingUsers)): ?>
                    <div class="empty-state">No accounts are waiting for approval.</div>
                <?php else: ?>
                    <?php foreach ($pendingUsers as $u): ?>
                        <div class="post-item">
                            <h6 class="post-title"><?= h($u["fullname"]) ?></h6>
                            <div class="post-body small">
                                <?= h($u["address"]) ?> &middot; registered <?= h(date("M j, Y", strtotime($u["created_at"]))) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <a href="users.php?view=accounts&status=pending" class="dashboard-link">
                    Review all accounts <i class="fa-solid fa-arrow-right"></i>
                </a>
            </section>

            <section class="dash-card area-profile">
                <div class="profile-content">
                    <?php if ($profilePic): ?>
                        <img class="profile-image" src="../<?= h($profilePic) ?>" alt="Profile photo">
                    <?php else: ?>
                        <div class="profile-placeholder"><i class="fa-solid fa-user-shield"></i></div>
                    <?php endif; ?>
                    <h5 class="profile-name"><?= h($fullname) ?></h5>
                    <span class="profile-email">Administrator</span>

                    <div class="profile-divider"></div>

                    <div class="profile-detail">
                        <i class="fa-solid fa-location-dot"></i>
                        <span>Brgy. San Roque, Sto. Tomas, Batangas</span>
                    </div>

                    <a href="../auth/logout.php" class="btn-profile">
                        <i class="fa-solid fa-right-from-bracket"></i> Log out
                    </a>
                </div>
            </section>

            <a href="users.php" class="dash-card small-card area-s1">
                <div class="metric-top"><span>Residents</span>
                    <span class="metric-icon"><i class="fa-solid fa-users"></i></span>
                </div>
                <div class="metric-value"><?= number_format((int)$stats["residents"]) ?></div>
                <div class="metric-description">Approved accounts</div>
            </a>

            <a href="users.php?view=accounts&status=pending" class="dash-card small-card area-s2">
                <div class="metric-top"><span>Pending accounts</span>
                    <span class="metric-icon"><i class="fa-solid fa-user-clock"></i></span>
                </div>
                <div class="metric-value"><?= number_format((int)$stats["pending_accounts"]) ?></div>
                <div class="metric-description">Waiting for approval</div>
            </a>

            <a href="requests.php?status=pending" class="dash-card small-card area-s3">
                <div class="metric-top"><span>Pending requests</span>
                    <span class="metric-icon"><i class="fa-solid fa-hand-holding-heart"></i></span>
                </div>
                <div class="metric-value"><?= number_format((int)$stats["pending_requests"]) ?></div>
                <div class="metric-description">Emergency requests awaiting review</div>
            </a>

            <a href="donations.php" class="dash-card small-card area-s4">
                <div class="metric-top"><span>Relief inventory</span>
                    <span class="metric-icon"><i class="fa-solid fa-boxes-stacked"></i></span>
                </div>
                <div class="metric-value"><?= number_format((int)$stats["stock_units"]) ?></div>
                <div class="metric-description">Units in stock</div>
            </a>

            <section class="dash-card area-emerg">
                <div class="section-heading emergency-heading">
                    <div class="section-icon"><i class="fa-solid fa-bolt"></i></div>
                    <div>
                        <h5>Quick actions</h5>
                        <p>Jump straight to a task</p>
                    </div>
                </div>

                <a href="users.php" class="btn-request d-block text-center text-decoration-none mb-2">
                    <i class="fa-solid fa-users"></i> Residents</a>
                <a href="distributions.php" class="btn-request d-block text-center text-decoration-none mb-2">
                    <i class="fa-solid fa-clipboard-list"></i> Relief operation</a>
                <a href="announcements.php" class="btn-request d-block text-center text-decoration-none mb-2">
                    <i class="fa-solid fa-bullhorn"></i> Announcements</a>
                <a href="requests.php" class="btn-request d-block text-center text-decoration-none mb-2">
                    <i class="fa-solid fa-clipboard-list"></i> Emergency Requests</a>
                <a href="donations.php" class="btn-request d-block text-center text-decoration-none mb-2">
                    <i class="fa-solid fa-boxes-stacked"></i> Donations &amp; inventory</a>
                <a href="feedback.php" class="btn-request d-block text-center text-decoration-none mb-2">
                    <i class="fa-solid fa-comments"></i> Feedback</a>
                <a href="reports.php" class="btn-request d-block text-center text-decoration-none">
                    <i class="fa-solid fa-chart-column"></i> Reports</a>
            </section>

            <section class="dash-card area-reqs">
                <div class="section-heading">
                    <div class="section-icon"><i class="fa-solid fa-clipboard-list"></i></div>
                    <div>
                        <h5>Latest emergency requests</h5>
                        <p>Most recent assistance requests from residents</p>
                    </div>
                </div>

                <?php if (empty($latest)): ?>
                    <div class="empty-state">No emergency requests yet.</div>
                <?php else: ?>
                    <div class="requests-list">
                        <?php foreach ($latest as $r): ?>
                            <div class="req-item">
                                <div class="request-copy">
                                    <div class="request-title"><?= h($r["need_type"]) ?></div>
                                    <span class="request-type"><?= h($r["urgency"]) ?> urgency</span>
                                    <span class="request-description text-muted small">
                                        <?= h($r["resident_name"]) ?> &middot; <?= h($r["contact"]) ?>
                                    </span>
                                    <span class="request-description text-muted small"><?= h($r["location"]) ?></span>
                                    <p class="small mb-0"><?= h(mb_strimwidth($r["description"], 0, 100, "...")) ?></p>
                                </div>
                                <div class="request-status">
                                    <span class="status-badge <?= badge_class($r["status"]) ?>"><?= h(ucfirst($r["status"])) ?></span>
                                    <small class="text-muted"><?= h(date("M j, Y", strtotime($r["created_at"]))) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="mt-3">
                    <a href="requests.php" class="dashboard-link">
                        Open emergency help requests <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </section>

        </div>
    </div>
    <?php include("../shared/scripts.php") ?>
</body>

</html>