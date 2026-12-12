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
        "INSERT INTO emergency_requests (user_id, need_type, urgency, description, location, contact) VALUES ($1, $2, $3, $4, $5, $6)",
        array($_SESSION["user_id"], $_POST["need_type"], $_POST["urgency"], $_POST["description"], $_POST["location"], $_POST["contact"])
    );
    header("Location: emergency.php?sent=1");
    exit;
}

$me = pg_fetch_assoc(pg_query_params($conn, "SELECT address, phone FROM users WHERE id = $1", array($_SESSION["user_id"])));
$result = pg_query_params(
    $conn,
    "SELECT * FROM emergency_requests WHERE user_id = $1 ORDER BY created_at DESC",
    array($_SESSION["user_id"])
);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Emergency Help";
$path = "../";
$css = "assets/css/emergency.css"; ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container-xl emergency-container">

        <a href="dashboard.php" class="emergency-back"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

        <div class="emergency-banner">
            <div>
                <div class="emergency-label">URGENT ASSISTANCE</div>
                <h1>Emergency Help</h1>
                <p>Request medicine, food, shelter or other urgent help from the barangay.</p>
            </div>
            <div class="emergency-banner-icon"><i class="fa fa-exclamation-triangle"></i></div>
        </div>

        <?php if (isset($_GET["sent"])) { ?>
            <div class="emergency-alert"><i class="fa fa-check-circle"></i> Your request has been sent. Please wait for the barangay to respond.</div>
        <?php } ?>

        <div class="row g-4">

            <div class="col-lg-5">

                <div class="hotline-card">
                    <div class="hotline-title"><i class="fa fa-phone"></i> Emergency Hotlines</div>
                    <div class="hotline-row hotline-row-main"><span>National Emergency</span><b>911</b></div>
                    <div class="hotline-row"><span>Barangay Hall</span><b>YOUR NUMBER</b></div>
                    <div class="hotline-row"><span>Health Center</span><b>YOUR NUMBER</b></div>
                </div>

                <div class="emergency-form-card">
                    <div class="emergency-section">
                        <div class="emergency-section-icon"><i class="fa fa-medkit"></i></div>
                        <div>
                            <h5>Request Assistance</h5>
                            <p>Tell us what you need</p>
                        </div>
                    </div>

                    <form method="POST" action="emergency.php">
                        <div class="mb-3">
                            <label class="form-label">Type of Need</label>
                            <select name="need_type" class="form-select" required>
                                <option value="Medical / Medicine">Medical / Medicine</option>
                                <option value="Food / Water">Food / Water</option>
                                <option value="Shelter / Clothing">Shelter / Clothing</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Urgency</label>
                            <select name="urgency" class="form-select" required>
                                <option value="Low">Low</option>
                                <option value="High">High</option>
                                <option value="Critical">Critical</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">What happened and what is needed?</label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Example: My father had a stroke and needs his medicines." required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Location</label>
                            <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($me["address"]) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Number</label>
                            <input type="text" name="contact" class="form-control" value="<?php echo htmlspecialchars($me["phone"]) ?>" required>
                        </div>
                        <button type="submit" class="btn-emergency"><i class="fa fa-paper-plane"></i> Send Request</button>
                    </form>
                </div>

            </div>

            <div class="col-lg-7">
                <div class="emergency-section">
                    <div class="emergency-section-icon"><i class="fa fa-list"></i></div>
                    <div>
                        <h5>My Requests</h5>
                        <p><?php echo pg_num_rows($result) ?> sent</p>
                    </div>
                </div>

                <?php if (pg_num_rows($result) == 0) { ?>
                    <div class="emergency-empty">
                        <i class="fa fa-inbox"></i>
                        You haven't sent any requests yet.
                    </div>
                <?php } ?>

                <?php while ($req = pg_fetch_assoc($result)) { ?>
                    <div class="request-card request-<?php echo strtolower($req["urgency"]) ?>">
                        <div class="request-card-top">
                            <div class="request-tags">
                                <span class="need-tag"><?php echo htmlspecialchars($req["need_type"]) ?></span>
                                <span class="urgency-badge urgency-<?php echo strtolower($req["urgency"]) ?>"><?php echo htmlspecialchars($req["urgency"]) ?></span>
                            </div>
                            <span class="status-badge status-<?php echo str_replace(" ", "-", $req["status"]) ?>"><?php echo htmlspecialchars(ucfirst($req["status"])) ?></span>
                        </div>

                        <div class="request-description"><?php echo nl2br(htmlspecialchars($req["description"])) ?></div>

                        <div class="request-meta">
                            <i class="fa fa-map-marker"></i> <?php echo htmlspecialchars($req["location"]) ?> &middot;
                            <?php echo date("M j, Y g:i A", strtotime($req["created_at"])) ?>
                        </div>

                        <?php if ($req["admin_note"]) { ?>
                            <div class="request-note">
                                <span class="request-note-label">Barangay note</span>
                                <?php echo nl2br(htmlspecialchars($req["admin_note"])) ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>

        </div>
    </div>

    <?php include("../shared/scripts.php") ?>