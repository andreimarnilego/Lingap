<?php

use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . "/../vendor/autoload.php";

function send_login_otp($user)
{
    $code = random_int(100000, 999999);

    $_SESSION["otp"] = array(
        "hash" => password_hash(strval($code), PASSWORD_DEFAULT),
        "expires" => time() + 300,
        "sent_at" => time(),
        "attempts" => 0
    );

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = "smtp.gmail.com";
        $mail->SMTPAuth = true;
        $mail->Username = "projectlingap2026@gmail.com";
        $mail->Password = "nluk bzhz acja iqnu";
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = "UTF-8";

        $mail->setFrom("projectlingap2026@gmail.com", "Lingap");
        $mail->addAddress($user["email"], $user["fullname"]);
        $mail->isHTML(true);
        $mail->Subject = "Your Lingap login code";
        $mail->Body = "<p>Hello " . htmlspecialchars($user["fullname"]) . ",</p>"
            . "<p>Your login code is:</p><h2 style='letter-spacing:6px'>" . $code . "</h2>"
            . "<p>It expires in 5 minutes. If this wasn't you, ignore this email.</p>";
        $mail->AltBody = "Your Lingap login code is " . $code . ". It expires in 5 minutes.";
        $mail->send();
        return true;
    } catch (Exception $e) {
        unset($_SESSION["otp"]);
        return false;
    }
}
