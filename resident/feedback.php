<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}
include("../shared/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    pg_query_params(
        $conn,
        "INSERT INTO feedback (user_id, category, message) VALUES ($1, $2, $3)",
        array($_SESSION["user_id"], $_POST["category"], $_POST["message"])
    );
    header("Location: feedback.php?sent=1");
    exit;
}

$result = pg_query_params(
    $conn,
    "SELECT * FROM feedback WHERE user_id = $1 ORDER BY created_at DESC",
    array($_SESSION["user_id"])
);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Feedback" ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container my-5">
        <div class="row mb-4">
            <div class="col">
                <a href="dashboard.php" class="small"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
                <div class="h3 mt-3">Feedback</div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="shadow rounded p-4">
                    <div class="h5 mb-3">Send Feedback</div>

                    <?php if (isset($_GET["sent"])) { ?>
                        <div class="alert alert-success">Thank you! Your feedback has been sent.</div>
                    <?php } ?>

                    <form method="POST" action="feedback.php">
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-select" required>
                                <option value="Relief Distribution">Relief Distribution</option>
                                <option value="Services">Services</option>
                                <option value="Suggestion">Suggestion</option>
                                <option value="Complaint">Complaint</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea name="message" class="form-control" rows="5" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Send</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="h5 mb-3">My Past Feedback</div>

                <?php if (pg_num_rows($result) == 0) { ?>
                    <div class="alert alert-secondary">You haven't sent any feedback yet.</div>
                <?php } ?>

                <?php while ($fb = pg_fetch_assoc($result)) { ?>
                    <div class="shadow-sm rounded p-3 mb-3 border">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge bg-primary"><?php echo htmlspecialchars($fb["category"]) ?></span>
                            <span class="small text-muted"><?php echo date("M j, Y g:i A", strtotime($fb["created_at"])) ?></span>
                        </div>
                        <div><?php echo nl2br(htmlspecialchars($fb["message"])) ?></div>

                        <?php if ($fb["reply"]) { ?>
                            <div class="bg-light rounded p-2 mt-2 small">
                                <b>Barangay reply:</b> <?php echo nl2br(htmlspecialchars($fb["reply"])) ?>
                            </div>
                        <?php } else { ?>
                            <div class="small text-muted mt-2">No reply yet.</div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
</body>

</html>