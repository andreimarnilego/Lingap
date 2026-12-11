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

<?php $pageName = "Announcements" ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container my-5">
        <div class="row mb-4">
            <div class="col">
                <a href="dashboard.php" class="small"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
                <div class="h3 mt-3">Announcements</div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">

                <?php if (pg_num_rows($result) == 0) { ?>
                    <div class="alert alert-secondary">No announcements yet.</div>
                <?php } ?>

                <?php while ($post = pg_fetch_assoc($result)) { ?>
                    <div class="shadow rounded p-4 mb-4">
                        <div class="h5 mb-1"><i class="fa fa-bullhorn text-primary"></i> <?php echo htmlspecialchars($post["title"]) ?></div>
                        <div class="small text-muted mb-3"><?php echo date("F j, Y - g:i A", strtotime($post["created_at"])) ?></div>
                        <div><?php echo nl2br(htmlspecialchars($post["body"])) ?></div>
                    </div>
                <?php } ?>

            </div>
        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
</body>

</html>