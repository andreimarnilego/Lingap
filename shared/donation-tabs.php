<?php
$tab = $tab ?? "";
?>
<div class="d-flex gap-2 mb-4">
    <a href="donation-offers.php" class="btn-mini <?= $tab === "offers" ? "btn-mini-ok" : "btn-mini-no" ?> text-decoration-none" style="padding:9px 16px;">
        <i class="fa-solid fa-globe"></i> Website donations</a>
    <a href="donations.php" class="btn-mini <?= $tab === "records" ? "btn-mini-ok" : "btn-mini-no" ?> text-decoration-none" style="padding:9px 16px;">
        <i class="fa-solid fa-boxes-stacked"></i> Received &amp; inventory</a>
</div>