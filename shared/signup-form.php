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

      <?php if (isset($error)) { ?>
        <div class="auth-alert"><i class="fa fa-exclamation-circle"></i> <?php echo $error ?></div>
      <?php } ?>
      <?php if (isset($success)) { ?>
        <div class="auth-alert auth-alert-success"><i class="fa fa-check-circle"></i> <?php echo $success ?></div>
      <?php } ?>

      <form method="POST" action="signup.php" enctype="multipart/form-data">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">Full Name</label>
            <input type="text" name="fullname" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label">Current Address</label>
            <input type="text" name="address" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone No.</label>
            <input type="text" name="phone" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label">Upload Photo of ID</label>
            <input type="file" name="id_photo" class="form-control" accept="image/*" required>
            <div class="auth-hint">JPG or PNG only.</div>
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