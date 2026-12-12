document.addEventListener("DOMContentLoaded", function () {
    var password = document.getElementById("password");
    var confirmInput = document.getElementById("confirm");
    var phone = document.getElementById("phone");

    var rules = {
        length: function (v) { return v.length >= 8; },
        lower: function (v) { return /[a-z]/.test(v); },
        upper: function (v) { return /[A-Z]/.test(v); },
        special: function (v) { return /[\d\W_]/.test(v); }
    };

    function checkConfirm() {
        var msg = document.getElementById("confirmMsg");
        if (confirmInput.value === "") {
            msg.textContent = "";
            msg.className = "auth-hint";
            confirmInput.setCustomValidity("");
            return;
        }
        var same = confirmInput.value === password.value;
        msg.textContent = same ? "Passwords match." : "Passwords do not match.";
        msg.className = "auth-hint " + (same ? "ok" : "bad");
        confirmInput.setCustomValidity(same ? "" : "Passwords do not match.");
    }

    function checkPassword() {
        var all = true;
        document.querySelectorAll("#pwRules li").forEach(function (li) {
            var ok = rules[li.dataset.rule](password.value);
            li.classList.toggle("met", ok);
            li.querySelector("i").className = ok ? "fa fa-check-circle" : "fa fa-circle-o";
            if (!ok) { all = false; }
        });
        password.setCustomValidity(all ? "" : "Password doesn't meet the requirements.");
        checkConfirm();
    }

    password.addEventListener("input", checkPassword);
    confirmInput.addEventListener("input", checkConfirm);
    checkPassword();

    phone.addEventListener("input", function () {
        var d = phone.value.replace(/\D/g, "");
        if (d.length > 10 && d.indexOf("63") === 0) { d = d.slice(2); }
        d = d.slice(0, 10);
        var out = d.slice(0, 3);
        if (d.length > 3) { out += " " + d.slice(3, 6); }
        if (d.length > 6) { out += " " + d.slice(6); }
        phone.value = out;
    });

    document.querySelectorAll(".pw-toggle").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var input = document.getElementById(btn.dataset.target);
            var show = input.type === "password";
            input.type = show ? "text" : "password";
            btn.querySelector("i").className = show ? "fa fa-eye-slash" : "fa fa-eye";
        });
    });
});