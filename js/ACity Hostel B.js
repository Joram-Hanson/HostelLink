
/* HOSTELLINK - ACITY HOSTEL B */

/* Room prices per semester */
const roomPrices = {
    "1-in-1": 9300,
    "2-in-1": 7600,
    "3-in-1": 6200
};

/* Room occupancy information */
const roomFeatures = {
    "1-in-1": {
        occupants: 1
    },
    "2-in-1": {
        occupants: 2
    },
    "3-in-1": {
        occupants: 3
    }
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


/* CURRENCY FORMATTER */

function money(amount) {
    return "GH₵" + Number(amount).toLocaleString("en-GH");
}


/* CALCULATE SELECTED ADD-ONS */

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

    const addButton = document.getElementById("addItemsButton");

    addButton.hidden = room !== "1-in-1";

    renderFeatures();
    updateTotal();
}


/* ROOM FEATURES */

function renderFeatures() {

    const details = roomFeatures[selectedRoom];

    const features = [
        {
            title: selectedRoom,
            description: details.occupants +
                (details.occupants === 1
                    ? " student occupies this room"
                    : " students share this room")
        },
        {
            title: "Room facilities",
            description: "To be confirmed by hostel management"
        },
        {
            title: "Room furnishings",
            description: "To be confirmed by hostel management"
        },
        {
            title: "Bathroom facilities",
            description: "To be confirmed by hostel management"
        }
    ];

    document.getElementById("roomDescription").textContent =
        "Room arrangement for the selected " + selectedRoom + " option.";

    document.getElementById("featuresGrid").innerHTML =
        features.map(feature => `
            <div class="feature">
                <strong>${feature.title}</strong>
                <small>${feature.description}</small>
            </div>
        `).join("");

    document.getElementById("featureNote").textContent =
        "Specific room furnishings and facilities must be confirmed by ACity Hostel B management.";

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

    if (!dialog) return;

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

if ("IntersectionObserver" in window) {

    const sectionObserver = new IntersectionObserver(entries => {

        const visibleSections = entries
            .filter(entry => entry.isIntersecting)
            .sort(
                (a, b) => b.intersectionRatio - a.intersectionRatio
            );

        if (visibleSections.length === 0) {
            return;
        }

        const activeId = visibleSections[0].target.id;

        document.querySelectorAll(".tab-button").forEach(button => {

            button.classList.toggle(
                "active",
                button.getAttribute("onclick")?.includes(
                    "'" + activeId + "'"
                )
            );

        });

    }, {
        rootMargin: "-140px 0px -55% 0px",
        threshold: [0.1, 0.3, 0.6]
    });

    document.querySelectorAll(".tab-panel").forEach(section => {
        sectionObserver.observe(section);
    });
}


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
            "Hostel: ACity Hostel B\n" +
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
        "Hostel: ACity Hostel B\n" +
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
