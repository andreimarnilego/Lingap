document.addEventListener("DOMContentLoaded", function () {
    document.documentElement.classList.add("has-js");

    var phone = document.getElementById("phone");
    if (phone) {
        phone.addEventListener("input", function () {
            var d = phone.value.replace(/\D/g, "");
            if (d.length > 10 && d.indexOf("63") === 0) { d = d.slice(2); }
            if (d.indexOf("0") === 0) { d = d.slice(1); }
            d = d.slice(0, 10);
            var out = d.slice(0, 3);
            if (d.length > 3) { out += " " + d.slice(3, 6); }
            if (d.length > 6) { out += " " + d.slice(6); }
            phone.value = out;
        });
    }

    document.querySelectorAll(".category-item").forEach(function (item) {
        var box = item.querySelector(".category-check");
        function sync() { item.classList.toggle("open", box.checked); }
        box.addEventListener("change", sync);
        sync();
    });

    document.querySelectorAll(".qty-input").forEach(function (input) {
        input.addEventListener("input", function () {
            input.value = input.value.replace(/\D/g, "").slice(0, 6);
        });
    });

    var orgField = document.getElementById("orgField");
    var dropoffField = document.getElementById("dropoffField");
    var pickupField = document.getElementById("pickupField");

    function syncDonorType() {
        var checked = document.querySelector("input[name='donor_type']:checked");
        orgField.classList.toggle("d-none", !checked || checked.value !== "Organization");
    }

    function syncMethod() {
        var checked = document.querySelector("input[name='method']:checked");
        var pickup = checked && checked.value === "pick-up";
        dropoffField.classList.toggle("d-none", pickup);
        pickupField.classList.toggle("d-none", !pickup);
    }

    document.querySelectorAll("input[name='donor_type']").forEach(function (r) {
        r.addEventListener("change", syncDonorType);
    });
    document.querySelectorAll("input[name='method']").forEach(function (r) {
        r.addEventListener("change", syncMethod);
    });

    if (orgField) { syncDonorType(); }
    if (dropoffField && pickupField) { syncMethod(); }
});