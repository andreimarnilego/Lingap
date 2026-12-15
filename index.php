<?php session_start(); ?>
<!doctype html>
<html lang="en">

<?php $pageName = "Home"; $path = ""; ?>
<?php include("shared/head.php") ?>

<body class="landing">
  <div class="landing-bg"></div>

  <div class="landing-content">
    <?php include("shared/topnav.php") ?>

    <section class="landing-hero">
      <div class="container">
        <h4 class="hero-tagline">Web-based Relief operation for Brgy. San Roque</h4>
        <h1 class="hero-title">Lingap</h1>
        <p class="hero-text">Lingap is a web-based relief operation system that aims to provide efficient and effective
          assistance to the residents of Brgy. San Roque during times of crisis or disaster.</p>
      </div>
      <a href="#about" class="hero-scroll" aria-label="Scroll to about section"><i class="fa fa-angle-down"></i></a>
    </section>

    <section class="landing-about" id="about">
      <div class="container-xl">
        <div class="row g-4">

          <div class="col-lg-6">
            <div class="about-card">
              <div class="about-icon"><i class="fa fa-map-marker"></i></div>
              <h3>About Brgy. San Roque</h3>
              <p>Brgy. San Roque is a barangay located in the municipality of Sto. Tomas, Province of Batangas.
                It serves its community through various public services, programs,
                and initiatives that aim to support the welfare and well-being of its residents.
                One of its important responsibilities is conducting relief operations and
                providing assistance to families in need, especially during times of emergencies and community-wide initiatives.</p>
            </div>
          </div>

          <div class="col-lg-6">
            <div class="about-card">
              <div class="about-icon"><i class="fa fa-heart"></i></div>
              <h3>About Lingap</h3>
              <p>Lingap is a web-based platform designed to improve the connection between the barangay administration and
                its residents. It aims to streamline relief operations by organizing resident information, managing assistance distribution,
                and providing updates on community programs and announcements. Through this platform, the barangay seeks
                to make public services more organized, accessible, and transparent for everyone.</p>
            </div>
          </div>

        </div>
      </div>
    </section>
  </div>

  <?php include("shared/scripts.php") ?>
</body>

</html>