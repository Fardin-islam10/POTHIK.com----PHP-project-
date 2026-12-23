// Shared JavaScript for all panel pages.

// Ask before buttons with data-confirm, e.g. Delete and Cancel.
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

// Filter dropdowns reload the page as soon as you pick something.
let filters = document.querySelectorAll(".filter");

for (let i = 0; i < filters.length; i++) {
    filters[i].addEventListener("change", function () {
        filters[i].form.submit();
    });
}

// Seat picker (passenger booking page): show how many seats are picked and the total.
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

// Register page: show the License field only when "Driver" is chosen.
// (Without JavaScript the field just stays visible, so drivers can still register.)
let roleSelect = document.getElementById("role");
let driverOnly = document.getElementById("driver-only");

if (roleSelect != null && driverOnly != null) {
    function showLicense() {
        driverOnly.hidden = roleSelect.value != "Driver";
    }

    roleSelect.addEventListener("change", showLicense);
    showLicense();
}
