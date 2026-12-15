<?php
session_start();
include("../shared/db.php");
include("../shared/mail.php");
if (!isset($_SESSION["otp_user_id"])) {
    header("Location: login.php");
    exit;
}
$uid = $_SESSION["otp_user_id"];

$user = pg_fetch_assoc(pg_query_params($conn, "SELECT * FROM users WHERE id = $1", array($uid)));
if (!$user) {
    unset($_SESSION["otp_user_id"]);
    header("Location: login.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["resend"])) {
        if (isset($_SESSION["otp"]) && time() - $_SESSION["otp"]["sent_at"] < 30) {
            $error = "Please wait 30 seconds before requesting a new code.";
        } else if (send_login_otp($user)) {
            $success = "A new code has been sent.";
        } else {
            $error = "We couldn't send the code. Please try again.";
        }
    } else {
        $code = trim($_POST["code"]);
        $otp = isset($_SESSION["otp"]) ? $_SESSION["otp"] : null;

        if (!preg_match('/^\d{6}$/', $code)) {
            $error = "Enter the 6-digit code.";
        } else if (!$otp || time() > $otp["expires"]) {
            $error = "Your code expired. Request a new one.";
        } else if ($otp["attempts"] >= 5) {
            $error = "Too many wrong attempts. Request a new code.";
        } else if (password_verify($code, $otp["hash"])) {
            unset($_SESSION["otp"]);
            unset($_SESSION["otp_user_id"]);
            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["fullname"] = $user["fullname"];
            $_SESSION["profile_pic"] = $user["profile_pic"];
            $_SESSION["role"] = $user["role"];

            if ($user["status"] == "denied") {
                header("Location: revise.php");
            } else if ($user["role"] === "admin") {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../resident/dashboard.php");
            }
            exit;
        }else {
            $_SESSION["otp"]["attempts"]++;
            $error = "Incorrect code.";
        }
    }
}

$at = strpos($user["email"], "@");
$maskedEmail = substr($user["email"], 0, 2) . str_repeat("*", max($at - 2, 0)) . substr($user["email"], $at);
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Verify Code";
$path = "../";
$css = "assets/css/auth.css"; ?>
<?php include("../shared/head.php") ?>

<body>
    <?php include("../shared/otp-form.php") ?>
    <?php include("../shared/scripts.php") ?>
</body>

</html>