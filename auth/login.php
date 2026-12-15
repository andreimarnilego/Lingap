<?php
session_start();
include("../shared/db.php");
include("../shared/mail.php");

function old($key)
{
  return isset($_POST[$key]) ? htmlspecialchars($_POST[$key]) : "";
}
function invalid($key)
{
  global $errors;
  return isset($errors[$key]) ? "is-invalid" : "";
}
function feedback($key)
{
  global $errors;
  if (isset($errors[$key])) {
    echo '<div class="invalid-feedback d-block">' . $errors[$key] . '</div>';
  }
}

$errors = array();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $email = strtolower(trim($_POST["email"]));
  $password = $_POST["password"];

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors["email"] = "Enter a valid email address.";
  }
  if ($password == "") {
    $errors["password"] = "Enter your password.";
  }

  if (empty($errors)) {
    $result = pg_query_params($conn, "SELECT * FROM users WHERE email = $1", array($email));
    $user = pg_fetch_assoc($result);

    if ($user && password_verify($password, $user["password"])) {
      if ($user["status"] == "pending") {
        $error = "Your account is still waiting for admin verification.";
      } else if (send_login_otp($user)) {
        session_regenerate_id(true);
        $_SESSION["otp_user_id"] = $user["id"];
        header("Location: verify-otp.php");
        exit;
      } else {
        $error = "We couldn't send the code. Please try again.";
      }
    } else {
      $errors["password"] = "Incorrect email or password.";
    }
  }
}
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Login";
$path = "../";
$css = "assets/css/auth.css"; ?>
<?php include("../shared/head.php") ?>

<body>
  <?php include("../shared/login-form.php") ?>
  <?php include("../shared/scripts.php") ?>
</body>

</html>