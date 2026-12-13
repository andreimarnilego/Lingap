<div class="container-xl donate-container">

    <div class="donate-banner">
        <div>
            <div class="donate-label">DONATE</div>
            <h1>Donation Form</h1>
            <p>Help families in Brgy. San Roque. Tell us what you would like to give and how it will reach us.</p>
        </div>
        <div class="donate-banner-icon"><i class="fa fa-heart"></i></div>
    </div>

    <?php if ($done) { ?>

        <div class="donate-done">
            <div class="donate-done-icon"><i class="fa fa-check"></i></div>
            <h2>Thank you for your generosity!</h2>
            <p>Your donation was submitted. Please keep your reference number.</p>
            <div class="donate-ref">DON-<?php echo str_pad($done["id"], 5, "0", STR_PAD_LEFT) ?></div>
            <div class="donate-done-info">
                <div>
                    <i class="fa fa-<?php echo $done["method"] == "drop-off" ? "map-marker" : "truck" ?>"></i>
                    <?php echo $done["method"] == "drop-off" ? "Drop-off at " . htmlspecialchars($done["dropoff_location"]) : "Pick-up requested" ?>
                </div>
                <div>
                    <i class="fa fa-calendar"></i>
                    <?php echo date("F j, Y", strtotime($done["preferred_date"])) ?> &middot; <?php echo htmlspecialchars($done["preferred_time"]) ?>
                </div>
            </div>
            <div class="donate-done-actions">
                <a href="<?php echo $path ?>index.php" class="btn-donate-outline">Back to home</a>
                <a href="donate.php" class="btn-donate donate-btn-inline">Make another donation</a>
            </div>
        </div>

    <?php } else { ?>

        <?php if (isset($errors["general"])) { ?>
            <div class="donate-alert"><i class="fa fa-exclamation-circle"></i> <?php echo $errors["general"] ?></div>
        <?php } else if (!empty($errors)) { ?>
            <div class="donate-alert"><i class="fa fa-exclamation-circle"></i> Please fix the highlighted fields below.</div>
        <?php } ?>

        <form method="POST" action="donate.php">
            <div class="visually-hidden" aria-hidden="true">
                <input type="text" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="row g-4">

                <div class="col-lg-8">

                    <div class="donate-card">
                        <div class="donate-step">
                            <span class="donate-step-num">1</span>
                            <div>
                                <h5>Donor Information</h5>
                                <p>So the barangay can reach you about your donation</p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Donor Type</label>
                                <div class="choice-group">
                                    <label class="choice"><input type="radio" name="donor_type" value="Individual" <?php echo picked("donor_type", "Individual", true) ?>><span><i class="fa fa-user"></i> Individual</span></label>
                                    <label class="choice"><input type="radio" name="donor_type" value="Organization" <?php echo picked("donor_type", "Organization") ?>><span><i class="fa fa-building"></i> Organization</span></label>
                                </div>
                                <?php feedback("donor_type") ?>
                            </div>

                            <div class="col-12 d-none" id="orgField">
                                <label class="form-label">Organization Name</label>
                                <input type="text" name="organization" class="form-control <?php echo invalid("organization") ?>" value="<?php echo old("organization") ?>" placeholder="Name of company, school or group">
                                <?php feedback("organization") ?>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Donor Name <span class="req">*</span></label>
                                <input type="text" name="fullname" class="form-control <?php echo invalid("fullname") ?>" value="<?php echo old("fullname") ?>" placeholder="Juan Dela Cruz" required>
                                <?php feedback("fullname") ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="req">*</span></label>
                                <input type="email" name="email" class="form-control <?php echo invalid("email") ?>" value="<?php echo old("email") ?>" placeholder="name@example.com" required>
                                <?php feedback("email") ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone No. <span class="req">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">+63</span>
                                    <input type="text" name="phone" id="phone" class="form-control <?php echo invalid("phone") ?>" value="<?php echo old("phone") ?>" inputmode="numeric" placeholder="000 000 0000" maxlength="12" pattern="9[0-9]{2} [0-9]{3} [0-9]{4}" title="Format: 912 345 6789" required>
                                </div>
                                <?php feedback("phone") ?>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Note <span class="opt">(optional)</span></label>
                                <textarea name="note" class="form-control <?php echo invalid("note") ?>" rows="3" maxlength="500" placeholder="Anything the barangay should know about your donation"><?php echo old("note") ?></textarea>
                                <?php feedback("note") ?>
                            </div>
                        </div>
                    </div>

                    <div class="donate-card">
                        <div class="donate-step">
                            <span class="donate-step-num">2</span>
                            <div>
                                <h5>Relief Items</h5>
                                <p>Select what you are donating, then enter the quantity</p>
                            </div>
                        </div>

                        <?php feedback("items") ?>

                        <?php foreach ($categories as $cat => $info) { ?>
                            <div class="category-item">
                                <label class="category-head">
                                    <input type="checkbox" name="cat[]" value="<?php echo $cat ?>" class="category-check" <?php echo pickedCat($cat) ?>>
                                    <span class="category-icon"><i class="fa <?php echo $info["icon"] ?>"></i></span>
                                    <span class="category-name"><?php echo $cat ?></span>
                                    <span class="category-tick"><i class="fa fa-check"></i></span>
                                </label>

                                <div class="category-panel">
                                    <div class="category-hint"><i class="fa fa-info-circle"></i> <?php echo $info["hint"] ?></div>

                                    <?php if (!empty($info["subs"])) { ?>
                                        <label class="form-label">Sub-category</label>
                                        <div class="chip-group">
                                            <?php foreach ($info["subs"] as $sub) { ?>
                                                <label class="chip"><input type="checkbox" name="sub[<?php echo $cat ?>][]" value="<?php echo $sub ?>" <?php echo pickedSub($cat, $sub) ?>><span><?php echo $sub ?></span></label>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>

                                    <div class="row g-3 mt-1">
                                        <div class="col-sm-6">
                                            <label class="form-label">Quantity</label>
                                            <div class="input-group">
                                                <input type="text" name="qty[<?php echo $cat ?>]" class="form-control qty-input <?php echo invalid("qty_" . $cat) ?>" value="<?php echo oldItem("qty", $cat) ?>" inputmode="numeric" placeholder="0">
                                                <select name="unit[<?php echo $cat ?>]" class="form-select unit-select">
                                                    <?php foreach ($info["units"] as $unit) { ?>
                                                        <option value="<?php echo $unit ?>" <?php echo selUnit($cat, $unit) ?>><?php echo $unit ?></option>
                                                    <?php } ?>
                                                </select>
                                            </div>
                                            <?php feedback("qty_" . $cat) ?>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label"><?php echo $cat == "Other" ? "What are you donating?" : "Specify items" ?> <?php echo $cat == "Other" ? '<span class="req">*</span>' : '<span class="opt">(optional)</span>' ?></label>
                                            <input type="text" name="details[<?php echo $cat ?>]" class="form-control <?php echo invalid("details_" . $cat) ?>" value="<?php echo oldItem("details", $cat) ?>" maxlength="300" placeholder="<?php echo $cat == "Other" ? "Example: 5 flashlights" : "Example: 20 cans of sardines" ?>">
                                            <?php feedback("details_" . $cat) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <div class="donate-card">
                        <div class="donate-step">
                            <span class="donate-step-num">3</span>
                            <div>
                                <h5>Delivery</h5>
                                <p>How and when your donation will reach us</p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Method</label>
                                <div class="choice-group">
                                    <label class="choice"><input type="radio" name="method" value="drop-off" <?php echo picked("method", "drop-off", true) ?>><span><i class="fa fa-map-marker"></i> I will drop it off</span></label>
                                    <label class="choice"><input type="radio" name="method" value="pick-up" <?php echo picked("method", "pick-up") ?>><span><i class="fa fa-truck"></i> Please pick it up</span></label>
                                </div>
                                <?php feedback("method") ?>
                            </div>

                            <div class="col-12" id="dropoffField">
                                <label class="form-label">Drop-off Location <span class="req">*</span></label>
                                <select name="location" class="form-select <?php echo invalid("location") ?>">
                                    <option value="">Choose a location</option>
                                    <?php foreach ($locations as $place) { ?>
                                        <option value="<?php echo $place ?>" <?php echo sel("location", $place) ?>><?php echo $place ?></option>
                                    <?php } ?>
                                </select>
                                <?php feedback("location") ?>
                            </div>

                            <div class="col-12 d-none" id="pickupField">
                                <label class="form-label">Pick-up Address <span class="req">*</span></label>
                                <input type="text" name="pickup_address" class="form-control <?php echo invalid("pickup") ?>" value="<?php echo old("pickup_address") ?>" placeholder="House no., street, barangay, city">
                                <?php feedback("pickup") ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Preferred Date <span class="req">*</span></label>
                                <input type="date" name="date" class="form-control <?php echo invalid("date") ?>" value="<?php echo old("date") ?>" min="<?php echo date("Y-m-d") ?>" max="<?php echo date("Y-m-d", strtotime("+60 days")) ?>" required>
                                <?php feedback("date") ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Preferred Time <span class="req">*</span></label>
                                <select name="time" class="form-select <?php echo invalid("time") ?>" required>
                                    <option value="">Choose a time</option>
                                    <option value="Morning" <?php echo sel("time", "Morning") ?>>Morning</option>
                                    <option value="Afternoon" <?php echo sel("time", "Afternoon") ?>>Afternoon</option>
                                </select>
                                <?php feedback("time") ?>
                            </div>
                        </div>
                    </div>

                    <div class="donate-card">
                        <label class="donate-consent">
                            <input type="checkbox" name="consent" value="1" <?php echo isset($_POST["consent"]) ? "checked" : "" ?> required>
                            <span>I confirm that the information above is correct and I agree to be contacted by the barangay about this donation.</span>
                        </label>
                        <?php feedback("consent") ?>

                        <button type="submit" class="btn-donate"><i class="fa fa-heart"></i> Submit Donation</button>
                    </div>

                </div>

                <div class="col-lg-4">
                    <div class="donate-side">
                        <div class="donate-side-title"><i class="fa fa-info-circle"></i> How it works</div>
                        <ol class="donate-side-steps">
                            <li><b>Submit this form</b><span>Tell us what you would like to give.</span></li>
                            <li><b>We contact you</b><span>The barangay uses your email or phone to confirm.</span></li>
                            <li><b>Deliver or hand over</b><span>Drop off at the location you chose, or we arrange a pick-up.</span></li>
                        </ol>

                        <div class="donate-side-divider"></div>

                        <div class="donate-side-title"><i class="fa fa-check-circle"></i> Please note</div>
                        <ul class="donate-side-list">
                            <li>Food and medicine must not be expired.</li>
                            <li>Clothes should be clean and in good condition.</li>
                            <li>You will get a reference number after submitting.</li>
                        </ul>
                    </div>
                </div>

            </div>
        </form>

    <?php } ?>

</div>