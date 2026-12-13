<div class="container-xl topnav">
  <div class="topnav-inner">

    <a href="<?php echo $path ?>index.php" class="topnav-brand">Lingap</a>

    <div class="topnav-links">
      <?php if (isset($_SESSION["user_id"])) { ?>
        <a href="<?php echo $path ?>resident/profile.php" class="topnav-profile">
          <?php if (!empty($_SESSION["profile_pic"])) { ?>
            <img src="<?php echo $path . $_SESSION["profile_pic"] ?>" class="topnav-avatar" alt="Profile picture">
          <?php } else { ?>
            <div class="topnav-avatar-empty"><i class="fa fa-user"></i></div>
          <?php } ?>
          <span><?php echo htmlspecialchars(explode(" ", $_SESSION["fullname"])[0]) ?></span>
        </a>
        <a href="<?php echo $path ?>auth/logout.php" class="btn-topnav">Log out</a>
      <?php } else { ?>
        <a href="<?php echo $path ?>auth/login.php" class="btn-topnav">Sign in</a>
        <a href="<?php echo $path ?>donate.php" class="btn-topnav-solid">Donate</a>
      <?php } ?>
    </div>

  </div>
</div>