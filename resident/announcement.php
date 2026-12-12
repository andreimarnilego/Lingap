<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}
include("../shared/db.php");

$result = pg_query($conn, "SELECT * FROM announcements ORDER BY created_at DESC");
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Announcements";
$path = "../";
$css = "assets/css/announcement.css"; ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container-xl announcement-container">

        <a href="dashboard.php" class="announcement-back"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

        <div class="announcement-banner">
            <div>
                <div class="announcement-label">BARANGAY UPDATES</div>
                <h1>Announcements</h1>
                <p>Stay informed about relief operations and community programs.</p>
            </div>
            <div class="announcement-count">
                <strong><?php echo pg_num_rows($result) ?></strong>
                <span>Posts</span>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9">

                <?php if (pg_num_rows($result) == 0) { ?>
                    <div class="announcement-empty">
                        <i class="fa fa-bullhorn"></i>
                        No announcements yet.
                    </div>
                <?php } ?>

                <?php while ($post = pg_fetch_assoc($result)) { ?>
                    <div class="announcement-item">
                        <div class="announcement-icon"><i class="fa fa-bullhorn"></i></div>
                        <div class="announcement-content">
                            <div class="announcement-title"><?php echo htmlspecialchars($post["title"]) ?></div>
                            <div class="announcement-date">
                                <i class="fa fa-calendar"></i> <?php echo date("F j, Y - g:i A", strtotime($post["created_at"])) ?>
                            </div>
                            <div class="announcement-body"><?php echo nl2br(htmlspecialchars($post["body"])) ?></div>
                        </div>
                    </div>
                <?php } ?>

            </div>
        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
</body>

</html>