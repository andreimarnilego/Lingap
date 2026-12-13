<?php
$active = $active ?? "";
$adminLinks = [
"dashboard" => ["dashboard.php", "Dashboard",        "fa-gauge"],
"users"     => ["users.php",     "Residents",        "fa-users"],
"requests"  => ["requests.php",  "Relief operation", "fa-clipboard-list"],
"donations" => ["donations.php", "Donations",        "fa-boxes-stacked"],
"reports"   => ["reports.php",   "Reports",          "fa-chart-column"],
];
?>
<nav class="admin-bar">
<?php foreach ($adminLinks as $key => [$href, $label, $icon]): ?>
<a href="<?= $href ?>" class="<?= $key === $active ? "active" : "" ?>">
    <i class="fa-solid <?= $icon ?>"></i> <?= $label ?>
</a>
<?php endforeach; ?>
<a href="../auth/logout.php" class="ms-auto"><i class="fa-solid fa-right-from-bracket"></i> Log out</a>
</nav>

<?php if ($flash = take_flash()): ?>
<div class="alert alert-<?= h($flash["type"]) ?>"><?= h($flash["msg"]) ?></div>
<?php endif; ?>