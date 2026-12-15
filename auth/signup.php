<?php
include("../shared/db.php");

function old($key, $default = "")
{
  return isset($_POST[$key]) ? htmlspecialchars($_POST[$key]) : $default;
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
  $fullname = trim($_POST["fullname"]);
  $house = trim($_POST["house"]);
  $barangay = trim(preg_replace('/^(brgy\.?|barangay)\s*/i', "", trim($_POST["barangay"])));
  $city = trim($_POST["city"]);
  $province = trim($_POST["province"]);
  $email = strtolower(trim($_POST["email"]));
  $password = $_POST["password"];
  $file = $_FILES["id_photo"];
  $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

  $digits = preg_replace('/\D/', '', $_POST["phone"]);
  if (strlen($digits) > 10 && substr($digits, 0, 2) == "63") {
    $digits = substr($digits, 2);
  }
  if (substr($digits, 0, 1) == "0") {
    $digits = substr($digits, 1);
  }

  if (!preg_match('/^[\p{L} .\'-]{2,100}$/u', $fullname)) {
    $errors["fullname"] = "Enter your full name (letters only).";
  }
  if ($house == "") {
    $errors["house"] = "Enter your block and lot or house number.";
  }
  if ($barangay == "") {
    $errors["barangay"] = "Enter your barangay.";
  }
  if ($city == "") {
    $errors["city"] = "Enter your city or municipality.";
  }
  if ($province == "") {
    $errors["province"] = "Enter your province.";
  }
  if (!preg_match('/^\d{10}$/', $digits)) {
    $errors["phone"] = "Enter a 10-digit phone number, like +63 000 000 0000.";
  }

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors["email"] = "Enter a valid email address.";
  } else {
    $check = pg_query_params($conn, "SELECT id FROM users WHERE email = $1", array($email));
    if (pg_num_rows($check) > 0) {
      $errors["email"] = "This email is already registered.";
    }
  }

  if (strlen($password) < 8 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[\d\W_]/', $password)) {
    $errors["password"] = "Password doesn't meet the requirements.";
  }
  if ($password != $_POST["confirm"]) {
    $errors["confirm"] = "Passwords do not match.";
  }

  if ($file["error"] == UPLOAD_ERR_INI_SIZE || $file["size"] > 2 * 1024 * 1024) {
    $errors["id_photo"] = "Photo must be 2 MB or smaller.";
  } else if ($file["error"] != UPLOAD_ERR_OK) {
    $errors["id_photo"] = "Please upload a photo of your ID.";
  } else if (!in_array($ext, array("jpg", "jpeg", "png")) || !getimagesize($file["tmp_name"])) {
    $errors["id_photo"] = "ID photo must be a JPG or PNG image.";
  }

  if (empty($errors)) {
    $address = $house . ", Brgy. " . $barangay . ", " . $city . ", " . $province;
    $phone = "+63 " . substr($digits, 0, 3) . " " . substr($digits, 3, 3) . " " . substr($digits, 6);

    if (!is_dir("uploads/ids")) {
      mkdir("uploads/ids", 0777, true);
    }
    $photo = "uploads/ids/" . uniqid() . "." . $ext;
    move_uploaded_file($file["tmp_name"], $photo);

    $hash = password_hash($password, PASSWORD_DEFAULT);
    pg_query_params(
      $conn,
      "INSERT INTO users (fullname, address, phone, email, password, id_photo, status) VALUES ($1, $2, $3, $4, $5, $6, 'pending')",
      array($fullname, $address, $phone, $email, $hash, $photo)
    );

    $success = "Registration request submitted. An admin must approve your account before you can log in.";
    $_POST = array();
  }
}
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Sign Up";
$path = "../";
$css = "assets/auth.css"; ?>
<?php include("../shared/head.php") ?>

<body>
  <?php include("../shared/signup-form.php") ?>
  <?php include("../shared/scripts.php") ?>
  <script src="<?php echo $path ?>assets/js/signup.js"></script>
</body>

</html>