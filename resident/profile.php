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

    if ($_FILES["profile_pic"]["name"] != "") {
        $ext = strtolower(pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION));
        if (in_array($ext, array("jpg", "jpeg", "png"))) {
            $pic = "auth/uploads/profiles/" . uniqid() . "." . $ext;
            if(!is_dir("../uploads/profiles")) { mkdir("../uploads/profiles", 0777, true); }
            move_uploaded_file($_FILES["profile_pic"]["tmp_name"], "../" . $pic);
            pg_query_params($conn, "UPDATE users SET profile_pic = $1 WHERE id = $2", array($pic, $_SESSION["user_id"]));
            $_SESSION["profile_pic"] = $pic;
        } else {
            $error = "Profile picture must be JPG or PNG.";
            unset($success);
        }
    }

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

<?php $pageName = "Profile";
$path = "../";
$css = "assets/css/profile.css"; ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>

    <div class="container-xl profile-container">

        <a href="dashboard.php" class="profile-back"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

        <div class="profile-heading">
            <h1>My Profile</h1>
            <p>Keep your details up to date so the barangay can reach you.</p>
        </div>

        <?php if (isset($success)) { ?>
            <div class="profile-alert profile-alert-success"><i class="fa fa-check-circle"></i> <?php echo $success ?></div>
        <?php } ?>
        <?php if (isset($error)) { ?>
            <div class="profile-alert profile-alert-error"><i class="fa fa-exclamation-circle"></i> <?php echo $error ?></div>
        <?php } ?>

        <form method="POST" action="profile.php" enctype="multipart/form-data">
            <div class="row g-4">

                <div class="col-lg-4">
                    <div class="profile-side">
                        <?php if (!empty($user["profile_pic"])) { ?>
                            <img src="<?php echo $path . $user["profile_pic"] ?>" class="profile-avatar" alt="Profile picture">
                        <?php } else { ?>
                            <div class="profile-avatar-empty"><i class="fa fa-user"></i></div>
                        <?php } ?>

                        <div class="profile-side-name"><?php echo htmlspecialchars($user["fullname"]) ?></div>
                        <div class="profile-side-email"><?php echo htmlspecialchars($user["email"]) ?></div>

                        <div class="profile-side-divider"></div>

                        <label class="form-label">Profile Picture</label>
                        <input type="file" name="profile_pic" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="profile-form-card">

                        <div class="profile-section-title">Personal Information</div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($user["fullname"]) ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Current Address</label>
                                <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user["address"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone No.</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user["phone"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user["email"]) ?>" disabled>
                            </div>
                        </div>

                        <hr>

                        <div class="profile-section-title">Change Password <small>(leave blank to keep)</small></div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm" class="form-control">
                            </div>
                        </div>

                        <button type="submit" class="btn-save"><i class="fa fa-check"></i> Save Changes</button>

                    </div>
                </div>

            </div>
        </form>

    </div>

    <?php include("../shared/scripts.php") ?>
</body>

</html>