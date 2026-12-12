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

<?php $pageName = "Stub Distribution";
$path = "../";
$css = "assets/css/stub.css"; ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container-xl stub-container">

        <a href="dashboard.php" class="stub-back"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

        <div class="stub-banner">
            <div>
                <div class="stub-label">RELIEF DISTRIBUTION</div>
                <h1>My Relief Stubs</h1>
                <p>Show your stub code at the distribution site to claim your relief pack.</p>
            </div>
            <div class="stub-count">
                <strong><?php echo pg_num_rows($result) ?></strong>
                <span>Stubs</span>
            </div>
        </div>

        <?php if (pg_num_rows($result) == 0) { ?>
            <div class="stub-empty">
                <i class="fa fa-ticket"></i>
                You have no relief stubs yet.
            </div>
        <?php } ?>

        <div class="row g-4">
            <?php while ($stub = pg_fetch_assoc($result)) { ?>
                <div class="col-md-6">
                    <div class="stub-ticket <?php echo $stub["status"] == "claimed" ? "stub-ticket-claimed" : "" ?>">

                        <div class="stub-ticket-top">
                            <div class="stub-ticket-title"><?php echo htmlspecialchars($stub["title"]) ?></div>
                            <?php if ($stub["status"] == "claimed") { ?>
                                <span class="stub-badge stub-badge-claimed">Claimed</span>
                            <?php } else { ?>
                                <span class="stub-badge stub-badge-open">Not yet claimed</span>
                            <?php } ?>
                        </div>

                        <div class="stub-ticket-divider"></div>

                        <div class="stub-ticket-body">
                            <div class="stub-code-box">
                                <div class="stub-code-label">Stub Code</div>
                                <div class="stub-code-value"><?php echo htmlspecialchars($stub["code"]) ?></div>
                            </div>

                            <div class="stub-info">
                                <div><i class="fa fa-calendar"></i> <span><?php echo date("F j, Y - g:i A", strtotime($stub["schedule"])) ?></span></div>
                                <div><i class="fa fa-map-marker"></i> <span><?php echo htmlspecialchars($stub["location"]) ?></span></div>
                                <?php if ($stub["status"] == "claimed") { ?>
                                    <div><i class="fa fa-check"></i> <span>Claimed on <?php echo date("F j, Y", strtotime($stub["claimed_at"])) ?></span></div>
                                <?php } ?>
                            </div>
                        </div>

                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
</body>