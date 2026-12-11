<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-5 shadow p-4 rounded">
      <div class="h3 text-center mb-4">Login</div>

      <?php if(isset($error)) { ?>
      <div class="alert alert-danger"><?php echo $error ?></div>
      <?php } ?>

      <form method="POST" action="login.php">
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Login</button>
      </form>

      <div class="text-center mt-3 small">
        No account yet? <a href="signup.php">Sign up</a>
      </div>
    </div>
  </div>
</div>
