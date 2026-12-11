<div class="container-fluid p-4" style="background-color: #eaeaea;">
  <div class="row justify-content-between align-items-center">
    <div class="col-6 fw-bold fs-4 ps-5" style="letter-spacing: 2px;">
      <nav><a href="<?php echo $base ?>index.php">Lingap</a></nav>
    </div>
    <div class="col-6 justify-content-end align-items-center d-flex gap-3 fw-medium pe-5">

      <?php if(isset($_SESSION["user_id"])) { ?>
      <nav>
        <a href="<?php echo $base ?>resident/profile.php" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
          <?php if(!empty($_SESSION["profile_pic"])) { ?>
          <img src="<?php echo $base . $_SESSION["profile_pic"] ?>" class="rounded-circle" style="width: 35px; height: 35px; object-fit: cover;">
          <?php } else { ?>
          <i class="fa fa-user-circle fa-2x"></i>
          <?php } ?>
          <span><?php echo htmlspecialchars(explode(" ", $_SESSION["fullname"])[0]) ?></span>
        </a>
      </nav>
      <nav><a href="<?php echo $base ?>auth/logout.php">Log out</a></nav>
      <?php } else { ?>
      <nav><a href="<?php echo $base ?>auth/login.php">Sign in</a></nav>
      <nav><a href="#">Donate</a></nav>
      <?php } ?>

      
    </div>
  </div>
</div>