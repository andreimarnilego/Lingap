<?php
include("../shared/admin-guard.php");

function resident_post_value(string $key): string
{
    $value = $_POST[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

$id = get_int("id");
if (array_key_exists("id", $_GET) && $id === null) {
    http_response_code(400);
    die("Invalid resident record.");
}
$id = $id ?? 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_check();
    $rawId = $_POST["id"] ?? "";
    $postedId = $rawId === "" ? 0 : (is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false);
    if ($postedId === false || $postedId < 0) {
        http_response_code(400);
        die("Invalid resident record.");
    }
    $id = $postedId;

    $dob = resident_post_value("date_of_birth");
    $movedMonth = resident_post_value("moved_in");
    $dobValid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)
        && checkdate((int)substr($dob, 5, 2), (int)substr($dob, 8, 2), (int)substr($dob, 0, 4));
    $movedValid = preg_match('/^\d{4}-\d{2}$/', $movedMonth)
        && checkdate((int)substr($movedMonth, 5, 2), 1, (int)substr($movedMonth, 0, 4));

    if (!$dobValid || !$movedValid) {
        flash("danger", "Enter a valid date of birth and month/year moved in.");
    } else {
        $result = q(
            'admin',
            "CALL sp_save_resident_details(
                $1::int, $2::text, $3::text, $4::text, $5::text, $6::date,
                $7::text, $8::text, $9::text, $10::text, $11::text, $12::text,
                $13::text, $14::text, $15::text, $16::text, $17::text, $18::text,
                $19::text, $20::date, $21::text, $22::text
            )",
            [
                $id > 0 ? $id : null,
                resident_post_value("first_name"),
                resident_post_value("middle_name"),
                resident_post_value("last_name"),
                resident_post_value("name_suffix"),
                $dob,
                resident_post_value("birth_city"),
                resident_post_value("birth_province"),
                resident_post_value("sex_gender"),
                resident_post_value("civil_status"),
                resident_post_value("citizenship"),
                resident_post_value("house_lot_unit"),
                resident_post_value("block_building"),
                resident_post_value("street_name"),
                resident_post_value("purok_zone_sitio"),
                resident_post_value("subdivision_village"),
                resident_post_value("barangay"),
                resident_post_value("city_municipality"),
                resident_post_value("province"),
                $movedMonth . "-01",
                resident_post_value("residency_tenure"),
                resident_post_value("household_head_landlord"),
            ]
        );

        if ($result === false) {
            flash("danger", db_error());
        } else {
            flash("success", $id > 0 ? "Resident details updated." : "Resident record added.");
            header("Location: users.php?view=all");
            exit;
        }
    }
    header("Location: resident-details.php?id=" . $id);
    exit;
}

$residentRows = $id > 0 ? q('admin', "SELECT * FROM fn_resident_details($1::int)", [$id]) : [];
$loadError = $residentRows === false ? db_error() : "";
$resident = $residentRows[0] ?? [];
$notFound = $id > 0 && !$resident;
foreach (
    [
        "resident_id",
        "user_id",
        "fullname",
        "first_name",
        "middle_name",
        "last_name",
        "name_suffix",
        "date_of_birth",
        "birth_city",
        "birth_province",
        "sex_gender",
        "civil_status",
        "citizenship",
        "house_lot_unit",
        "block_building",
        "street_name",
        "purok_zone_sitio",
        "subdivision_village",
        "barangay",
        "city_municipality",
        "province",
        "moved_in",
        "residency_tenure",
        "household_head_landlord"
    ] as $field
) {
    $resident[$field] = $resident[$field] ?? "";
}
?>
<!doctype html>
<html lang="en">

<?php $pageName = $id > 0 ? "Edit Resident Details" : "Add Resident";
$path = "../";
$css = "assets/css/dashboard.css"; ?>
<?php include("../shared/head.php") ?>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/admin.css">

<body>
    <div class="container admin-page">
        <?php $active = "users";
        include("../shared/admin-bar.php"); ?>

        <?php if ($loadError): ?>
            <div class="alert alert-danger"><?= h($loadError) ?></div>
        <?php elseif ($notFound): ?>
            <section class="dash-card">
                <div class="alert alert-danger mb-0">Resident record not found.</div>
            </section>
        <?php else: ?>
            <section class="dash-card resident-detail-form">
                <div class="section-heading">
                    <div class="section-icon"><i class="fa-solid fa-address-card"></i></div>
                    <div>
                        <h5><?= $id > 0 ? "Edit resident details" : "Add resident" ?></h5>
                        <p><?= $id > 0 ? h($resident["fullname"]) . " &middot; Record #" . (int)$resident["resident_id"] : "Create a resident details record without creating a Lingap login account." ?></p>
                    </div>
                </div>

                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id > 0 ? (int)$resident["resident_id"] : "" ?>">

                    <fieldset class="resident-form-section">
                        <legend>Core identity details</legend>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label" for="last_name">Last name</label>
                                <input id="last_name" name="last_name" class="form-control" maxlength="100" value="<?= h($resident["last_name"]) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="first_name">First name</label>
                                <input id="first_name" name="first_name" class="form-control" maxlength="100" value="<?= h($resident["first_name"]) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="middle_name">Middle name</label>
                                <input id="middle_name" name="middle_name" class="form-control" maxlength="100" value="<?= h($resident["middle_name"]) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="name_suffix">Suffix (if any)</label>
                                <input id="name_suffix" name="name_suffix" class="form-control" maxlength="30" value="<?= h($resident["name_suffix"]) ?>" placeholder="Jr., Sr., III">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="date_of_birth">Date of birth</label>
                                <input id="date_of_birth" name="date_of_birth" type="date" class="form-control" max="<?= date("Y-m-d") ?>" value="<?= h($resident["date_of_birth"]) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="birth_city">City / municipality of birth</label>
                                <input id="birth_city" name="birth_city" class="form-control" maxlength="100" value="<?= h($resident["birth_city"]) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="birth_province">Province of birth</label>
                                <input id="birth_province" name="birth_province" class="form-control" maxlength="100" value="<?= h($resident["birth_province"]) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="sex_gender">Sex / gender</label>
                                <select id="sex_gender" name="sex_gender" class="form-select" required>
                                    <option value="">Select</option>
                                    <?php foreach (["Male", "Female", "Other", "Prefer not to say"] as $option): ?>
                                        <option value="<?= h($option) ?>" <?= $resident["sex_gender"] === $option ? "selected" : "" ?>><?= h($option) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="civil_status">Civil status</label>
                                <select id="civil_status" name="civil_status" class="form-select" required>
                                    <option value="">Select</option>
                                    <?php foreach (["Single", "Married", "Widowed", "Separated", "Divorced", "Annulled"] as $option): ?>
                                        <option value="<?= h($option) ?>" <?= $resident["civil_status"] === $option ? "selected" : "" ?>><?= h($option) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="citizenship">Citizenship / nationality</label>
                                <input id="citizenship" name="citizenship" class="form-control" maxlength="100" value="<?= h($resident["citizenship"]) ?>" required>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="resident-form-section">
                        <legend>Residency and complete address</legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="house_lot_unit">House / lot / unit number</label>
                                <input id="house_lot_unit" name="house_lot_unit" class="form-control" maxlength="120" value="<?= h($resident["house_lot_unit"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="block_building">Block / building</label>
                                <input id="block_building" name="block_building" class="form-control" maxlength="120" value="<?= h($resident["block_building"]) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="street_name">Street name</label>
                                <input id="street_name" name="street_name" class="form-control" maxlength="120" value="<?= h($resident["street_name"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="purok_zone_sitio">Purok / zone / sitio</label>
                                <input id="purok_zone_sitio" name="purok_zone_sitio" class="form-control" maxlength="120" value="<?= h($resident["purok_zone_sitio"]) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="subdivision_village">Subdivision / village</label>
                                <input id="subdivision_village" name="subdivision_village" class="form-control" maxlength="120" value="<?= h($resident["subdivision_village"]) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="barangay">Barangay</label>
                                <input id="barangay" name="barangay" class="form-control" maxlength="100" value="<?= h($resident["barangay"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="city_municipality">City / municipality</label>
                                <input id="city_municipality" name="city_municipality" class="form-control" maxlength="100" value="<?= h($resident["city_municipality"]) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="province">Province</label>
                                <input id="province" name="province" class="form-control" maxlength="100" value="<?= h($resident["province"]) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="moved_in">Month and year moved in</label>
                                <input id="moved_in" name="moved_in" type="month" class="form-control" max="<?= date("Y-m") ?>" value="<?= $resident["moved_in"] ? h(date("Y-m", strtotime($resident["moved_in"]))) : "" ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="residency_tenure">Residency status / tenure</label>
                                <select id="residency_tenure" name="residency_tenure" class="form-select" required>
                                    <option value="">Select</option>
                                    <?php foreach (["Homeowner", "Tenant/Renter", "Boarder", "Living with relatives"] as $option): ?>
                                        <option value="<?= h($option) ?>" <?= $resident["residency_tenure"] === $option ? "selected" : "" ?>><?= h($option) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="household_head_landlord">Household head / landlord</label>
                                <input id="household_head_landlord" name="household_head_landlord" class="form-control" maxlength="200" value="<?= h($resident["household_head_landlord"]) ?>" required>
                            </div>
                        </div>
                    </fieldset>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn-request"><i class="fa-solid fa-floppy-disk"></i> <?= $id > 0 ? "Save resident details" : "Add resident" ?></button>
                        <a href="users.php?view=all" class="btn-mini btn-mini-no text-decoration-none">Cancel</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </div>
    <?php include("../shared/scripts.php") ?>
</body>

</html>