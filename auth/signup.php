<?php
include("../shared/db.php");
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $fullname = $_POST["fullname"];
  $address = $_POST["address"];
  $phone = $_POST["phone"];
  $email = $_POST["email"];
  $password = $_POST["password"];
  $ext = strtolower(pathinfo($_FILES["id_photo"]["name"], PATHINFO_EXTENSION));

  if ($password != $_POST["confirm"]) {
    $error = "Passwords do not match.";
  } else if (!in_array($ext, array("jpg", "jpeg", "png"))) {
    $error = "ID photo must be JPG or PNG.";
  } else {
    $check = pg_query_params($conn, "SELECT id FROM users WHERE email = $1", array($email));
    if (pg_num_rows($check) > 0) {
      $error = "Email is already registered.";
    } else {
      $photo = "uploads/ids/" . uniqid() . "." . $ext;
      move_uploaded_file($_FILES["id_photo"]["tmp_name"], $photo);
      $hash = password_hash($password, PASSWORD_DEFAULT);
      pg_query_params(
        $conn,
        "INSERT INTO users (fullname, address, phone, email, password, id_photo, status) VALUES ($1, $2, $3, $4, $5, $6, 'approved')",
        array($fullname, $address, $phone, $email, $hash, $photo)
      );
      $success = "Account created! You can now log in.";
    }
  }
}
?>

<!doctype html>
<html lang="en">

<?php $pageName = "Sign Up" ?>
<?php include("../shared/head.php") ?>

<body>
  <?php include("../shared/topnav.php") ?>
  <?php include("../shared/signup-form.php") ?>
  <?php include("../shared/scripts.php") ?>
</body>

</html>