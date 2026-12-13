<?php
session_start();
include("../shared/db.php");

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
    $rows = q('guest', "SELECT * FROM fn_get_user_for_login($1::text)", array($email)) ?: array();
    $user = $rows[0] ?? null;

    if ($user && password_verify($password, $user["password"])) {
      if ($user["status"] == "pending") {
        $error = "Your account is still waiting for admin verification.";
      } else {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["fullname"] = $user["fullname"];
        $_SESSION["profile_pic"] = $user["profile_pic"];
        $_SESSION["role"] = $user["role"];

        if ($user["role"] == "admin") {
          header("Location: ../admin/dashboard.php");
        } elseif ($user["status"] == "denied") {
          header("Location: revise.php");
        } else {
          header("Location: ../resident/dashboard.php");
        }
        exit;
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
$css = "assets/auth.css"; ?>
<?php include("../shared/head.php") ?>

<body>
  <?php include("../shared/login-form.php") ?>
  <?php include("../shared/scripts.php") ?>
  <script>
  document.querySelector(".pw-toggle").addEventListener("click", function () {
    var password = document.getElementById("password");
    var show = password.type === "password";

    password.type = show ? "text" : "password";
    this.querySelector("i").className = show ? "fa fa-eye-slash" : "fa fa-eye";
    this.setAttribute("aria-label", show ? "Hide password" : "Show password");
    this.setAttribute("aria-pressed", show);
  });
</script>
</body>

</html>
