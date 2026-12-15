<?php
$active = $active ?? "";
$adminLinks = [
    "dashboard"     => ["dashboard.php",     "Dashboard",        "fa-gauge"],
    "users"         => ["users.php",         "Residents",        "fa-users"],
    "distributions" => ["distributions.php", "Relief operation", "fa-people-carry-box"],
    "announcements" => ["announcements.php", "Announcements",    "fa-bullhorn"],
    "requests"      => ["requests.php",      "Emergency help",   "fa-clipboard-list"],
    "donations"     => ["donations.php",     "Donations",        "fa-boxes-stacked"],
    "feedback"      => ["feedback.php",      "Feedback",         "fa-comments"],
    "reports"       => ["reports.php",       "Reports",          "fa-chart-column"],
];
?>
<nav class="admin-bar">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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