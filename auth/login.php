<?php
session_start();
include("../shared/db.php");
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $result = pg_query_params($conn, "SELECT * FROM users WHERE email = $1", array($_POST["email"]));
  $user = pg_fetch_assoc($result);

  if ($user["status"] == "pending") {
    $error = "Your account is still waiting for admin verification.";
  } else {
    $_SESSION["user_id"] = $user["id"];
    $_SESSION["fullname"] = $user["fullname"];
    if ($user["status"] == "denied") {
      header("Location: revise.php");
    } else {
      header("Location: ../resident/dashboard.php");
    }
    exit;
  }
}
?>

<!doctype html>
<html lang="en">

<?php $pageName = "Login" ?>
<?php include("../shared/head.php") ?>

<body>
  <?php include("../shared/topnav.php") ?>
  <?php include("../shared/login-form.php") ?>
  <?php include("../shared/scripts.php") ?>
</body>

</html>