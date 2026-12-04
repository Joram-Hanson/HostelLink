/* Shared KNUST hostel detail-page behaviour.
   Each hostel-specific JS file defines window.HOSTEL_CONFIG before this file loads. */

const config = window.HOSTEL_CONFIG;

if (!config) {
    throw new Error("Hostel configuration was not loaded.");
}

const roomPrices = config.roomPrices;
const roomFeatures = {
    "1-in-1": { beds: 1, desks: 1 },
    "2-in-1": { beds: 2, desks: 1 },
    "3-in-1": { beds: 3, desks: 2 }
};

const addonPrices = { ac: 800, desk: 300, table: 150, fan: 250, lamp: 100 };
let selectedRoom = "3-in-1";
let selectedTime = "";
let selectedAddons = [];

function money(amount) {
    return "GH₵" + Number(amount).toLocaleString("en-GH");
}

function calculateAddonCost() {
    return selectedAddons.reduce((total, item) => total + addonPrices[item], 0);
}

function buildPageContent() {
    document.title = config.name + " | HostelLink";
    document.querySelector('meta[name="description"]')?.setAttribute(
        "content", "Explore " + config.name + " in Kumasi with HostelLink."
    );
    document.getElementById("hostelTitle").textContent = config.name;
    document.getElementById("locationHostelName").textContent = config.name;
    document.getElementById("summaryHostel").textContent = config.name;
    document.getElementById("hostelDescription").textContent =
        config.name + " is listed as a student accommodation option around KNUST in Kumasi. " +
        "Students can explore different room arrangements and compare semester prices when choosing accommodation.";

    const gallery = document.getElementById("hostelGallery");
    gallery.innerHTML = `
        <div class="main-photo gallery-item">
            <img src="../../assets/images/university/${config.gallery[0].file}"
                 alt="${config.gallery[0].alt}" onclick="openImage(this.src)">
        </div>
        <div class="small-photos">
            ${config.gallery.slice(1).map(photo => `
                <div class="gallery-item">
                    <img src="../../assets/images/university/${photo.file}"
                         alt="${photo.alt}" onclick="openImage(this.src)">
                </div>
            `).join("")}
        </div>
    `;

    const roomOptions = document.getElementById("roomOptions");
    roomOptions.innerHTML = ["1-in-1", "2-in-1", "3-in-1"].map(room => {
        const description = room === "1-in-1" ? "Private occupancy" :
            room === "2-in-1" ? "Two students sharing" : "Three students sharing";
        return `
            <button class="room-option ${room === "3-in-1" ? "active" : ""}"
                    data-room="${room}" onclick="selectRoom('${room}')">
                <strong>${room}</strong>
                <span>${description}</span>
                <b>${money(roomPrices[room])}</b>
            </button>
        `;
    }).join("");

    const query = encodeURIComponent(config.name + " KNUST Kumasi Ghana");
    document.getElementById("googleMapsLink").href =
        "https://www.google.com/maps/search/?api=1&query=" + query;

    const others = [
        { name: "Franco Main Kumasi", image: "francoMain.jpg", price: 4200, file: "Franco Main Kumasi.html" },
        { name: "Fordjour Memorial", image: "fordjourMemorial.jpg", price: 3900, file: "Fordjour Memorial.html" },
        { name: "ABC Hostel", image: "ABCHostel.jpg", price: 4500, file: "ABC Hostel.html" },
        { name: "Amandah Hostel", image: "AmandahHostel.jpg", price: 4000, file: "Amandah Hostel.html" },
        { name: "White House Hostel", image: "WhitehouseHostel.jpg", price: 4300, file: "White House Hostel.html" }
    ];

    document.getElementById("hostelCarousel").innerHTML = others
        .filter(item => item.name !== config.name)
        .map(item => `
            <a href="${encodeURIComponent(item.file).replace(/%2F/g, "/")}" class="hostel-card">
                <div class="hostel-card-image">
                    <img src="../../assets/images/knust/${item.image}" alt="${item.name}">
                </div>
                <div class="hostel-card-content">
                    <h3>${item.name}</h3>
                    <p>Kumasi</p>
                    <strong>From ${money(item.price)} / semester</strong>
                </div>
            </a>
        `).join("");
}

function selectRoom(room) {
    if (!Object.prototype.hasOwnProperty.call(roomPrices, room)) return;
    selectedRoom = room;

    if (room !== "1-in-1") {
        selectedAddons = [];
        resetAddonButtons();
        closeAddons();
    }

    document.querySelectorAll(".room-option").forEach(button => {
        button.classList.toggle("active", button.dataset.room === room);
    });

    document.getElementById("mainPrice").innerHTML =
        money(roomPrices[room]) + " <small>/ semester</small>";
    document.getElementById("selectedRoomLabel").textContent = room + " selected";
    document.getElementById("addItemsButton").hidden = room !== "1-in-1";

    renderFeatures();
    updateTotal();
}

function renderFeatures() {
    const details = roomFeatures[selectedRoom];
    const features = [
        details.beds + (details.beds === 1 ? " Bed" : " Beds"),
        details.desks + (details.desks === 1 ? " Desk" : " Desks")
    ];

    document.getElementById("roomDescription").textContent =
        "Suggested room arrangement for the " + selectedRoom + " option.";
    document.getElementById("featuresGrid").innerHTML = features.map(feature => `
        <div class="feature"><strong>${feature}</strong><small>Proposed arrangement</small></div>
    `).join("");
    document.getElementById("featureNote").textContent =
        "Room furnishings and facilities must be confirmed by " + config.name + " management.";
    document.getElementById("addonTotal").textContent = money(calculateAddonCost());
}

function openAddons() {
    if (selectedRoom !== "1-in-1") return;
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
    if (selectedRoom !== "1-in-1" || !Object.prototype.hasOwnProperty.call(addonPrices, item)) return;

    selectedAddons = selectedAddons.includes(item)
        ? selectedAddons.filter(addon => addon !== item)
        : [...selectedAddons, item];

    const button = document.getElementById("addon-" + item);
    const added = selectedAddons.includes(item);
    button.textContent = added ? "Remove" : "Add +";
    button.classList.toggle("added", added);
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

function updateTotal() {
    const base = roomPrices[selectedRoom];
    const addons = calculateAddonCost();
    const total = base + addons;

    document.getElementById("summaryRoom").textContent = selectedRoom;
    document.getElementById("summaryPrice").textContent = money(base);
    document.getElementById("summaryAddons").textContent = money(addons);
    document.getElementById("summaryTotal").textContent = money(total);
    document.getElementById("addonTotal").textContent = money(addons);
    document.getElementById("dialogAddonTotal").textContent = money(addons);
}

function openTab(tab, button) {
    const target = document.getElementById(tab);
    if (!target) return;
    document.querySelectorAll(".tab-button").forEach(item => item.classList.remove("active"));
    button.classList.add("active");
    target.scrollIntoView({ behavior: "smooth", block: "start" });
}

function openImage(src) {
    document.getElementById("lightboxImage").src = src;
    document.getElementById("lightbox").classList.add("active");
}

function closeImage() {
    document.getElementById("lightbox").classList.remove("active");
}

function selectTime(time, button) {
    selectedTime = time;
    document.querySelectorAll(".time-option").forEach(item => item.classList.remove("active"));
    button.classList.add("active");
}

function startBooking() {
    const payment = document.querySelector('input[name="payment"]:checked');
    if (!payment) {
        alert("Please select a payment method.");
        return;
    }

    const addons = calculateAddonCost();
    alert(
        "Your booking selection:\\n\\n" +
        "Hostel: " + config.name + "\\n" +
        "Room: " + selectedRoom + "\\n" +
        "Semester price: " + money(roomPrices[selectedRoom]) + "\\n" +
        "Optional items: " + money(addons) + "\\n" +
        "Total: " + money(roomPrices[selectedRoom] + addons) +
        "\\nPayment method: " + payment.value +
        "\\n\\nThe real reservation and payment process will be connected to PHP, MySQL and Paystack."
    );
}

document.addEventListener("DOMContentLoaded", () => {
    buildPageContent();

    const dateInput = document.getElementById("tourDate");
    const now = new Date();
    const today = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
        .toISOString().split("T")[0];
    dateInput.min = today;

    document.getElementById("tourForm").addEventListener("submit", event => {
        event.preventDefault();
        const date = dateInput.value;
        const message = document.getElementById("tourMessage").value.trim();

        if (!selectedTime) {
            alert("Please select your preferred tour time.");
            return;
        }
        if (!date || date < today) {
            alert("Please select a valid future tour date.");
            return;
        }

        alert(
            "Your tour request has been prepared!\\n\\n" +
            "Hostel: " + config.name + "\\n" +
            "Date: " + date + "\\n" +
            "Preferred time: " + selectedTime + "\\n" +
            "Message: " + (message || "No message") +
            "\\n\\nThe manager-response system will be connected during backend development."
        );
    });

    if ("IntersectionObserver" in window) {
        const observer = new IntersectionObserver(entries => {
            const visible = entries.filter(entry => entry.isIntersecting)
                .sort((a, b) => b.intersectionRatio - a.intersectionRatio);
            if (!visible.length) return;
            const activeId = visible[0].target.id;
            document.querySelectorAll(".tab-button").forEach(button => {
                button.classList.toggle(
                    "active",
                    button.getAttribute("onclick")?.includes("'" + activeId + "'")
                );
            });
        }, { rootMargin: "-140px 0px -55% 0px", threshold: [0.1, 0.3, 0.6] });

        document.querySelectorAll(".tab-panel").forEach(section => observer.observe(section));
    }

    loadDetailCatalogue(roomPrices, "3-in-1");
});
