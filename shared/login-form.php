<div class="auth-wrapper">
  <div class="auth-card">

    <div class="auth-side">
      <a href="<?php echo $path ?>index.php" class="auth-brand">Lingap</a>
      <h2>Welcome back</h2>
      <p>Sign in to see your relief stubs, announcements and requests for Brgy. San Roque.</p>
      <ul class="auth-features">
        <li><i class="fa fa-ticket"></i> Check your relief stub</li>
        <li><i class="fa fa-bullhorn"></i> Read barangay announcements</li>
        <li><i class="fa fa-exclamation-triangle"></i> Request emergency help</li>
      </ul>
    </div>

    <div class="auth-main">
      <a href="<?php echo $path ?>index.php" class="auth-back"><i class="fa fa-arrow-left"></i> Back to home</a>

      <h1>Login</h1>
      <div class="auth-subtitle">Enter your email and password to continue.</div>

      <?php if (isset($error)) { ?>
        <div class="auth-alert"><i class="fa fa-exclamation-circle"></i> <?php echo $error ?></div>
      <?php } ?>

      <form method="POST" action="login.php" novalidate>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control <?php echo invalid("email") ?>" value="<?php echo old("email") ?>" placeholder="name@example.com">
          <?php feedback("email") ?>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <div class="input-group">
            <input type="password" name="password" id="password" class="form-control <?php echo invalid("password") ?>">
            <button type="button" class="input-group-text pw-toggle" aria-label="sow password" aria-pressed="false">
              <i class="fa fa-eye"></i>
            </button>
          </div>
          <?php feedback("password") ?>
        </div>
        <button type="submit" class="btn-auth">Login</button>
      </form>

      <div class="auth-switch">
        No account yet? <a href="signup.php">Sign up</a>
      </div>
    </div>

  </div>
</div>