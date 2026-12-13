<?php
date_default_timezone_set("Asia/Manila");
session_start();
include("shared/db.php");

$locations = array("Barangay Hall", "Covered Court");

$categories = array(
    "Food" => array(
        "icon" => "fa-cutlery",
        "subs" => array("Canned goods", "Rice", "Noodles", "Bottled water", "Other food items"),
        "units" => array("packs", "kg", "boxes", "pieces"),
        "hint" => "Non-perishable items are preferred. Please check expiry dates."
    ),
    "Medicine" => array(
        "icon" => "fa-medkit",
        "subs" => array("Fever and pain relief", "Vitamins", "First aid supplies", "Maintenance medicine"),
        "units" => array("boxes", "bottles", "pieces"),
        "hint" => "Medicines must be unexpired and in their original packaging."
    ),
    "Clothes" => array(
        "icon" => "fa-shopping-bag",
        "subs" => array("Adult", "Children", "Infant", "Blankets and towels"),
        "units" => array("pieces", "sets", "bags"),
        "hint" => "Clothes should be clean and in good condition."
    ),
    "Other" => array(
        "icon" => "fa-gift",
        "subs" => array(),
        "units" => array("pieces", "boxes", "sets"),
        "hint" => "Describe what you are donating below."
    )
);

function old($key, $default = "")
{
    return isset($_POST[$key]) ? htmlspecialchars($_POST[$key]) : $default;
}
function oldItem($field, $cat)
{
    return isset($_POST[$field][$cat]) ? htmlspecialchars($_POST[$field][$cat]) : "";
}
function picked($key, $value, $default = false)
{
    if (isset($_POST[$key])) {
        return $_POST[$key] == $value ? "checked" : "";
    }
    return $default ? "checked" : "";
}
function pickedCat($cat)
{
    return isset($_POST["cat"]) && is_array($_POST["cat"]) && in_array($cat, $_POST["cat"]) ? "checked" : "";
}
function pickedSub($cat, $sub)
{
    return isset($_POST["sub"][$cat]) && is_array($_POST["sub"][$cat]) && in_array($sub, $_POST["sub"][$cat]) ? "checked" : "";
}
function sel($key, $value)
{
    return isset($_POST[$key]) && $_POST[$key] == $value ? "selected" : "";
}
function selUnit($cat, $unit)
{
    return isset($_POST["unit"][$cat]) && $_POST["unit"][$cat] == $unit ? "selected" : "";
}
function invalid($key)
{
    global $errors;
    return isset($errors[$key]) ? "is-invalid" : "";
}
function feedback($key)
{
    global $errors;
    if (isset($errors[$key])) {
        echo '<div class="invalid-feedback d-block">' . $errors[$key] . '</div>';
    }
}

$errors = array();
$done = false;

if (isset($_SESSION["donation_done"])) {
    $doneId = (int)$_SESSION["donation_done"];
    unset($_SESSION["donation_done"]);
    $done = pg_fetch_assoc(pg_query_params(
        $conn,
        "SELECT id, method, dropoff_location, preferred_date, preferred_time FROM donations WHERE id = $1",
        array($doneId)
    ));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST["website"])) {
        header("Location: donate.php");
        exit;
    }

    $fullname = trim($_POST["fullname"]);
    $type = $_POST["donor_type"];
    $org = trim($_POST["organization"]);
    $email = strtolower(trim($_POST["email"]));
    $note = trim($_POST["note"]);
    $method = $_POST["method"];
    $location = isset($_POST["location"]) ? $_POST["location"] : "";
    $pickup = trim($_POST["pickup_address"]);
    $date = $_POST["date"];
    $time = $_POST["time"];
    $selected = isset($_POST["cat"]) && is_array($_POST["cat"]) ? $_POST["cat"] : array();

    $digits = preg_replace('/\D/', '', $_POST["phone"]);
    if (strlen($digits) > 10 && substr($digits, 0, 2) == "63") {
        $digits = substr($digits, 2);
    }
    if (substr($digits, 0, 1) == "0") {
        $digits = substr($digits, 1);
    }

    if (!preg_match('/^[\p{L} .\'-]{2,100}$/u', $fullname)) {
        $errors["fullname"] = "Enter the donor's full name (letters only).";
    }
    if (!in_array($type, array("Individual", "Organization"))) {
        $errors["donor_type"] = "Choose a donor type.";
    }
    if ($type == "Organization" && strlen($org) < 2) {
        $errors["organization"] = "Enter the organization name.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors["email"] = "Enter a valid email address.";
    }
    if (!preg_match('/^9\d{9}$/', $digits)) {
        $errors["phone"] = "Enter a valid PH mobile number, like +63 912 345 6789.";
    }
    if (strlen($note) > 500) {
        $errors["note"] = "Note must be 500 characters or fewer.";
    }

    $items = array();
    if (empty($selected)) {
        $errors["items"] = "Choose at least one type of relief item.";
    }
    foreach ($selected as $cat) {
        if (!isset($categories[$cat])) {
            continue;
        }
        $qty = isset($_POST["qty"][$cat]) ? trim($_POST["qty"][$cat]) : "";
        $unit = isset($_POST["unit"][$cat]) ? $_POST["unit"][$cat] : "";
        $details = isset($_POST["details"][$cat]) ? trim($_POST["details"][$cat]) : "";
        $chosenSubs = isset($_POST["sub"][$cat]) && is_array($_POST["sub"][$cat]) ? $_POST["sub"][$cat] : array();
        $subs = array_values(array_intersect($categories[$cat]["subs"], $chosenSubs));

        if (!ctype_digit($qty) || (int)$qty < 1 || (int)$qty > 100000) {
            $errors["qty_" . $cat] = "Enter a quantity of 1 or more.";
        } else if (!in_array($unit, $categories[$cat]["units"])) {
            $errors["qty_" . $cat] = "Choose a unit.";
        }
        if ($cat == "Other" && strlen($details) < 3) {
            $errors["details_Other"] = "Please describe what you are donating.";
        }
        if (strlen($details) > 300) {
            $errors["details_" . $cat] = "Keep details under 300 characters.";
        }

        $items[] = array(
            "category" => $cat,
            "subs" => empty($subs) ? null : implode(", ", $subs),
            "qty" => (int)$qty,
            "unit" => $unit,
            "details" => $details == "" ? null : $details
        );
    }

    if ($method == "drop-off") {
        if (!in_array($location, $locations)) {
            $errors["location"] = "Choose a drop-off location.";
        }
    } else if ($method == "pick-up") {
        if (strlen($pickup) < 8) {
            $errors["pickup"] = "Enter the full pick-up address.";
        }
    } else {
        $errors["method"] = "Choose how the items will reach us.";
    }

    $parsed = DateTime::createFromFormat("Y-m-d", $date);
    if (!$parsed || $parsed->format("Y-m-d") != $date) {
        $errors["date"] = "Choose a valid date.";
    } else if ($date < date("Y-m-d") || $date > date("Y-m-d", strtotime("+60 days"))) {
        $errors["date"] = "Choose a date within the next 60 days.";
    }
    if (!in_array($time, array("Morning", "Afternoon"))) {
        $errors["time"] = "Choose a preferred time.";
    }
    if (empty($_POST["consent"])) {
        $errors["consent"] = "Please confirm before submitting.";
    }

    if (empty($errors)) {
        $phone = "+63 " . substr($digits, 0, 3) . " " . substr($digits, 3, 3) . " " . substr($digits, 6);

        pg_query($conn, "BEGIN");
        $res = pg_query_params(
            $conn,
            "INSERT INTO donations (donor_name, donor_type, organization, email, phone, note, method, dropoff_location, pickup_address, preferred_date, preferred_time)
         VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11) RETURNING id",
            array(
                $fullname,
                $type,
                $type == "Organization" ? $org : null,
                $email,
                $phone,
                $note == "" ? null : $note,
                $method,
                $method == "drop-off" ? $location : null,
                $method == "pick-up" ? $pickup : null,
                $date,
                $time
            )
        );

        $ok = $res ? true : false;
        if ($ok) {
            $donationId = pg_fetch_result($res, 0, 0);
            foreach ($items as $item) {
                $r = pg_query_params(
                    $conn,
                    "INSERT INTO donation_items (donation_id, category, sub_categories, quantity, unit, details) VALUES ($1, $2, $3, $4, $5, $6)",
                    array($donationId, $item["category"], $item["subs"], $item["qty"], $item["unit"], $item["details"])
                );
                if (!$r) {
                    $ok = false;
                }
            }
        }

        if ($ok) {
            pg_query($conn, "COMMIT");
            $_SESSION["donation_done"] = $donationId;
            header("Location: donate.php");
            exit;
        } else {
            pg_query($conn, "ROLLBACK");
            $errors["general"] = "Something went wrong while saving your donation. Please try again.";
        }
    }
}
?>
<!doctype html>
<html lang="en">

<?php $pageName = "Donate";
$path = "";
$css = "assets/css/donate.css"; ?>
<?php include("shared/head.php") ?>

<body>
    <?php include("shared/topnav.php") ?>
    <?php include("shared/donate-form.php") ?>
    <?php include("shared/scripts.php") ?>
    <script src="<?php echo $path ?>assets/js/donate.js"></script>
</body>

</html>