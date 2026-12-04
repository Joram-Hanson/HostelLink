
/* HOSTELLINK - CHARLOTTE COURTS */

/* Room prices per semester, loaded from the hostel API */
const roomPrices = {};

/* Room facilities */
const roomFeatures = {
    "1-in-1": {
        description: "Private room arrangement with more personal space and individual study facilities.",
        items: [
            "1 Bed",
            "1 Study Desk",
            "1 Wardrobe",
            "1 Standing Fan",
            "Private Room",
            "Kitchen Access"
        ]
    },

    "2-in-1": {
        description: "Shared room arrangement designed for two students, with shared study and storage facilities.",
        items: [
            "2 Beds",
            "1 Shared Study Desk",
            "2 Wardrobe Spaces",
            "1 Standing Fan",
            "Shared Room",
            "Kitchen Access"
        ]
    },

    "3-in-1": {
        description: "Budget-friendly shared accommodation for three students, with basic room facilities.",
        items: [
            "3 Beds",
            "1 Shared Study Desk",
            "Shared Wardrobe Space",
            "Shared Room",
            "Kitchen Access"
        ]
    }
};

/* Sample add-on prices, pending owner confirmation */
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

    document.getElementById("roomDescription").textContent =
        details.description;

    document.getElementById("featuresGrid").innerHTML =
        details.items.map(item => `
            <div class="feature">
                <strong>${item}</strong>
            </div>
        `).join("");

    document.getElementById("featureNote").textContent =
        "These are proposed room facilities for demonstration. Confirm actual facilities with the hostel manager before booking.";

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

/* Update active tab while scrolling */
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
    .addEventListener("submit", function (event) {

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
            "Hostel: Charlotte Courts\n" +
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

    const total = roomPrices[selectedRoom] + calculateAddonCost();

    alert(
        "Your booking selection:\n\n" +
        "Hostel: Charlotte Courts\n" +
        "Room: " + selectedRoom + "\n" +
        "Semester price: " + money(roomPrices[selectedRoom]) + "\n" +
        "Optional items: " + money(calculateAddonCost()) + "\n" +
        "Total: " + money(total) +
        "\nPayment method: " + payment.value +
        "\n\nThe real reservation and payment process will be connected to PHP, MySQL and Paystack."
    );
}

/* INITIAL PAGE SETUP */

async function loadCharlotteCourtsRoomPrices() {
    const roomButtons = Array.from(document.querySelectorAll(".room-option"));
    const bookingButton = document.querySelector('button[onclick="startBooking()"]');

    roomButtons.forEach(button => {
        button.disabled = true;
        button.querySelector("b").textContent = "Loading…";
    });

    if (bookingButton) {
        bookingButton.disabled = true;
    }

    document.getElementById("mainPrice").textContent = "Loading room prices…";
    document.getElementById("selectedRoomLabel").textContent = "";
    document.getElementById("summaryRoom").textContent = "—";
    document.getElementById("summaryPrice").textContent = "—";
    document.getElementById("summaryTotal").textContent = "—";

    try {
        const endpoint = new URL(
            "../../backend/api/hostels.php",
            window.location.href
        );
        endpoint.searchParams.set("slug", "charlotte-courts");

        const response = await fetch(endpoint);
        if (!response.ok) {
            throw new Error(`Hostel API returned HTTP ${response.status}`);
        }

        const { data } = await response.json();
        const roomTypes = new Map(data.room_types.map(room => [room.name, room]));

        for (const button of roomButtons) {
            const roomName = button.dataset.room;
            const room = roomTypes.get(roomName);
            const priceLabel = button.querySelector("b");

            if (!room) {
                button.classList.remove("active");
                priceLabel.textContent = "Not currently listed";
                continue;
            }

            const price = Number(room.price_per_semester);
            roomPrices[roomName] = price;
            priceLabel.textContent = money(price);
            button.disabled = !showRoomAvailability(button, room);
        }

        const initialRoom = roomButtons.find(
            button => !button.disabled && button.dataset.room === selectedRoom
        ) ?? roomButtons.find(button => !button.disabled);

        if (!initialRoom) {
            roomButtons.forEach(button => button.classList.remove("active"));
            document.getElementById("mainPrice").textContent =
                Object.keys(roomPrices).length > 0
                    ? "All room types are fully booked."
                    : "No room types are currently listed.";
            return;
        }

        selectRoom(initialRoom.dataset.room);

        if (bookingButton) {
            bookingButton.disabled = false;
        }
    } catch (error) {
        console.error("Could not load Charlotte Courts room prices.", error);
        roomButtons.forEach(button => {
            button.disabled = true;
            button.classList.remove("active");
            button.querySelector("b").textContent = "Price unavailable";
        });
        document.getElementById("mainPrice").textContent =
            "Room prices could not be loaded. Please reload the page.";
    }
}

loadCharlotteCourtsRoomPrices();
