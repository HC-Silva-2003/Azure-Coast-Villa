
const checkinInput = document.getElementById("checkin");
const checkoutInput = document.getElementById("checkout");
const searchBtn = document.getElementById("searchBtn");
const guestsInput = document.getElementById("guests");

// Minimum check-in date: today
const today = new Date();

const todayString =
    today.getFullYear() + "-" +
    String(today.getMonth() + 1).padStart(2, "0") + "-" +
    String(today.getDate()).padStart(2, "0");

checkinInput.min = todayString;
checkoutInput.min = todayString;

// When check-in changes, update check-out minimum date
checkinInput.addEventListener("change", function () {

    checkoutInput.min = checkinInput.value;

    if (checkoutInput.value <= checkinInput.value) {
        checkoutInput.value = "";
    }

});

// Search button
searchBtn.addEventListener("click", function () {

    const checkin = checkinInput.value;
    const checkout = checkoutInput.value;
    const guests = guestsInput.value;

    if (!checkin || !checkout) {
        alert("Please select your check-in and check-out dates.");
        return;
    }

    if (checkout <= checkin) {
        alert("Check-out date must be after check-in date.");
        return;
    }

    const params = new URLSearchParams({
        check_in: checkin,
        check_out: checkout,
        guests: guests
    });

    window.location.href = "availability.php?" + params.toString();

});
