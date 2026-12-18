<?php
// donation.php: the donation form in PHP. Run donation.sql once in phpMyAdmin first.

// ---------- 1. Connect with MySQLi procedural (Week 11) ----------
try {
    $conn = mysqli_connect("localhost", "root", "", "charity");
    mysqli_set_charset($conn, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}

// ---------- 2. Choices for the selects and radio buttons (Week 8: associative arrays) ----------
$states    = ["AL" => "Alabama", "AK" => "Alaska", "CA" => "California", "NY" => "New York", "TX" => "Texas", "DH" => "Dhaka", "CT" => "Chattogram", "RA" => "Rajshahi", "KH" => "Khulna", "BA" => "Barishal", "SY" => "Sylhet", "RG" => "Rangpur", "MY" => "Mymensingh"];
$countries = ["US" => "United States", "CA" => "Canada", "UK" => "United Kingdom", "BD" => "Bangladesh"];
$amounts   = ["0" => "None", "50" => "$50", "75" => "$75", "100" => "$100", "250" => "$250", "other" => "Other"];

$fields = ["firstName", "lastName", "company", "address1", "address2", "city", "state", "zipCode", "country",
           "phone", "fax", "email", "donationAmount", "otherAmount", "monthlyAmount", "monthsCount",
           "donationType", "honoreeName", "acknowledgeTo", "honoreeAddress", "honoreeCity", "honoreeState",
           "honoreeZip", "publicName", "comments"];
$boxes  = ["recurring", "anonymous", "matchingGift", "saveCost", "contactEmail", "contactMail",
           "contactPhone", "contactFax", "newsletterEmail", "newsletterMail", "volunteer"];

// ---------- 3. Helper functions (Week 8 functions, Week 9 cleaning and escaping) ----------
function test_input(string $data): string {
    return stripslashes(trim($data));
}
function v(string $f): string {                       // sticky value, escaped for HTML
    return htmlspecialchars($GLOBALS["data"][$f]);
}
function err(string $f): string {                     // error message beside a field
    return isset($GLOBALS["errors"][$f]) ? "<span class='error'>{$GLOBALS["errors"][$f]}</span>" : "";
}
function chk(bool $on): string {                      // keep a checkbox or radio button ticked
    return $on ? "checked" : "";
}
function options(array $list, string $selected): string {
    $html = "";
    foreach ($list as $code => $text) {
        $sel = ($selected === (string) $code) ? " selected" : "";
        $html .= "<option value='$code'$sel>$text</option>";
    }
    return $html;
}

// ---------- 4. Empty values on the first visit ----------
$data = [];
foreach ($fields as $f) { $data[$f] = ""; }
$data["donationAmount"] = "0";
$box = [];
foreach ($boxes as $b) { $box[$b] = false; }
$errors = [];

// ---------- 5. Validate in PHP when the form is submitted (Week 9) ----------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    foreach ($fields as $f) { $data[$f] = test_input($_POST[$f] ?? ""); }
    foreach ($boxes as $b)  { $box[$b] = isset($_POST[$b]); }

    // Required fields
    foreach (["firstName", "lastName", "address1", "city", "state", "zipCode", "country", "email"] as $f) {
        if ($data[$f] === "") { $errors[$f] = "This field is required"; }
    }

    // Formats
    foreach (["firstName", "lastName", "honoreeName"] as $f) {
        if ($data[$f] !== "" && !preg_match("/^[a-zA-Z-' ]*$/", $data[$f])) {
            $errors[$f] = "Only letters and white space allowed";
        }
    }
    if ($data["state"] !== "" && !isset($states[$data["state"]]))         { $errors["state"] = "Choose a state from the list"; }
    if ($data["country"] !== "" && !isset($countries[$data["country"]]))  { $errors["country"] = "Choose a country from the list"; }
    if ($data["honoreeState"] !== "" && !isset($states[$data["honoreeState"]])) { $errors["honoreeState"] = "Choose a state from the list"; }
    foreach (["zipCode", "honoreeZip"] as $f) {
        if ($data[$f] !== "" && !preg_match("/^[A-Za-z0-9 -]{3,10}$/", $data[$f])) { $errors[$f] = "Invalid zip code"; }
    }
    foreach (["phone", "fax"] as $f) {
        if ($data[$f] !== "" && !preg_match("/^[0-9 +()-]{7,20}$/", $data[$f])) { $errors[$f] = "Invalid number"; }
    }
    if ($data["email"] !== "" && !filter_var($data["email"], FILTER_VALIDATE_EMAIL)) {
        $errors["email"] = "Invalid email format";
    }

    // Donation amount: one of the buttons, or a number under "Other"
    $amount = 0;
    if ($data["donationAmount"] === "other") {
        $amount = filter_var($data["otherAmount"], FILTER_VALIDATE_FLOAT);
        if ($amount === false || $amount <= 0) { $errors["donationAmount"] = "Type the other amount as a number above 0"; }
    } elseif (isset($amounts[$data["donationAmount"]])) {
        $amount = (float) $data["donationAmount"];
    } else {
        $errors["donationAmount"] = "Choose an amount";
    }

    // Recurring: a monthly amount and a number of months are needed when it is ticked
    $monthly = $months = null;
    if ($box["recurring"]) {
        $monthly = filter_var($data["monthlyAmount"], FILTER_VALIDATE_FLOAT);
        $months  = filter_var($data["monthsCount"], FILTER_VALIDATE_INT);
        if ($monthly === false || $monthly <= 0 || $months === false || $months < 1) {
            $errors["recurring"] = "Enter a monthly amount above 0 and the number of months";
        }
    }
    if (!isset($errors["donationAmount"]) && $amount == 0 && !$box["recurring"]) {
        $errors["donationAmount"] = "Choose an amount or set up a recurring donation";
    }

    // Honorarium / memorial: a name is needed when a type is chosen
    if (!in_array($data["donationType"], ["", "honor", "memory"])) { $errors["donationType"] = "Choose an option"; }
    if ($data["donationType"] !== "" && $data["honoreeName"] === "") { $errors["honoreeName"] = "Enter a name"; }

    // ---------- 6. No errors: save with a prepared statement, then redirect (Week 11, Week 9) ----------
    if (count($errors) == 0) {
        $contact = $newsletter = [];
        foreach (["contactEmail" => "E-mail", "contactMail" => "Postal Mail", "contactPhone" => "Telephone", "contactFax" => "Fax"] as $b => $t) {
            if ($box[$b]) { $contact[] = $t; }
        }
        foreach (["newsletterEmail" => "E-mail", "newsletterMail" => "Postal Mail"] as $b => $t) {
            if ($box[$b]) { $newsletter[] = $t; }
        }
        $contactBy = implode(", ", $contact);
        $newsBy    = implode(", ", $newsletter);
        $recurring = (int) $box["recurring"];
        $anonymous = (int) $box["anonymous"];
        $matching  = (int) $box["matchingGift"];
        $saveCost  = (int) $box["saveCost"];
        $volunteer = (int) $box["volunteer"];
        $d = $data;

        $sql = "INSERT INTO donations (first_name, last_name, company, address1, address2, city, state, zip_code,
                    country, phone, fax, email, amount, recurring, monthly_amount, months_count, donation_type,
                    honoree_name, acknowledge_to, honoree_address, honoree_city, honoree_state, honoree_zip,
                    public_name, anonymous, matching_gift, save_cost, comments, contact_by, newsletter_by, volunteer)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssssssssssdidissssssssiiisssi",
            $d["firstName"], $d["lastName"], $d["company"], $d["address1"], $d["address2"], $d["city"],
            $d["state"], $d["zipCode"], $d["country"], $d["phone"], $d["fax"], $d["email"],
            $amount, $recurring, $monthly, $months, $d["donationType"], $d["honoreeName"],
            $d["acknowledgeTo"], $d["honoreeAddress"], $d["honoreeCity"], $d["honoreeState"],
            $d["honoreeZip"], $d["publicName"], $anonymous, $matching, $saveCost, $d["comments"],
            $contactBy, $newsBy, $volunteer);
        mysqli_stmt_execute($stmt);

        header("Location: " . $_SERVER["PHP_SELF"] . "?saved=" . mysqli_insert_id($conn));
        exit;
    }
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donation Form</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; color: #333; margin: 20px; line-height: 1.4; }
        .req { color: red; font-weight: bold; }
        .section-title { color: #e60000; font-size: 16px; font-weight: bold; margin-top: 20px; margin-bottom: 10px; }
        table.form-table { border-collapse: collapse; width: 100%; max-width: 650px; }
        table.form-table td { padding: 3px 6px; vertical-align: top; }
        .label-col { text-align: right; font-weight: bold; white-space: nowrap; width: 200px; }
        .label-subtext { font-weight: normal; font-size: 11px; display: block; color: #555; }
        input[type="text"], select, textarea { font-family: inherit; font-size: 12px; border: 1px solid #7f9db9; padding: 2px 4px; box-sizing: border-box; }
        input[type="text"] { width: 250px; }
        select { min-width: 150px; }
        label { cursor: pointer; }
        .inline-options label { margin-right: 8px; font-size: 12px; }
        .option-list div { margin-bottom: 3px; }
        .small-input { width: 50px !important; }
        .btn-container { margin-top: 15px; text-align: center; max-width: 650px; }
        input[type="reset"], input[type="submit"] { padding: 2px 14px; font-size: 12px; border-radius: 10px; border: 1px solid #777; background: #f0f0f0; cursor: pointer; margin: 0 4px; }
        .error { color: red; font-size: 11px; display: block; }
        .thanks { border: 1px solid green; background: #eef7ee; padding: 10px 14px; max-width: 630px; }
    </style>
</head>
<body>

<?php if (isset($_GET["saved"])): ?>
    <div class="thanks">
        Thank you! Your donation has been saved. Reference #<?php echo (int) $_GET["saved"]; ?>.
        <a href="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">Make another donation</a>
    </div>
<?php else: ?>

<p><span class="req">*</span> required field</p>

<form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
    <div class="section-title">Donor Information</div>
    <table class="form-table">
        <tr><td class="label-col"><label for="first-name">First Name<span class="req">*</span></label></td>
            <td><input type="text" id="first-name" name="firstName" value="<?= v("firstName") ?>"><?= err("firstName") ?></td></tr>
        <tr><td class="label-col"><label for="last-name">Last Name<span class="req">*</span></label></td>
            <td><input type="text" id="last-name" name="lastName" value="<?= v("lastName") ?>"><?= err("lastName") ?></td></tr>
        <tr><td class="label-col"><label for="company">Company</label></td>
            <td><input type="text" id="company" name="company" value="<?= v("company") ?>"></td></tr>
        <tr><td class="label-col"><label for="address1">Address 1<span class="req">*</span></label></td>
            <td><input type="text" id="address1" name="address1" value="<?= v("address1") ?>"><?= err("address1") ?></td></tr>
        <tr><td class="label-col"><label for="address2">Address 2</label></td>
            <td><input type="text" id="address2" name="address2" value="<?= v("address2") ?>"></td></tr>
        <tr><td class="label-col"><label for="city">City<span class="req">*</span></label></td>
            <td><input type="text" id="city" name="city" value="<?= v("city") ?>"><?= err("city") ?></td></tr>
        <tr><td class="label-col"><label for="state">State<span class="req">*</span></label></td>
            <td><select id="state" name="state"><option value="">Select a State</option><?= options($states, $data["state"]) ?></select><?= err("state") ?></td></tr>
        <tr><td class="label-col"><label for="zip-code">Zip Code<span class="req">*</span></label></td>
            <td><input type="text" id="zip-code" name="zipCode" value="<?= v("zipCode") ?>"><?= err("zipCode") ?></td></tr>
        <tr><td class="label-col"><label for="country">Country<span class="req">*</span></label></td>
            <td><select id="country" name="country"><option value="">Select a Country</option><?= options($countries, $data["country"]) ?></select><?= err("country") ?></td></tr>
        <tr><td class="label-col"><label for="phone">Phone</label></td>
            <td><input type="text" id="phone" name="phone" value="<?= v("phone") ?>"><?= err("phone") ?></td></tr>
        <tr><td class="label-col"><label for="fax">Fax</label></td>
            <td><input type="text" id="fax" name="fax" value="<?= v("fax") ?>"><?= err("fax") ?></td></tr>
        <tr><td class="label-col"><label for="email">Email<span class="req">*</span></label></td>
            <td><input type="text" id="email" name="email" value="<?= v("email") ?>"><?= err("email") ?></td></tr>
        <tr><td class="label-col">Donation Amount<span class="req">*</span><span class="label-subtext">(Check a button or type in your amount)</span></td>
            <td class="inline-options">
                <?php foreach ($amounts as $val => $text): $id = $val === 0 ? "amt-none" : "amt-$val"; ?>
                    <input type="radio" id="<?= $id ?>" name="donationAmount" value="<?= $val ?>" <?= chk($data["donationAmount"] === (string) $val) ?>>
                    <label for="<?= $id ?>"><?= $text ?></label>
                <?php endforeach; ?>
                <div style="margin-top: 5px;"><label for="other-amount">Other Amount $</label>
                    <input type="text" id="other-amount" name="otherAmount" style="width: 150px;" value="<?= v("otherAmount") ?>"></div>
                <?= err("donationAmount") ?>
            </td></tr>
        <tr><td class="label-col">Recurring Donation<span class="label-subtext">(Check if yes)</span></td>
            <td class="option-list">
                <div><input type="checkbox" id="recurring" name="recurring" <?= chk($box["recurring"]) ?>>
                    <label for="recurring">I am interested in giving on a regular basis.</label></div>
                <div style="margin-top: 5px;"><label for="monthly-amount">Monthly Credit Card $</label>
                    <input type="text" id="monthly-amount" name="monthlyAmount" class="small-input" value="<?= v("monthlyAmount") ?>">
                    <label for="months-count">For</label>
                    <input type="text" id="months-count" name="monthsCount" class="small-input" value="<?= v("monthsCount") ?>"> Months</div>
                <?= err("recurring") ?>
            </td></tr>
    </table>

    <div class="section-title">Honorarium and Memorial Donation Information</div>
    <table class="form-table">
        <tr><td class="label-col">I would like to make this<br>donation</td>
            <td class="option-list">
                <div><input type="radio" id="honor" name="donationType" value="honor" <?= chk($data["donationType"] === "honor") ?>> <label for="honor">To Honor</label></div>
                <div><input type="radio" id="memory" name="donationType" value="memory" <?= chk($data["donationType"] === "memory") ?>> <label for="memory">In Memory of</label></div>
                <?= err("donationType") ?>
            </td></tr>
        <tr><td class="label-col"><label for="honoree-name">Name</label></td>
            <td><input type="text" id="honoree-name" name="honoreeName" value="<?= v("honoreeName") ?>"><?= err("honoreeName") ?></td></tr>
        <tr><td class="label-col"><label for="acknowledge-to">Acknowledge Donation to</label></td>
            <td><input type="text" id="acknowledge-to" name="acknowledgeTo" value="<?= v("acknowledgeTo") ?>"></td></tr>
        <tr><td class="label-col"><label for="honoree-address">Address</label></td>
            <td><input type="text" id="honoree-address" name="honoreeAddress" value="<?= v("honoreeAddress") ?>"></td></tr>
        <tr><td class="label-col"><label for="honoree-city">City</label></td>
            <td><input type="text" id="honoree-city" name="honoreeCity" value="<?= v("honoreeCity") ?>"></td></tr>
        <tr><td class="label-col"><label for="honoree-state">State</label></td>
            <td><select id="honoree-state" name="honoreeState"><option value="">Select a State</option><?= options($states, $data["honoreeState"]) ?></select><?= err("honoreeState") ?></td></tr>
        <tr><td class="label-col"><label for="honoree-zip">Zip</label></td>
            <td><input type="text" id="honoree-zip" name="honoreeZip" value="<?= v("honoreeZip") ?>"><?= err("honoreeZip") ?></td></tr>
    </table>

    <div class="section-title">Additional Information</div>
    <div style="margin-bottom: 8px;">Please enter your name, company or organization as you would like it to appear in our publications:</div>
    <table class="form-table">
        <tr><td class="label-col"><label for="public-name">Name</label></td>
            <td><input type="text" id="public-name" name="publicName" value="<?= v("publicName") ?>"></td></tr>
        <tr><td colspan="2" class="option-list">
                <div><input type="checkbox" id="anonymous" name="anonymous" <?= chk($box["anonymous"]) ?>> <label for="anonymous">I would like my gift to remain anonymous.</label></div>
                <div><input type="checkbox" id="matching-gift" name="matchingGift" <?= chk($box["matchingGift"]) ?>> <label for="matching-gift">My employer offers a matching gift program. I will mail the matching gift form.</label></div>
                <div><input type="checkbox" id="save-cost" name="saveCost" <?= chk($box["saveCost"]) ?>> <label for="save-cost">Please save the cost of acknowledging this gift by not mailing a thank you letter.</label></div>
            </td></tr>
        <tr><td class="label-col"><label for="comments">Comments</label><span class="label-subtext">(Please type any questions or feedback here)</span></td>
            <td><textarea id="comments" name="comments" rows="5" style="width: 320px;"><?= v("comments") ?></textarea></td></tr>
        <tr><td class="label-col">How may we contact you?</td>
            <td class="option-list">
                <div><input type="checkbox" id="contact-email" name="contactEmail" <?= chk($box["contactEmail"]) ?>> <label for="contact-email">E-mail</label></div>
                <div><input type="checkbox" id="contact-mail" name="contactMail" <?= chk($box["contactMail"]) ?>> <label for="contact-mail">Postal Mail</label></div>
                <div><input type="checkbox" id="contact-phone" name="contactPhone" <?= chk($box["contactPhone"]) ?>> <label for="contact-phone">Telephone</label></div>
                <div><input type="checkbox" id="contact-fax" name="contactFax" <?= chk($box["contactFax"]) ?>> <label for="contact-fax">Fax</label></div>
            </td></tr>
        <tr><td colspan="2" style="padding-top: 10px;">I would like to receive newsletters and information about special events by:
                <div class="option-list" style="margin-left: 200px; margin-top: 4px;">
                    <div><input type="checkbox" id="newsletter-email" name="newsletterEmail" <?= chk($box["newsletterEmail"]) ?>> <label for="newsletter-email">E-mail</label></div>
                    <div><input type="checkbox" id="newsletter-mail" name="newsletterMail" <?= chk($box["newsletterMail"]) ?>> <label for="newsletter-mail">Postal Mail</label></div>
                </div></td></tr>
        <tr><td colspan="2" class="option-list">
                <input type="checkbox" id="volunteer" name="volunteer" <?= chk($box["volunteer"]) ?>> <label for="volunteer">I would like information about volunteering with the organization</label>
            </td></tr>
    </table>

    <div class="btn-container">
        <input type="reset" value="Reset">
        <input type="submit" value="Continue">
    </div>
</form>

<?php endif; ?>
</body>
</html>
