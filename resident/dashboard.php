<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Dashboard" ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container my-5">
        <div class="row mb-4">
            <div class="col">
                <div class="h3">Welcome, <?php echo htmlspecialchars($_SESSION["fullname"]) ?>!</div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <a href="stub.php" class="text-decoration-none text-dark">
                    <div class="shadow rounded p-4 text-center h-100">
                        <i class="fa fa-ticket fa-3x mb-3"></i>
                        <div class="h5">Stub Distribution</div>
                        <div class="small text-muted">Your household claim stub</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="announcement.php" class="text-decoration-none text-dark">
                    <div class="shadow rounded p-4 text-center h-100">
                        <i class="fa fa-bullhorn fa-3x mb-3"></i>
                        <div class="h5">Announcements</div>
                        <div class="small text-muted">Barangay updates</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="feedback.php" class="text-decoration-none text-dark">
                    <div class="shadow rounded p-4 text-center h-100">
                        <i class="fa fa-comments fa-3x mb-3"></i>
                        <div class="h5">Feedback</div>
                        <div class="small text-muted">Send us your concerns</div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
</body>

</html>