<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-side">
            <a href="<?php echo $path ?>index.php" class="auth-brand">LINGAP</a>
            <h2>Check your email</h2>
            <p>We added one more step to keep your account and relief records safe.</p>
            <ul class="auth-features">
                <li><i class="fa fa-envelope"></i> Code sent to your email</li>
                <li><i class="fa fa-clock-o"></i> Expires in 5 minutes</li>
            </ul>
        </div>

        <div class="auth-main">
            <a href="login.php" class="auth-back"><i class="fa fa-arrow-left"></i> Back to login</a>
            <h1>Enter your code</h1>
            <p class="auth-subtitle">We sent a 6-digit code to <b><?php echo $maskedEmail ?></b></p>

            <?php if ($error != "") { ?>
                <div class="auth-alert"><?php echo $error ?></div>
            <?php } ?>
            <?php if ($success != "") { ?>
                <div class="auth-alert auth-alert-success"><?php echo $success ?></div>
            <?php } ?>

            <form method="POST">
                <div class="otp-boxes mb-3">
                    <?php for ($i = 0; $i < 6; $i++) { ?>
                        <input type="text" class="otp-box" maxlength="1" inputmode="numeric" autocomplete="off">
                    <?php } ?>
                </div>
                <input type="hidden" name="code" id="otp-code">
                <button type="submit" class="btn-auth">Verify</button>
            </form>

            <form method="POST" class="auth-switch">
                <button type="submit" name="resend" class="auth-link-btn">Resend code</button>
            </form>
        </div>
    </div>
</div>

<script>
    const boxes = document.querySelectorAll(".otp-box");
    const hidden = document.getElementById("otp-code");

    function update() {
        hidden.value = Array.from(boxes).map(b => b.value).join("");
    }

    boxes.forEach((box, i) => {
        box.addEventListener("input", () => {
            box.value = box.value.replace(/\D/g, "");
            if (box.value && i < boxes.length - 1) boxes[i + 1].focus();
            update();
        });
        box.addEventListener("keydown", (e) => {
            if (e.key == "Backspace" && !box.value && i > 0) boxes[i - 1].focus();
        });
        box.addEventListener("paste", (e) => {
            e.preventDefault();
            const text = e.clipboardData.getData("text").replace(/\D/g, "").slice(0, 6);
            text.split("").forEach((c, n) => boxes[n].value = c);
            boxes[Math.min(text.length, 5)].focus();
            update();
        });
    });

    boxes[0].focus();
</script>