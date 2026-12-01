
/* LEGON HOSTEL DATA */

const hostels = [
    {
        id: 1,
        name: "African Union Hall (Pentagon)",
        university: "University of Ghana (Legon)",
        location: "Legon, Accra, Ghana",
        image: "../../assets/images/legon/auhall.jpg",
        roomTypes: {
            "3-in-1": 5000,
            "2-in-1": 6200,
            "1-in-1": 7800
        }
    },
    {
        id: 2,
        name: "Evandy Hostel",
        university: "University of Ghana (Legon)",
        location: "Legon, Accra, Ghana",
        image: "../../assets/images/legon/evandyh.jpg",
        roomTypes: {
            "3-in-1": 5400,
            "2-in-1": 6600,
            "1-in-1": 8200
        }
    },
    {
        id: 3,
        name: "Bani International Students Hostel",
        university: "University of Ghana (Legon)",
        location: "Legon, Accra, Ghana",
        image: "../../assets/images/legon/banihostel.jpg",
        roomTypes: {
            "3-in-1": 4900,
            "2-in-1": 6100,
            "1-in-1": 7600
        }
    },
    {
        id: 4,
        name: "James Topp Nelson Yankah Hostel (TF Hostel)",
        university: "University of Ghana (Legon)",
        location: "Legon, Accra, Ghana",
        image: "../../assets/images/legon/TFhostel.jpg",
        roomTypes: {
            "3-in-1": 4700,
            "2-in-1": 5900,
            "1-in-1": 7400
        }
    },
    {
        id: 5,
        name: "Aseda Hostel Annex",
        university: "University of Ghana (Legon)",
        location: "Legon, Accra, Ghana",
        image: "../../assets/images/legon/Asedah.jpg",
        roomTypes: {
            "3-in-1": 4500,
            "2-in-1": 5700,
            "1-in-1": 7200
        }
    }
];

/* PRICE FUNCTIONS */

function formatPrice(price) {
    return `GH₵${price.toLocaleString("en-GH")}`;
}

function getStartingPrice(hostel) {
    return Math.min(...Object.values(hostel.roomTypes));
}

/* DISPLAY HOSTEL CARDS */

function displayHostels(hostelList = hostels) {
    const hostelGrid = document.getElementById("hostelGrid");
    const emptyState = document.getElementById("emptyState");
    const resultCount = document.getElementById("resultCount");

    if (!hostelGrid) return;

    hostelGrid.innerHTML = "";

    if (resultCount) {
        resultCount.textContent = `${hostelList.length} Legon Hostels`;
    }

    if (hostelList.length === 0) {
        if (emptyState) emptyState.classList.remove("hidden");
        return;
    }

    if (emptyState) emptyState.classList.add("hidden");

    hostelList.forEach(hostel => {
        const startingPrice = getStartingPrice(hostel);

        const hostelCard = document.createElement("article");
        hostelCard.className = "hostel-card";

        hostelCard.innerHTML = `
            <div class="card-image-wrap">
                <img
                    src="${hostel.image}"
                    alt="${hostel.name}"
                    class="card-image"
                    loading="lazy"
                >

                <span class="booking-label">Student accommodation</span>

                <button class="favorite-btn" type="button"
                        aria-label="Add ${hostel.name} to favourites">♡</button>

                <span class="price-badge">
                    From ${formatPrice(startingPrice)}
                    <small>/ semester</small>
                </span>
            </div>

            <div class="card-content">
                <h3>${hostel.name}</h3>
                <p class="location">📍 ${hostel.location}</p>

                <div class="card-divider"></div>

                <div class="amenities">
                    <span class="amenity">Room options available</span>
                    <span class="amenity">Legon</span>
                </div>

                <button
                    class="view-hostel-btn"
                    type="button"
                    onclick="viewHostel(${hostel.id})"
                >
                    View Hostel
                </button>
            </div>
        `;

        const image = hostelCard.querySelector(".card-image");

        image.addEventListener("error", () => {
            image.alt = `${hostel.name} image unavailable`;
        });

        const favoriteButton = hostelCard.querySelector(".favorite-btn");

        favoriteButton.addEventListener("click", () => {
            favoriteButton.classList.toggle("is-favorite");

            favoriteButton.textContent =
                favoriteButton.classList.contains("is-favorite") ? "♥" : "♡";
        });

        hostelGrid.appendChild(hostelCard);
    });
}

/* SEARCH AND FILTER HOSTELS */

function searchHostels() {
    const name = document.getElementById("nameFilter")?.value.trim().toLowerCase() || "";
    const room = document.getElementById("typeFilter")?.value || "";
    const budgetValue = document.getElementById("budgetFilter")?.value || "";
    const letter = document.getElementById("letterFilter")?.value || "";

    const budget = budgetValue ? Number(budgetValue) : Infinity;

    let filteredHostels = hostels.filter(hostel => {
        const matchesName = hostel.name.toLowerCase().includes(name);

        const matchesRoom =
            !room || hostel.roomTypes[room] !== undefined;

        const lowestMatchingPrice = room
            ? hostel.roomTypes[room] ?? Infinity
            : getStartingPrice(hostel);

        const matchesBudget = lowestMatchingPrice <= budget;

        const matchesLetter =
            !letter || hostel.name.toUpperCase().startsWith(letter);

        return matchesName && matchesRoom && matchesBudget && matchesLetter;
    });

    sortHostels(filteredHostels);
}

/* SORT HOSTELS */

function sortHostels(hostelList) {
    const sortValue = document.getElementById("sortFilter")?.value || "";

    if (sortValue === "price-low") {
        hostelList.sort((a, b) => getStartingPrice(a) - getStartingPrice(b));
    }

    if (sortValue === "price-high") {
        hostelList.sort((a, b) => getStartingPrice(b) - getStartingPrice(a));
    }

    if (sortValue === "name") {
        hostelList.sort((a, b) => a.name.localeCompare(b.name));
    }

    displayHostels(hostelList);
}

/* VIEW HOSTEL DETAILS */

function viewHostel(id) {
    const hostel = hostels.find(item => item.id === id);

    if (!hostel) return;

    const hostelPages = {
        "African Union Hall (Pentagon)": "../hostels/African%20Union%20Hall%20(Pentagon).html",
        "Evandy Hostel": "../hostels/Evandy%20Hostel.html",
        "Bani International Students Hostel": "../hostels/Bani%20International%20Students%20Hostel.html",
        "James Topp Nelson Yankah Hostel (TF Hostel)": "../hostels/James%20Topp%20Nelson%20Yankah%20Hostel%20(TF%20Hostel).html",
        "Aseda Hostel Annex": "../hostels/Aseda%20Hostel%20Annex.html"
    };

    const page = hostelPages[hostel.name];

    if (page) {
        window.location.href = page;
        return;
    }

    alert(`${hostel.name} details page is coming soon.`);
}

/* ACTIVE SEARCH FILTERS */

function displayActiveFilters() {
    const activeFilters = document.getElementById("activeFilters");

    if (!activeFilters) return;

    activeFilters.innerHTML = "";

    const filters = [
        { id: "letterFilter", label: "Letter" },
        { id: "nameFilter", label: "Name" },
        { id: "typeFilter", label: "Room type" },
        { id: "budgetFilter", label: "Budget" }
    ];

    let hasFilters = false;

    filters.forEach(filter => {
        const input = document.getElementById(filter.id);

        if (input && input.value) {
            hasFilters = true;

            const tag = document.createElement("span");
            tag.className = "filter-tag";
            tag.textContent =
                `${filter.label}: ${input.options?.[input.selectedIndex]?.text || input.value}`;

            const removeButton = document.createElement("button");
            removeButton.type = "button";
            removeButton.textContent = "×";
            removeButton.setAttribute(
                "aria-label",
                `Remove ${filter.label} filter`
            );

            removeButton.addEventListener("click", () => {
                input.value = "";
                searchHostels();
                displayActiveFilters();
            });

            tag.appendChild(removeButton);
            activeFilters.appendChild(tag);
        }
    });

    if (hasFilters) {
        const clearButton = document.createElement("button");
        clearButton.className = "clear-all";
        clearButton.type = "button";
        clearButton.textContent = "Clear all";

        clearButton.addEventListener("click", () => {
            filters.forEach(filter => {
                const input = document.getElementById(filter.id);
                if (input) input.value = "";
            });

            document.getElementById("sortFilter").value = "";

            searchHostels();
            displayActiveFilters();
        });

        activeFilters.appendChild(clearButton);
    }
}

/* MAP AND CAMPUS VIEW */

function initializeMap() {
    const mapElement = document.getElementById("map");

    if (!mapElement || typeof L === "undefined") return;

    /* University of Ghana, Legon campus location */
    const legonCoordinates = [5.6500, -0.1860];

    const map = L.map("map").setView(legonCoordinates, 15);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    L.marker(legonCoordinates)
        .addTo(map)
        .bindPopup("<strong>University of Ghana, Legon</strong><br>Accra, Ghana")
        .openPopup();

    const mapTab = document.getElementById("mapTab");
    const campusTab = document.getElementById("campusTab");
    const campusView = document.getElementById("campusView");
    const campusImage = document.getElementById("campusImage");

    if (campusImage) {
        campusImage.src = "../../assets/images/legon/Legon.jpeg";
    }

    mapTab?.addEventListener("click", () => {
        mapElement.classList.remove("hidden");
        campusView?.classList.add("hidden");

        mapTab.classList.add("active");
        campusTab?.classList.remove("active");

        mapTab.setAttribute("aria-selected", "true");
        campusTab?.setAttribute("aria-selected", "false");

        setTimeout(() => map.invalidateSize(), 100);
    });

    campusTab?.addEventListener("click", () => {
        mapElement.classList.add("hidden");
        campusView?.classList.remove("hidden");

        campusTab.classList.add("active");
        mapTab?.classList.remove("active");

        campusTab.setAttribute("aria-selected", "true");
        mapTab?.setAttribute("aria-selected", "false");
    });
}

/* MOBILE NAVIGATION */

function initializeMobileMenu() {
    const menuToggle = document.getElementById("menuToggle");
    const mainNav = document.getElementById("mainNav");

    if (!menuToggle || !mainNav) return;

    menuToggle.addEventListener("click", () => {
        const isOpen = mainNav.classList.toggle("open");

        menuToggle.setAttribute("aria-expanded", String(isOpen));
        menuToggle.setAttribute(
            "aria-label",
            isOpen ? "Close navigation" : "Open navigation"
        );
    });
}

/* INITIALIZE PAGE */

document.addEventListener("DOMContentLoaded", () => {
    displayHostels();

    const searchForm = document.getElementById("searchForm");
    const sortFilter = document.getElementById("sortFilter");

    searchForm?.addEventListener("submit", event => {
        event.preventDefault();
        searchHostels();
        displayActiveFilters();
    });

    sortFilter?.addEventListener("change", () => {
        searchHostels();
    });

    initializeMap();
    initializeMobileMenu();
});
