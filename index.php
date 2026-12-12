<?php session_start(); ?>
<!doctype html>
<html lang="en">

<?php $pageName = "Home";
$path = ""; ?>
<?php include("shared/head.php") ?>

<body>
  <?php include("shared/topnav.php") ?>

  <div class="container d-flex flex-column text-center justify-content-center min-vh-100">
    <div class="row">
      <div class="col p-3">
        <h4 class="fw-semibold">Web-based Relief operation for Brgy. San Roque</h4>
      </div>
    </div>
    <div class="row">
      <div class="col">
        <h1 class="fw-bold" style="letter-spacing: 2px;">Lingap</h1>
      </div>
    </div>
    <div class="row">
      <div class="col p-3 fw-medium">
        <p>Lingap is a web-based relief operation system that aims to provide efficient and effective
          assistance to the residents of Brgy. San Roque during times of crisis or disaster.</p>
      </div>
    </div>
  </div>

  <div class="container-fluid">
    <div class="row">
      <div class="col-6">
        <h3>About Brgy. San Roque</h3>
        <p>Brgy. San Roque is a barangay located in the municipality of Sto. Tomas, Province of Batangas.
          It serves its community through various public services, programs,
          and initiatives that aim to support the welfare and well-being of its residents.
          One of its important responsibilities is conducting relief operations and
          providing assistance to families in need, especially during times of emergencies and community-wide initiatives.
        </p>
      </div>
      <div class="col-6">
        <img>
      </div>
    </div>

    <div class="row">
      <div class="col-6">
        <img>
      </div>
      <div class="col-6">
        <h3>About Lingap</h3>
        <p>Lingap is a web-based platform designed to improve the connection between the barangay administration and
          its residents. It aims to streamline relief operations by organizing resident information, managing assistance distribution,
          and providing updates on community programs and announcements. Through this platform, the barangay seeks
          to make public services more organized, accessible, and transparent for everyone.
        </p>
      </div>
    </div>
  </div>

  <?php include("shared/scripts.php") ?>
</body>

</html>