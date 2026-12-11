<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}
include("../shared/db.php");

$result = pg_query_params(
    $conn,
    "SELECT s.code, s.status, s.claimed_at, d.title, d.schedule, d.location
    FROM stubs s JOIN distributions d ON s.distribution_id = d.id
    WHERE s.user_id = $1
    ORDER BY d.schedule DESC",
    array($_SESSION["user_id"])
);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Stub Distribution" ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container my-5">
        <div class="row mb-4">
            <div class="col">
                <a href="dashboard.php" class="small"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
                <div class="h3 mt-3">My Relief Stubs</div>
            </div>
        </div>

        <?php if (pg_num_rows($result) == 0) { ?>
            <div class="row">
                <div class="col">
                    <div class="alert alert-secondary">You have no relief stubs yet.</div>
                </div>
            </div>
        <?php } ?>

        <div class="row g-4">
            <?php while ($stub = pg_fetch_assoc($result)) { ?>
                <div class="col-md-6">
                    <div class="shadow rounded p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="h5 m-0"><?php echo htmlspecialchars($stub["title"]) ?></div>
                            <?php if ($stub["status"] == "claimed") { ?>
                                <span class="badge bg-success">Claimed</span>
                            <?php } else { ?>
                                <span class="badge bg-warning text-dark">Not yet claimed</span>
                            <?php } ?>
                        </div>

                        <div class="text-center my-4">
                            <div class="small text-muted">Stub Code</div>
                            <div class="display-6 fw-bold"><?php echo $stub["code"] ?></div>
                        </div>

                        <div class="small">
                            <div><i class="fa fa-calendar"></i> <?php echo date("F j, Y - g:i A", strtotime($stub["schedule"])) ?></div>
                            <div><i class="fa fa-map-marker"></i> <?php echo htmlspecialchars($stub["location"]) ?></div>
                            <?php if ($stub["status"] == "claimed") { ?>
                                <div><i class="fa fa-check"></i> Claimed on <?php echo date("F j, Y", strtotime($stub["claimed_at"])) ?></div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</body>

</html>