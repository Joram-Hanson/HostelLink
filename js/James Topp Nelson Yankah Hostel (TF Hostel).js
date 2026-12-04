
/* James Topp Nelson Yankah Hostel (TF Hostel) - HostelLink */

/* Room prices per semester */
const roomPrices = {
    "1-in-1": 7400,
    "2-in-1": 5900,
    "3-in-1": 4700
};

/* Proposed room configurations */
const roomFeatures = {
    "1-in-1": { beds: 1, desks: 1 },
    "2-in-1": { beds: 2, desks: 1 },
    "3-in-1": { beds: 3, desks: 2 }
};

/* Sample add-on prices */
const addonPrices = {
    ac: 800,
    desk: 300,
    table: 150,
    fan: 250,
    lamp: 100
};

let selectedRoom = "3-in-1";
let selectedTime = "";
let selectedAddons = [];

/* Currency formatter */
function money(amount) {
    return "GH₵" + Number(amount).toLocaleString("en-GH");
}

/* Calculate selected add-ons */
function calculateAddonCost() {
    return selectedAddons.reduce(
        (total, item) => total + addonPrices[item],
        0
    );
}

/* ROOM SELECTION */
function selectRoom(room) {

    if (!Object.prototype.hasOwnProperty.call(roomPrices, room)) {
        return;
    }

    selectedRoom = room;

    /* Shared rooms cannot have individual upgrades */
    if (room !== "1-in-1") {
        selectedAddons = [];
        resetAddonButtons();
        closeAddons();
    }

    document.querySelectorAll(".room-option").forEach(button => {
        button.classList.toggle(
            "active",
            button.dataset.room === room
        );
    });

    const price = roomPrices[room];

    document.getElementById("mainPrice").innerHTML =
        money(price) + " <small>/ semester</small>";

    document.getElementById("selectedRoomLabel").textContent =
        room + " selected";

    document.getElementById("addItemsButton").hidden =
        room !== "1-in-1";

    renderFeatures();
    updateTotal();
}

/* ROOM FEATURES */
function renderFeatures() {

    const details = roomFeatures[selectedRoom];

    const features = [
        details.beds + (details.beds === 1 ? " Bed" : " Beds"),
        "1 Fridge",
        "1 Television",
        "1 Microwave",
        "1 Bathroom",
        "1 Stove",
        details.desks + (details.desks === 1 ? " Desk" : " Desks"),
        "Cabinet"
    ];

    document.getElementById("roomDescription").textContent =
        "Proposed standard facilities for the " +
        selectedRoom + " room arrangement.";

    document.getElementById("featuresGrid").innerHTML =
        features.map(feature => `
            <div class="feature">
                <strong>${feature}</strong>
            </div>
        `).join("");

    document.getElementById("featureNote").textContent =
        "These are proposed room facilities and must be confirmed by James Topp Nelson Yankah Hostel management.";

    document.getElementById("addonTotal").textContent =
        money(calculateAddonCost());
}

/* ADD-ON DIALOG */
function openAddons() {

    if (selectedRoom !== "1-in-1") {
        return;
    }

    const dialog = document.getElementById("addonDialog");

    dialog.classList.add("active");
    dialog.setAttribute("aria-hidden", "false");
}

function closeAddons() {

    const dialog = document.getElementById("addonDialog");

    dialog.classList.remove("active");
    dialog.setAttribute("aria-hidden", "true");
}

function toggleAddon(item) {

    if (selectedRoom !== "1-in-1") {
        return;
    }

    if (!Object.prototype.hasOwnProperty.call(addonPrices, item)) {
        return;
    }

    if (selectedAddons.includes(item)) {

        selectedAddons = selectedAddons.filter(
            addon => addon !== item
        );

    } else {

        selectedAddons.push(item);

    }

    const button = document.getElementById("addon-" + item);

    const isAdded = selectedAddons.includes(item);

    button.textContent = isAdded ? "Remove" : "Add +";
    button.classList.toggle("added", isAdded);

    updateTotal();
}

function resetAddonButtons() {

    Object.keys(addonPrices).forEach(item => {

        const button = document.getElementById("addon-" + item);

        if (button) {
            button.textContent = "Add +";
            button.classList.remove("added");
        }
    });
}

/* BOOKING PRICE SUMMARY */
function updateTotal() {

    const basePrice = roomPrices[selectedRoom];
    const addons = calculateAddonCost();
    const total = basePrice + addons;

    document.getElementById("summaryRoom").textContent =
        selectedRoom;

    document.getElementById("summaryPrice").textContent =
        money(basePrice);

    document.getElementById("summaryAddons").textContent =
        money(addons);

    document.getElementById("summaryTotal").textContent =
        money(total);

    document.getElementById("addonTotal").textContent =
        money(addons);

    document.getElementById("dialogAddonTotal").textContent =
        money(addons);
}

/* SECTION NAVIGATION */
function openTab(tab, button) {

    const target = document.getElementById(tab);

    if (!target) {
        return;
    }

    document.querySelectorAll(".tab-button").forEach(item => {
        item.classList.remove("active");
    });

    button.classList.add("active");

    target.scrollIntoView({
        behavior: "smooth",
        block: "start"
    });
}

/* UPDATE ACTIVE TAB WHILE SCROLLING */
const sectionObserver = new IntersectionObserver(entries => {

    const visibleSections = entries
        .filter(entry => entry.isIntersecting)
        .sort((a, b) => b.intersectionRatio - a.intersectionRatio);

    if (visibleSections.length === 0) {
        return;
    }

    const activeId = visibleSections[0].target.id;

    document.querySelectorAll(".tab-button").forEach(button => {
        button.classList.toggle(
            "active",
            button.getAttribute("onclick")?.includes("'" + activeId + "'")
        );
    });

}, {
    rootMargin: "-140px 0px -55% 0px",
    threshold: [0.1, 0.3, 0.6]
});

document.querySelectorAll(".tab-panel").forEach(section => {
    sectionObserver.observe(section);
});

/* IMAGE VIEWER */
function openImage(src) {

    const lightbox = document.getElementById("lightbox");

    document.getElementById("lightboxImage").src = src;

    lightbox.classList.add("active");
}

function closeImage() {

    document.getElementById("lightbox")
        .classList.remove("active");
}

/* TOUR TIME SELECTION */
function selectTime(time, button) {

    selectedTime = time;

    document.querySelectorAll(".time-option").forEach(item => {
        item.classList.remove("active");
    });

    button.classList.add("active");
}

/* TOUR DATE VALIDATION */
const tourDate = document.getElementById("tourDate");

const today = new Date();

const localDate = new Date(
    today.getTime() - today.getTimezoneOffset() * 60000
).toISOString().split("T")[0];

tourDate.min = localDate;

/* TOUR REQUEST DEMONSTRATION */
document.getElementById("tourForm")
    .addEventListener("submit", function(event) {

        event.preventDefault();

        const date = tourDate.value;

        const message =
            document.getElementById("tourMessage").value.trim();

        if (!selectedTime) {
            alert("Please select your preferred tour time.");
            return;
        }

        if (!date || date < localDate) {
            alert("Please select a valid future tour date.");
            return;
        }

        alert(
            "Your tour request has been prepared!\n\n" +
            "Hostel: James Topp Nelson Yankah Hostel (TF Hostel)\n" +
            "Date: " + date + "\n" +
            "Preferred time: " + selectedTime + "\n" +
            "Message: " + (message || "No message") +
            "\n\nThe manager-response system will be connected during backend development."
        );
    });

/* BOOKING DEMONSTRATION */
function startBooking() {

    const payment = document.querySelector(
        'input[name="payment"]:checked'
    );

    if (!payment) {
        alert("Please select a payment method.");
        return;
    }

    const addons = calculateAddonCost();
    const total = roomPrices[selectedRoom] + addons;

    alert(
        "Your booking selection:\n\n" +
        "Hostel: James Topp Nelson Yankah Hostel (TF Hostel)\n" +
        "Room: " + selectedRoom + "\n" +
        "Semester price: " + money(roomPrices[selectedRoom]) + "\n" +
        "Optional items: " + money(addons) + "\n" +
        "Total: " + money(total) +
        "\nPayment method: " + payment.value +
        "\n\nThe real reservation and payment process will be connected to PHP, MySQL and Paystack."
    );
}

/* INITIAL PAGE SETUP */
loadDetailCatalogue(roomPrices, "3-in-1");
