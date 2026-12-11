<?php
session_start();
include("./shared/db.php");
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $photoSql = "";
    $params = array($_POST["fullname"], $_POST["address"], $_POST["phone"], $_SESSION["user_id"]);
    if ($_FILES["id_photo"]["name"] != "") {
        $ext = strtolower(pathinfo($_FILES["id_photo"]["name"], PATHINFO_EXTENSION));
        $photo = "uploads/ids/" . uniqid() . "." . $ext;
        move_uploaded_file($_FILES["id_photo"]["tmp_name"], $photo);
        $photoSql = ", id_photo = $5";
        $params[] = $photo;
    }
    pg_query_params(
        $conn,
        "UPDATE users SET fullname = $1, address = $2, phone = $3, status = 'pending', deny_reason = NULL $photoSql WHERE id = $4",
        $params
    );
    session_destroy();
    header("Location: login.php");
    exit;
}

$result = pg_query_params($conn, "SELECT * FROM users WHERE id = $1", array($_SESSION["user_id"]));
$user = pg_fetch_assoc($result);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Revise Info" ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/topnav.php") ?>
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-5 shadow p-4 rounded">
                <div class="h3 text-center mb-3">Account Denied</div>
                <div class="alert alert-danger">Reason: <?php echo $user["deny_reason"] ?></div>

                <form method="POST" action="revise.php" enctype="multipart/form-data">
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
                        <label class="form-label">Reupload Photo of ID (optional)</label>
                        <input type="file" name="id_photo" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Resubmit</button>
                </form>
            </div>
        </div>
    </div>
    <?php include("../shared/scripts.php") ?>
</body>

</html>