<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-5 shadow p-4 rounded">
      <div class="h3 text-center mb-4">Sign Up</div>

      <?php if (isset($error)) { ?>
        <div class="alert alert-danger"><?php echo $error ?></div>
      <?php } ?>

      <?php if (isset($success)) { ?>
        <div class="alert alert-success"><?php echo $success ?></div>
      <?php } ?>

      <form method="POST" action="signup.php" enctype="multipart/form-data">
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="fullname" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Current Address</label>
          <input type="text" name="address" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Phone No.</label>
          <input type="text" name="phone" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Upload Photo of ID</label>
          <input type="file" name="id_photo" class="form-control" accept="image/*" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Create Account</button>
      </form>

      <div class="text-center mt-3 small">
        Already have an account? <a href="login.php">Login</a>
      </div>
    </div>
  </div>
</div>