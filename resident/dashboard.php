<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}
include("../shared/db.php");
$uid = $_SESSION["user_id"];

function badge($status)
{
    if ($status == "resolved" || $status == "replied" || $status == "claimed") {
        return "status-badge status-complete";
    }
    if ($status == "in progress") {
        return "status-badge status-progress";
    }
    return "status-badge status-pending";
}

$user = pg_fetch_assoc(pg_query_params($conn, "SELECT * FROM users WHERE id = $1", array($uid)));

$posts = pg_query($conn, "SELECT * FROM announcements ORDER BY created_at DESC LIMIT 2");

$stub = pg_fetch_assoc(pg_query_params(
    $conn,
    "SELECT s.code, s.status, d.title, d.schedule, d.location
     FROM stubs s JOIN distributions d ON s.distribution_id = d.id
     WHERE s.user_id = $1 ORDER BY d.schedule DESC LIMIT 1",
    array($uid)
));

$postCount = pg_fetch_result(pg_query($conn, "SELECT COUNT(*) FROM announcements"), 0, 0);
$fbCount = pg_fetch_result(pg_query_params($conn, "SELECT COUNT(*) FROM feedback WHERE user_id = $1", array($uid)), 0, 0);
$pendingCount = pg_fetch_result(pg_query_params(
    $conn,
    "SELECT COUNT(*) FROM emergency_requests WHERE user_id = $1 AND status != 'resolved'",
    array($uid)
), 0, 0);

$reqs = pg_query_params(
    $conn,
    "SELECT 'Emergency' AS kind, need_type AS title, description AS body, status, created_at
       FROM emergency_requests WHERE user_id = $1
     UNION ALL
     SELECT 'Feedback', category, message, CASE WHEN reply IS NULL THEN 'pending' ELSE 'replied' END, created_at
       FROM feedback WHERE user_id = $1
     ORDER BY created_at DESC LIMIT 5",
    array($uid)
);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Dashboard";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container-xl dashboard-container">

        <div class="dashboard-welcome">
            <div>
                <div class="welcome-label">RESIDENT PORTAL</div>
                <h1>Welcome back, <?php echo htmlspecialchars(explode(" ", $user["fullname"])[0]) ?>!</h1>
                <p>Stay updated with your barangay announcements and assistance.</p>
            </div>
            <div class="welcome-icon"><i class="fa fa-home"></i></div>
        </div>

        <div class="dash">

            <div class="dash-card area-big">
                <div class="row g-4 h-100">

                    <div class="col-md-7">
                        <div class="section-heading">
                            <div class="section-icon"><i class="fa fa-bullhorn"></i></div>
                            <div>
                                <h5>Latest Announcements</h5>
                                <p>Updates from your barangay</p>
                            </div>
                        </div>

                        <?php if (pg_num_rows($posts) == 0) { ?>
                            <div class="empty-state">No announcements yet.</div>
                        <?php } ?>

                        <?php while ($post = pg_fetch_assoc($posts)) { ?>
                            <div class="post-item">
                                <div class="fw-semibold post-title"><?php echo htmlspecialchars($post["title"]) ?></div>
                                <div class="small text-muted mb-1">
                                    <i class="fa fa-calendar"></i> <?php echo date("M j, Y", strtotime($post["created_at"])) ?>
                                </div>
                                <div class="small post-body"><?php echo htmlspecialchars(mb_strimwidth($post["body"], 0, 110, "...")) ?></div>
                            </div>
                        <?php } ?>

                        <a href="announcement.php" class="dashboard-link">View all announcements <i class="fa fa-arrow-right"></i></a>
                    </div>

                    <div class="col-md-5">
                        <div class="distribution-panel">
                            <div class="distribution-heading">
                                <div class="distribution-icon"><i class="fa fa-ticket"></i></div>
                                <div>
                                    <h5>Next Relief Distribution</h5>
                                    <p>Your assistance details</p>
                                </div>
                            </div>

                            <?php if ($stub) { ?>
                                <div class="distribution-title"><?php echo htmlspecialchars($stub["title"]) ?></div>
                                <div class="distribution-info">
                                    <div><i class="fa fa-calendar"></i> <?php echo date("M j, Y - g:i A", strtotime($stub["schedule"])) ?></div>
                                    <div><i class="fa fa-map-marker"></i> <?php echo htmlspecialchars($stub["location"]) ?></div>
                                </div>
                                <div class="stub-container">
                                    <div class="small">YOUR CLAIM STUB</div>
                                    <div class="stub-code"><?php echo htmlspecialchars($stub["code"]) ?></div>
                                    <span class="<?php echo badge($stub["status"]) ?>">
                                        <?php echo $stub["status"] == "claimed" ? "Claimed" : "Not yet claimed" ?>
                                    </span>
                                </div>
                            <?php } else { ?>
                                <div class="distribution-empty">
                                    <i class="fa fa-calendar-times-o"></i>
                                    <p>No distribution or stub for you yet.</p>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                </div>
            </div>

            <div class="dash-card area-profile">
                <div class="profile-content">
                    <?php if (!empty($user["profile_pic"])) { ?>
                        <img src="<?php echo $path . $user["profile_pic"] ?>" class="profile-image" alt="Profile picture">
                    <?php } else { ?>
                        <div class="profile-placeholder"><i class="fa fa-user"></i></div>
                    <?php } ?>

                    <div class="profile-name"><?php echo htmlspecialchars($user["fullname"]) ?></div>
                    <div class="profile-email"><?php echo htmlspecialchars($user["email"]) ?></div>
                    <div class="profile-divider"></div>
                    <div class="profile-detail">
                        <i class="fa fa-phone"></i>
                        <span><?php echo htmlspecialchars($user["phone"]) ?></span>
                    </div>
                    <div class="profile-detail">
                        <i class="fa fa-map-marker"></i>
                        <span><?php echo htmlspecialchars($user["address"]) ?></span>
                    </div>
                    <a href="profile.php" class="btn-profile">View Profile <i class="fa fa-arrow-right"></i></a>
                </div>
            </div>

            <a href="stub.php" class="dash-card small-card area-s1">
                <div class="metric-top">
                    <span>My Stub</span>
                    <div class="metric-icon"><i class="fa fa-ticket"></i></div>
                </div>
                <div class="metric-value"><i class="fa fa-ticket"></i></div>
                <div class="metric-description">
                    <?php echo $stub ? ($stub["status"] == "claimed" ? "Claimed" : "Not yet claimed") : "No stub yet" ?>
                </div>
            </a>

            <a href="announcement.php" class="dash-card small-card area-s2">
                <div class="metric-top">
                    <span>Announcements</span>
                    <div class="metric-icon"><i class="fa fa-bullhorn"></i></div>
                </div>
                <div class="metric-value"><?php echo $postCount ?></div>
                <div class="metric-description">Total posts</div>
            </a>

            <a href="feedback.php" class="dash-card small-card area-s3">
                <div class="metric-top">
                    <span>Feedback</span>
                    <div class="metric-icon"><i class="fa fa-comments"></i></div>
                </div>
                <div class="metric-value"><?php echo $fbCount ?></div>
                <div class="metric-description">Sent feedback</div>
            </a>

            <a href="emergency.php" class="dash-card small-card area-s4">
                <div class="metric-top">
                    <span>Pending Requests</span>
                    <div class="metric-icon"><i class="fa fa-exclamation-circle"></i></div>
                </div>
                <div class="metric-value"><?php echo $pendingCount ?></div>
                <div class="metric-description">Open requests</div>
            </a>

            <div class="dash-card area-emerg">
                <div class="section-heading emergency-heading">
                    <div class="section-icon"><i class="fa fa-exclamation-triangle"></i></div>
                    <div>
                        <h5>Emergency Help</h5>
                        <p>Submit an assistance request</p>
                    </div>
                </div>

                <form method="POST" action="emergency.php">
                    <input type="hidden" name="urgency" value="High">
                    <input type="hidden" name="location" value="<?php echo htmlspecialchars($user["address"]) ?>">
                    <input type="hidden" name="contact" value="<?php echo htmlspecialchars($user["phone"]) ?>">

                    <label class="form-label">Type of Assistance</label>
                    <select name="need_type" class="form-select mb-3" required>
                        <option value="Medical / Medicine">Medical / Medicine</option>
                        <option value="Food / Water">Food / Water</option>
                        <option value="Shelter / Clothing">Shelter / Clothing</option>
                        <option value="Other">Other</option>
                    </select>

                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control mb-3" rows="5" placeholder="Describe the assistance you need..." required></textarea>

                    <button type="submit" class="btn-request"><i class="fa fa-paper-plane"></i> Submit Request</button>
                </form>

                <div class="form-note"><i class="fa fa-info-circle"></i> Sent using your registered address and phone number.</div>
                <a href="emergency.php" class="dashboard-link">View full form and hotlines <i class="fa fa-arrow-right"></i></a>
            </div>

            <div class="dash-card area-reqs">
                <div class="section-heading">
                    <div class="section-icon"><i class="fa fa-list"></i></div>
                    <div>
                        <h5>My Requests</h5>
                        <p>Track your recent submissions</p>
                    </div>
                </div>

                <?php if (pg_num_rows($reqs) == 0) { ?>
                    <div class="empty-state">Nothing yet. Your emergency requests and feedback will show here.</div>
                <?php } ?>

                <div class="requests-list">
                    <?php while ($r = pg_fetch_assoc($reqs)) { ?>
                        <div class="req-item">
                            <div class="request-copy">
                                <div class="request-title">
                                    <span class="request-type"><?php echo htmlspecialchars($r["kind"]) ?></span>
                                    <?php echo htmlspecialchars($r["title"]) ?>
                                </div>
                                <div class="small text-muted request-description"><?php echo htmlspecialchars(mb_strimwidth($r["body"], 0, 80, "...")) ?></div>
                            </div>
                            <div class="request-status">
                                <span class="<?php echo badge($r["status"]) ?>"><?php echo htmlspecialchars(ucfirst($r["status"])) ?></span>
                                <div class="small text-muted"><?php echo date("M j", strtotime($r["created_at"])) ?></div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>

        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
</body>

</html>