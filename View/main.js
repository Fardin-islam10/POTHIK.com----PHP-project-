function askFirst(button) {
    return confirm(button.getAttribute("data-confirm"));
}

function checkForm(form) {
    let inputs = form.querySelectorAll("input");

    for (let i = 0; i < inputs.length; i++) {
        if (inputs[i].value.trim() == "") {
            document.getElementById("message").textContent = "Please fill in all fields.";
            inputs[i].focus();
            return false;
        }
    }
    return true;
}

function countSeats() {
    let picked = document.querySelectorAll(".seat input:checked").length;
    let fare = document.getElementById("seats").getAttribute("data-fare");
    let total = picked * fare;

    document.getElementById("seat-count").textContent = picked;
    document.getElementById("seat-total").textContent = total.toLocaleString("en-US");
}

let emailTaken = false;

function getValue(id) {
    return document.getElementById(id).value.trim();
}

function showLicense() {
    let box = document.getElementById("driver-only");

    if (getValue("role") == "Driver") {
        box.hidden = false;
    } else {
        box.hidden = true;
    }
}

function validEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function checkRegister() {
    let name = getValue("name");
    let email = getValue("email");
    let phone = getValue("phone").replaceAll("-", "");
    let password = document.getElementById("password").value;
    let confirmPassword = document.getElementById("confirm").value;
    let error = "";

    if (name == "" || email == "" || phone == "" || password == "") {
        error = "Please fill in all fields.";
    } else if (name.length < 3 || name.length > 50) {
        error = "Name must be 3 to 50 characters.";
    } else if (!/^[a-zA-Z .'-]+$/.test(name)) {
        error = "Name can only have letters, spaces, dot, apostrophe and hyphen.";
    } else if (!validEmail(email)) {
        error = "Please enter a valid email.";
    } else if (!/^01[3-9][0-9]{8}$/.test(phone)) {
        error = "Phone must be 11 digits and start with 013 to 019.";
    } else if (getValue("role") == "Driver" && getValue("license") == "") {
        error = "Drivers must enter a license number.";
    } else if (password.length < 6) {
        error = "Password must be at least 6 characters.";
    } else if (!/[A-Z]/.test(password)) {
        error = "Password needs at least one capital letter.";
    } else if (!/[a-z]/.test(password)) {
        error = "Password needs at least one small letter.";
    } else if (!/[0-9]/.test(password)) {
        error = "Password needs at least one number.";
    } else if (!/[^A-Za-z0-9]/.test(password)) {
        error = "Password needs at least one special character.";
    } else if (password != confirmPassword) {
        error = "Passwords do not match.";
    } else if (emailTaken) {
        error = "An account with this email already exists.";
    }

    if (error != "") {
        document.getElementById("message").textContent = error;
        return false;
    }
    return true;
}

function checkEmail() {
    let email = getValue("email");
    let status = document.getElementById("email-status");
    let url = document.getElementById("register-form").getAttribute("data-check-url");

    emailTaken = false;
    status.textContent = "";

    if (!validEmail(email)) {
        return;
    }

    let xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200 && getValue("email") == email) {
            let data = JSON.parse(this.responseText);
            emailTaken = data.taken;

            if (emailTaken) {
                status.textContent = "This email is already registered.";
            } else {
                status.textContent = "This email is available.";
            }
        }
    };

    xhttp.open("GET", url + "&email=" + encodeURIComponent(email), true);
    xhttp.send();
}

if (document.getElementById("register-form") != null) {
    showLicense();
    checkEmail();
}
