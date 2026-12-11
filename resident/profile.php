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
        "UPDATE users SET fullname = $1, address = $2, phone = $3 WHERE id = $4",
        array($_POST["fullname"], $_POST["address"], $_POST["phone"], $_SESSION["user_id"])
    );
    $_SESSION["fullname"] = $_POST["fullname"];
    $success = "Profile updated.";

    if ($_POST["new_password"] != "") {
        if ($_POST["new_password"] != $_POST["confirm"]) {
            $error = "New passwords do not match.";
            unset($success);
        } else {
            $hash = password_hash($_POST["new_password"], PASSWORD_DEFAULT);
            pg_query_params($conn, "UPDATE users SET password = $1 WHERE id = $2", array($hash, $_SESSION["user_id"]));
            $success = "Profile and password updated.";
        }
    }
}

$result = pg_query_params($conn, "SELECT * FROM users WHERE id = $1", array($_SESSION["user_id"]));
$user = pg_fetch_assoc($result);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Profile" ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6 shadow p-4 rounded">
                <a href="dashboard.php" class="small"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
                <div class="h3 mt-3 mb-4">My Profile</div>

                <?php if (isset($success)) { ?>
                    <div class="alert alert-success"><?php echo $success ?></div>
                <?php } ?>
                <?php if (isset($error)) { ?>
                    <div class="alert alert-danger"><?php echo $error ?></div>
                <?php } ?>

                <div class="text-center mb-4">
                    <?php if (!empty($user["profile_pic"])) { ?>
                        <img src="<?php echo $base . $user["profile_pic"] ?>" class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">
                    <?php } else { ?>
                        <i class="fa fa-user-circle" style="font-size: 120px;"></i>
                    <?php } ?>
                </div>

                <form method="POST" action="profile.php">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($user["fullname"]) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Current Address</label>
                        <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user["address"]) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone No.</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user["phone"]) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user["email"]) ?>" disabled>
                    </div>

                    <div class="h6 mt-4">Change Password <span class="small text-muted">(leave blank to keep)</span></div>
                    <div class="mb-3">
                        <input type="password" name="new_password" class="form-control" placeholder="New password">
                    </div>
                    <div class="mb-3">
                        <input type="password" name="confirm" class="form-control" placeholder="Confirm new password">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <?php include("../shared/scripts.php") ?>
</body>

</html>