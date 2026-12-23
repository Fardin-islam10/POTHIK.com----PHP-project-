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
