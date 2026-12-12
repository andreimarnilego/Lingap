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

<?php $pageName = "Feedback";
$path = "../";
$css = "assets/css/feedback.css"; ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container-xl feedback-container">

        <a href="dashboard.php" class="feedback-back"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

        <div class="feedback-heading">
            <h1>Feedback</h1>
            <p>Tell the barangay what is working and what needs to improve.</p>
        </div>

        <?php if (isset($_GET["sent"])) { ?>
            <div class="feedback-alert"><i class="fa fa-check-circle"></i> Thank you! Your feedback has been sent.</div>
        <?php } ?>

        <div class="row g-4">

            <div class="col-lg-5">
                <div class="feedback-form-card">
                    <div class="feedback-section">
                        <div class="feedback-section-icon"><i class="fa fa-comments"></i></div>
                        <div>
                            <h5>Send Feedback</h5>
                            <p>We read every message</p>
                        </div>
                    </div>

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
                            <textarea name="message" class="form-control" rows="5" placeholder="Write your feedback here..." required></textarea>
                        </div>
                        <button type="submit" class="btn-send"><i class="fa fa-paper-plane"></i> Send Feedback</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="feedback-section">
                    <div class="feedback-section-icon"><i class="fa fa-history"></i></div>
                    <div>
                        <h5>My Past Feedback</h5>
                        <p><?php echo pg_num_rows($result) ?> sent</p>
                    </div>
                </div>

                <?php if (pg_num_rows($result) == 0) { ?>
                    <div class="feedback-empty">
                        <i class="fa fa-inbox"></i>
                        You haven't sent any feedback yet.
                    </div>
                <?php } ?>

                <?php while ($fb = pg_fetch_assoc($result)) { ?>
                    <div class="feedback-item">
                        <div class="feedback-item-top">
                            <span class="feedback-category"><?php echo htmlspecialchars($fb["category"]) ?></span>
                            <span class="feedback-date"><?php echo date("M j, Y g:i A", strtotime($fb["created_at"])) ?></span>
                        </div>

                        <div class="feedback-message"><?php echo nl2br(htmlspecialchars($fb["message"])) ?></div>

                        <?php if ($fb["reply"]) { ?>
                            <div class="feedback-reply">
                                <span class="feedback-reply-label">Barangay reply</span>
                                <?php echo nl2br(htmlspecialchars($fb["reply"])) ?>
                            </div>
                        <?php } else { ?>
                            <div class="feedback-status feedback-status-waiting">Awaiting reply</div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>

        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
</body>

</html>