let confirmButtons = document.querySelectorAll("[data-confirm]");

for (let i = 0; i < confirmButtons.length; i++) {
    let button = confirmButtons[i];

    button.addEventListener("click", function (event) {
        let sure = confirm(button.getAttribute("data-confirm"));

        if (sure == false) {
            event.preventDefault();
        }
    });
}

let filters = document.querySelectorAll(".filter");

for (let i = 0; i < filters.length; i++) {
    filters[i].addEventListener("change", function () {
        filters[i].form.submit();
    });
}

let seatPicker = document.querySelector(".seat-picker");

if (seatPicker != null) {
    let fare = Number(seatPicker.getAttribute("data-fare"));
    let seatBoxes = seatPicker.querySelectorAll("input");

    for (let i = 0; i < seatBoxes.length; i++) {
        seatBoxes[i].addEventListener("change", function () {
            let picked = seatPicker.querySelectorAll("input:checked").length;

            document.getElementById("seat-count").textContent = picked;
            document.getElementById("seat-total").textContent = (picked * fare).toLocaleString("en-US");
        });
    }
}

let roleSelect = document.getElementById("role");
let driverOnly = document.getElementById("driver-only");

if (roleSelect != null && driverOnly != null) {
    function showLicense() {
        driverOnly.hidden = roleSelect.value != "Driver";
    }

    roleSelect.addEventListener("change", showLicense);
    showLicense();
}

// Register page: check the form before it is sent to PHP
let registerForm = document.getElementById("register-form");

if (registerForm != null) {
    let email = document.getElementById("email");
    let emailStatus = document.getElementById("email-status");
    let message = document.getElementById("message");
    let emailTaken = false;

    // show our own messages instead of the browser's pop-ups
    registerForm.noValidate = true;

    function value(id) {
        return document.getElementById(id).value.trim();
    }

    function validEmail(text) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text);
    }

    function findError() {
        let password = document.getElementById("password").value;
        let confirmPassword = document.getElementById("confirm").value;

        if (value("name") == "" || value("email") == "" || value("phone") == "" || password == "") {
            return "Please fill in all fields.";
        }
        if (!validEmail(value("email"))) {
            return "Please enter a valid email.";
        }
        if (!/^01[0-9]{9}$/.test(value("phone").replaceAll("-", ""))) {
            return "Phone must be 11 digits and start with 01.";
        }
        if (value("role") == "Driver" && value("license") == "") {
            return "Drivers must enter a license number.";
        }
        if (password.length < 6) {
            return "Password must be at least 6 characters.";
        }
        if (password != confirmPassword) {
            return "Passwords do not match.";
        }
        if (emailTaken) {
            return "An account with this email already exists.";
        }
        return "";
    }

    registerForm.addEventListener("submit", function (event) {
        let error = findError();

        if (error != "") {
            event.preventDefault();
            message.textContent = error;
        }
    });

    // Ajax: ask the server if the email is taken, without reloading the page
    function checkEmail() {
        let typed = value("email");
        emailTaken = false;
        emailStatus.textContent = "";

        if (!validEmail(typed)) {
            return;
        }

        fetch(registerForm.getAttribute("data-check-url") + "&email=" + encodeURIComponent(typed))
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                // ignore an old reply if the email has changed since
                if (value("email") != typed) {
                    return;
                }
                emailTaken = data.taken;
                emailStatus.textContent = data.taken ? "This email is already registered." : "This email is available.";
            })
            .catch(function () {
                // PHP still checks the email when the form is sent
                emailStatus.textContent = "";
            });
    }

    email.addEventListener("change", checkEmail);
    checkEmail();
}
