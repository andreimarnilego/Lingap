<div class="auth-wrapper">
  <div class="auth-card">

    <div class="auth-side">
      <a href="<?php echo $path ?>index.php" class="auth-brand">Lingap</a>
      <h2>Join Lingap</h2>
      <p>Create your resident account to access relief services from Brgy. San Roque.</p>
      <ul class="auth-features">
        <li><i class="fa fa-ticket"></i> Receive your relief stub</li>
        <li><i class="fa fa-bullhorn"></i> Get barangay announcements</li>
        <li><i class="fa fa-exclamation-triangle"></i> Ask for help in emergencies</li>
      </ul>
    </div>

    <div class="auth-main">
      <a href="<?php echo $path ?>index.php" class="auth-back"><i class="fa fa-arrow-left"></i> Back to home</a>

      <h1>Sign Up</h1>
      <div class="auth-subtitle">Fill in your details to create an account.</div>

      <?php if (!empty($errors)) { ?>
        <div class="auth-alert"><i class="fa fa-exclamation-circle"></i> Please fix the highlighted fields.</div>
      <?php } ?>
      <?php if (isset($success)) { ?>
        <div class="auth-alert auth-alert-success"><i class="fa fa-check-circle"></i> <?php echo $success ?></div>
      <?php } ?>

      <form method="POST" action="signup.php" enctype="multipart/form-data">
        <div class="row g-3">

          <div class="col-12">
            <label class="form-label">Full Name</label>
            <input type="text" name="fullname" class="form-control <?php echo invalid("fullname") ?>" value="<?php echo old("fullname") ?>" placeholder="Juan Dela Cruz" required>
            <?php feedback("fullname") ?>
          </div>

          <div class="col-12 auth-group-title">Address</div>
          <div class="col-12">
            <label class="form-label">Blk / Lot / House No. &amp; Street</label>
            <input type="text" name="house" class="form-control <?php echo invalid("house") ?>" value="<?php echo old("house") ?>" placeholder="Blk 5 Lot 12, Rizal St." required>
            <?php feedback("house") ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Barangay</label>
            <input type="text" name="barangay" class="form-control <?php echo invalid("barangay") ?>" value="<?php echo old("barangay", "San Roque") ?>" required>
            <?php feedback("barangay") ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">City / Municipality</label>
            <input type="text" name="city" class="form-control <?php echo invalid("city") ?>" value="<?php echo old("city", "Sto. Tomas") ?>" required>
            <?php feedback("city") ?>
          </div>
          <div class="col-12">
            <label class="form-label">Province</label>
            <input type="text" name="province" class="form-control <?php echo invalid("province") ?>" value="<?php echo old("province", "Batangas") ?>" required>
            <?php feedback("province") ?>
          </div>

          <div class="col-12 auth-group-title">Contact</div>
          <div class="col-md-6">
            <label class="form-label">Phone No.</label>
            <div class="input-group">
              <span class="input-group-text">+63</span>
              <input type="text" name="phone" id="phone" class="form-control <?php echo invalid("phone") ?>" value="<?php echo old("phone") ?>" inputmode="numeric" placeholder="912 345 6789" maxlength="12" pattern="[0-9]{3} [0-9]{3} [0-9]{4}" title="Format: 912 345 6789" required>
            </div>
            <?php feedback("phone") ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control <?php echo invalid("email") ?>" value="<?php echo old("email") ?>" placeholder="name@example.com" pattern="[^@\s]+@[^@\s]+\.[^@\s]+" title="Enter a valid email, like name@example.com" required>
            <?php feedback("email") ?>
          </div>

          <div class="col-12 auth-group-title">Security</div>
          <div class="col-md-6">
            <label class="form-label">Password</label>
            <div class="input-group">
              <input type="password" name="password" id="password" class="form-control <?php echo invalid("password") ?>" required>
              <button type="button" class="input-group-text pw-toggle" data-target="password"><i class="fa fa-eye"></i></button>
            </div>
            <?php feedback("password") ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Confirm Password</label>
            <div class="input-group">
              <input type="password" name="confirm" id="confirm" class="form-control <?php echo invalid("confirm") ?>" required>
              <button type="button" class="input-group-text pw-toggle" data-target="confirm"><i class="fa fa-eye"></i></button>
            </div>
            <?php feedback("confirm") ?>
            <div id="confirmMsg" class="auth-hint"></div>
          </div>

          <div class="col-12">
            <ul class="pw-rules" id="pwRules">
              <li data-rule="length"><i class="fa fa-circle-o"></i> At least 8 characters</li>
              <li data-rule="lower"><i class="fa fa-circle-o"></i> At least 1 lowercase character</li>
              <li data-rule="upper"><i class="fa fa-circle-o"></i> At least 1 uppercase character</li>
              <li data-rule="special"><i class="fa fa-circle-o"></i> At least 1 number or special character</li>
            </ul>
          </div>

          <div class="col-12">
            <label class="form-label">Upload Photo of ID</label>
            <input type="file" name="id_photo" class="form-control <?php echo invalid("id_photo") ?>" accept="image/png, image/jpeg" required>
            <?php feedback("id_photo") ?>
            <div class="auth-hint">JPG or PNG, up to 2 MB.</div>
          </div>

        </div>

        <button type="submit" class="btn-auth mt-4">Create Account</button>
      </form>

      <div class="auth-switch">
        Already have an account? <a href="login.php">Login</a>
      </div>
    </div>

  </div>
</div>