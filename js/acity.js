
/* ACADEMIC CITY HOSTEL DATA */

const hostels = [
    {
        id: 1,
        name: "ACity Hostel A",
        university: "Academic City University",
        location: "Agbogba — On-campus",
        image: "../../assets/images/acity/acityA.jpg",
        roomTypes: {
            "3-in-1": 6000,
            "2-in-1": 7400,
            "1-in-1": 9000
        }
    },
    {
        id: 2,
        name: "ACity Hostel B",
        university: "Academic City University",
        location: "Agbogba — On-campus",
        image: "../../assets/images/acity/acityB.jpg",
        roomTypes: {
            "3-in-1": 6200,
            "2-in-1": 7600,
            "1-in-1": 9300
        }
    },
    {
        id: 3,
        name: "Xtracity Hostels and Apartments",
        university: "Academic City University",
        location: "Agbogba — Off-campus",
        image: "../../assets/images/acity/xha.jpg",
        roomTypes: {
            "3-in-1": 6800,
            "2-in-1": 8300,
            "1-in-1": 10500
        }
    },
    {
        id: 4,
        name: "Emmanuel Hostel",
        university: "Academic City University",
        location: "Haatso — Off-campus",
        image: "../../assets/images/acity/eh.jpg",
        roomTypes: {
            "3-in-1": 6300,
            "2-in-1": 7800,
            "1-in-1": 9800
        }
    },
    {
        id: 5,
        name: "Lin-Mart Hostels and Apartment",
        university: "Academic City University",
        location: "Haatso–Atomic — Off-campus",
        image: "../../assets/images/acity/lmeh.jpg",
        roomTypes: {
            "3-in-1": 7000,
            "2-in-1": 8600,
            "1-in-1": 10900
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
        resultCount.textContent =
            `${hostelList.length} Academic City ${hostelList.length === 1 ? "Hostel" : "Hostels"}`;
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

        const imageContent = hostel.image
            ? `<img
                    src="${hostel.image}"
                    alt="${hostel.name}"
                    class="card-image"
                    loading="lazy"
                >`
            : `<div class="card-image-placeholder">
                    <span class="placeholder-icon">▧</span>
                    <strong>${hostel.name}</strong>
                    <small>Hostel cover image coming soon</small>
                </div>`;

        hostelCard.innerHTML = `
            <div class="card-image-wrap">
                ${imageContent}

                <span class="booking-label">Student accommodation</span>

                <button
                    class="favorite-btn"
                    type="button"
                    aria-label="Add ${hostel.name} to favourites"
                >♡</button>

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
                    <span class="amenity">3 room options available</span>
                    <span class="amenity">Academic City University</span>
                </div>

                <button
                    class="view-hostel-btn"
                    type="button"
                >
                    View Hostel
                </button>
            </div>
        `;

        const favoriteButton = hostelCard.querySelector(".favorite-btn");

        favoriteButton.addEventListener("click", () => {
            favoriteButton.classList.toggle("is-favorite");

            favoriteButton.textContent =
                favoriteButton.classList.contains("is-favorite") ? "♥" : "♡";
        });

        const viewButton = hostelCard.querySelector(".view-hostel-btn");

        viewButton.addEventListener("click", () => {
            viewHostel(hostel.id);
        });

        hostelGrid.appendChild(hostelCard);
    });
}


/* SEARCH AND FILTER HOSTELS */

function searchHostels() {
    const name =
        document.getElementById("nameFilter")?.value.trim().toLowerCase() || "";

    const room =
        document.getElementById("typeFilter")?.value || "";

    const budgetValue =
        document.getElementById("budgetFilter")?.value || "";

    const letter =
        document.getElementById("letterFilter")?.value || "";

    const budget = budgetValue ? Number(budgetValue) : Infinity;

    const filteredHostels = hostels.filter(hostel => {
        const matchesName = hostel.name.toLowerCase().includes(name);

        const matchesRoom =
            !room || hostel.roomTypes[room] !== undefined;

        const matchingPrice = room
            ? hostel.roomTypes[room] ?? Infinity
            : getStartingPrice(hostel);

        const matchesBudget = matchingPrice <= budget;

        const matchesLetter =
            !letter || hostel.name.toUpperCase().startsWith(letter);

        return matchesName && matchesRoom && matchesBudget && matchesLetter;
    });

    sortHostels(filteredHostels);
}


/* SORT HOSTELS */

function sortHostels(hostelList) {
    const sortValue =
        document.getElementById("sortFilter")?.value || "";

    if (sortValue === "price-low") {
        hostelList.sort(
            (a, b) => getStartingPrice(a) - getStartingPrice(b)
        );
    }

    if (sortValue === "price-high") {
        hostelList.sort(
            (a, b) => getStartingPrice(b) - getStartingPrice(a)
        );
    }

    if (sortValue === "name") {
        hostelList.sort(
            (a, b) => a.name.localeCompare(b.name)
        );
    }

    displayHostels(hostelList);
}


/* VIEW HOSTEL DETAILS */

function viewHostel(id) {
    const hostel = hostels.find(item => item.id === id);

    if (!hostel) return;

    const hostelPages = {
        "ACity Hostel A": "../hostels/ACity%20Hostel%20A.html",
        "ACity Hostel B": "../hostels/ACity%20Hostel%20B.html",
        "Xtracity Hostels and Apartments": "../hostels/Xtracity%20Hostels%20and%20Apartments.html",
        "Emmanuel Hostel": "../hostels/Emmanuel%20Hostel.html",
        "Lin-Mart Hostels and Apartment": "../hostels/Lin-Mart%20Hostels%20and%20Apartment.html"
    };

    const page = hostelPages[hostel.name];

    if (page) {
        window.location.href = page;
    }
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

            const sortFilter = document.getElementById("sortFilter");

            if (sortFilter) sortFilter.value = "";

            searchHostels();
            displayActiveFilters();
        });

        activeFilters.appendChild(clearButton);
    }
}


/* INTERACTIVE ACADEMIC CITY MAP */

let acityMapInstance = null;

function initializeAcademicCityMap() {
    const mapElement = document.getElementById("map");

    if (!mapElement) return;

    if (typeof L === "undefined") {
        mapElement.innerHTML = `
            <p style="padding: 25px; text-align: center;">
                The map could not load. Please check your internet connection and refresh the page.
            </p>
        `;
        return;
    }

    const campusCoordinates = [5.68951, -0.20914];

    acityMapInstance = L.map("map", {
        scrollWheelZoom: false
    }).setView(campusCoordinates, 16);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
        maxZoom: 19
    }).addTo(acityMapInstance);

    const campusMarker = L.marker(campusCoordinates).addTo(acityMapInstance);

    campusMarker.bindPopup(`
        <div style="min-width: 190px;">
            <strong>Academic City University</strong>
            <p style="margin: 6px 0;">
                Property #279–302, Agbogba–Ashongman Road,
                Haatso, Accra, Ghana.
            </p>
            <a
                href="https://www.google.com/maps?q=5.68951,-0.20914"
                target="_blank"
                rel="noopener"
            >
                Get directions
            </a>
        </div>
    `);

    campusMarker.openPopup();

    acityMapInstance.on("click", () => {
        acityMapInstance.scrollWheelZoom.enable();
    });

    acityMapInstance.on("mouseout", () => {
        acityMapInstance.scrollWheelZoom.disable();
    });
}


/* HOSTEL AREA AND CAMPUS IMAGE TABS */

function initializeLocationTabs() {
    const mapTab = document.getElementById("mapTab");
    const campusTab = document.getElementById("campusTab");

    const mapView = document.getElementById("map");
    const campusView = document.getElementById("campusView");

    if (!mapTab || !campusTab || !mapView || !campusView) return;

    mapTab.addEventListener("click", () => {
        mapView.classList.remove("hidden");
        campusView.classList.add("hidden");

        mapTab.classList.add("active");
        campusTab.classList.remove("active");

        mapTab.setAttribute("aria-selected", "true");
        campusTab.setAttribute("aria-selected", "false");

        setTimeout(() => {
            if (acityMapInstance) {
                acityMapInstance.invalidateSize();
            }
        }, 100);
    });

    campusTab.addEventListener("click", () => {
        mapView.classList.add("hidden");
        campusView.classList.remove("hidden");

        campusTab.classList.add("active");
        mapTab.classList.remove("active");

        campusTab.setAttribute("aria-selected", "true");
        mapTab.setAttribute("aria-selected", "false");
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

    initializeAcademicCityMap();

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

    initializeLocationTabs();
    initializeMobileMenu();
});
