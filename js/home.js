
/* HOSTEL DATA */

const homeHostels = [
    {
        name: "Charlotte Courts",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/Charlotte Courts.jpeg",
        price: 5900,
        rooms: "3-in-1, 2-in-1, 1-in-1",
        link: "pages/universities/ashesi.html"
    },
    {
        name: "Columbiana",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/Columbiana Hostel.jpeg",
        price: 5900,
        rooms: "3-in-1, 2-in-1, 1-in-1",
        link: "pages/hostels/columbiana.html"
    },
    {
        name: "Dufie Platinum",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/Dufie Platinum.jpeg",
        price: 6100,
        rooms: "3-in-1, 2-in-1, 1-in-1",
        link: "pages/universities/ashesi.html"
    },
    {
        name: "Hosanna",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/Hosanna Hostel.jpeg",
        price: 6300,
        rooms: "3-in-1, 2-in-1, 1-in-1",
        link: "pages/universities/ashesi.html"
    },
    {
        name: "Masere",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/masere.jpeg",
        price: 6100,
        rooms: "3-in-1, 2-in-1, 1-in-1",
        link: "pages/universities/ashesi.html"
    },
    {
        name: "AC1",
        university: "Academic City",
        location: "Academic City",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/acity.html"
    },
    {
        name: "AC2",
        university: "Academic City",
        location: "Academic City",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/acity.html"
    },
    {
        name: "AC3",
        university: "Academic City",
        location: "Academic City",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/acity.html"
    },
    {
        name: "AC4",
        university: "Academic City",
        location: "Academic City",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/acity.html"
    },
    {
        name: "AC5",
        university: "Academic City",
        location: "Academic City",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/acity.html"
    },
    {
        name: "UG1",
        university: "University of Ghana",
        location: "Legon, Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/legon.html"
    },
    {
        name: "UG2",
        university: "University of Ghana",
        location: "Legon, Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/legon.html"
    },
    {
        name: "UG3",
        university: "University of Ghana",
        location: "Legon, Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/legon.html"
    },
    {
        name: "UG4",
        university: "University of Ghana",
        location: "Legon, Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/legon.html"
    },
    {
        name: "UG5",
        university: "University of Ghana",
        location: "Legon, Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/legon.html"
    },
    {
        name: "UPSA1",
        university: "UPSA",
        location: "Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/upsa.html"
    },
    {
        name: "UPSA2",
        university: "UPSA",
        location: "Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/upsa.html"
    },
    {
        name: "UPSA3",
        university: "UPSA",
        location: "Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/upsa.html"
    },
    {
        name: "UPSA4",
        university: "UPSA",
        location: "Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/upsa.html"
    },
    {
        name: "UPSA5",
        university: "UPSA",
        location: "Accra",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/upsa.html"
    },
    {
        name: "KNUST1",
        university: "KNUST",
        location: "Kumasi",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/knust.html"
    },
    {
        name: "KNUST2",
        university: "KNUST",
        location: "Kumasi",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/knust.html"
    },
    {
        name: "KNUST3",
        university: "KNUST",
        location: "Kumasi",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/knust.html"
    },
    {
        name: "KNUST4",
        university: "KNUST",
        location: "Kumasi",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/knust.html"
    },
    {
        name: "KNUST5",
        university: "KNUST",
        location: "Kumasi",
        image: "",
        price: null,
        rooms: "Room information coming soon",
        link: "pages/universities/knust.html"
    }
];


/* DISPLAY HOSTEL CARDS */

const hostelGrid = document.getElementById("homeHostelGrid");

function displayHostels(hostels) {
    if (!hostelGrid) return;

    hostelGrid.innerHTML = "";

    hostels.forEach(hostel => {
        const imageContent = hostel.image
            ? `<img src="${hostel.image}" alt="${hostel.name}" class="hostel-image" loading="lazy">`
            : `<div class="hostel-placeholder"><span>${hostel.name}</span><small>Hostel photograph coming soon</small></div>`;

        const priceContent = hostel.price !== null
            ? `GH₵${hostel.price.toLocaleString("en-GH")} <small>/ semester from</small>`
            : `Price information coming soon`;

        const card = document.createElement("article");
        card.className = "hostel-card";

        card.innerHTML = `
            <a href="${hostel.link}" aria-label="View ${hostel.name}">
                <div class="hostel-image-wrap">
                    ${imageContent}
                    <span class="hostel-university-tag">${hostel.university}</span>
                </div>
            </a>

            <div class="hostel-content">
                <h3>${hostel.name}</h3>
                <p class="hostel-location">⌖ ${hostel.location}</p>
                <div class="hostel-divider"></div>
                <p class="hostel-price">${priceContent}</p>
                <p class="hostel-room-types">${hostel.rooms}</p>
                <a href="${hostel.link}" class="hostel-view-link">View Hostel</a>
            </div>
        `;

        hostelGrid.appendChild(card);
    });
}

displayHostels(homeHostels);



/* LOCATION, UNIVERSITY AND BUDGET SEARCH */

const locationSearch = document.getElementById("locationSearch");
const locationInput = document.getElementById("locationInput");
const universityFilter = document.getElementById("universityFilter");
const budgetFilter = document.getElementById("budgetFilter");

if (locationSearch) {
    locationSearch.addEventListener("submit", function(event) {
        event.preventDefault();

        const locationValue = locationInput.value.trim().toLowerCase();
        const universityValue = universityFilter.value.toLowerCase();
        const budgetValue = budgetFilter.value;

        const filteredHostels = homeHostels.filter(hostel => {

            const matchesLocation =
                !locationValue ||
                hostel.location.toLowerCase().includes(locationValue) ||
                hostel.university.toLowerCase().includes(locationValue) ||
                hostel.name.toLowerCase().includes(locationValue);

            const matchesUniversity =
                !universityValue ||
                hostel.university.toLowerCase() === universityValue;

            let matchesBudget = true;

            if (budgetValue) {
                if (hostel.price === null) {
                    matchesBudget = false;
                } else {
                    const price = hostel.price;
                    const selectedBudget = Number(budgetValue);

                    if (selectedBudget === 6000) {
                        matchesBudget = price < 6000;
                    } else if (selectedBudget === 7000) {
                        matchesBudget = price >= 6000 && price <= 7000;
                    } else if (selectedBudget === 8000) {
                        matchesBudget = price > 7000 && price <= 8000;
                    } else if (selectedBudget === 8001) {
                        matchesBudget = price > 8000;
                    }
                }
            }

            return matchesLocation && matchesUniversity && matchesBudget;
        });

        displayHostels(filteredHostels);

        document.getElementById("all-hostels").scrollIntoView({
            behavior: "smooth"
        });
    });
}



/* MOBILE NAVIGATION */

const menuToggle = document.getElementById("menuToggle");
const mainNav = document.getElementById("mainNav");

if (menuToggle && mainNav) {
    menuToggle.addEventListener("click", function() {
        const isOpen = mainNav.classList.toggle("active");

        menuToggle.setAttribute("aria-expanded", isOpen);
    });

    mainNav.querySelectorAll("a").forEach(link => {
        link.addEventListener("click", function() {
            mainNav.classList.remove("active");
            menuToggle.setAttribute("aria-expanded", "false");
        });
    });
}



/* UNIVERSITY HOSTEL MANAGERS */

const hostelManagers = [
    /* ASHESI UNIVERSITY */

    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "Charlotte Courts",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "Columbiana",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "Dufie Platinum",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "Hosanna",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "Masere",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        contact: ""
    },

    /* ACADEMIC CITY */

    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "AC1",
        university: "Academic City",
        location: "Academic City",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "AC2",
        university: "Academic City",
        location: "Academic City",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "AC3",
        university: "Academic City",
        location: "Academic City",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "AC4",
        university: "Academic City",
        location: "Academic City",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "AC5",
        university: "Academic City",
        location: "Academic City",
        contact: ""
    },

    /* UNIVERSITY OF GHANA */

    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UG1",
        university: "University of Ghana",
        location: "Legon, Accra",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UG2",
        university: "University of Ghana",
        location: "Legon, Accra",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UG3",
        university: "University of Ghana",
        location: "Legon, Accra",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UG4",
        university: "University of Ghana",
        location: "Legon, Accra",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UG5",
        university: "University of Ghana",
        location: "Legon, Accra",
        contact: ""
    },

    /* UPSA */

    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UPSA1",
        university: "UPSA",
        location: "Accra",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UPSA2",
        university: "UPSA",
        location: "Accra",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UPSA3",
        university: "UPSA",
        location: "Accra",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UPSA4",
        university: "UPSA",
        location: "Accra",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "UPSA5",
        university: "UPSA",
        location: "Accra",
        contact: ""
    },

    /* KNUST */

    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "KNUST1",
        university: "KNUST",
        location: "Kumasi",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "KNUST2",
        university: "KNUST",
        location: "Kumasi",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "KNUST3",
        university: "KNUST",
        location: "Kumasi",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "KNUST4",
        university: "KNUST",
        location: "Kumasi",
        contact: ""
    },
    {
        name: "Manager details coming soon",
        initials: "HM",
        hostel: "KNUST5",
        university: "KNUST",
        location: "Kumasi",
        contact: ""
    }
];


/* DISPLAY HOSTEL MANAGER CARDS */

const managerTrack = document.getElementById("managerTrack");

if (managerTrack) {
    hostelManagers.forEach(manager => {
        const contactContent = manager.contact
            ? `<a href="tel:${manager.contact}" class="manager-contact">${manager.contact}</a>`
            : `<span class="manager-contact">Contact details coming soon</span>`;

        const card = document.createElement("article");
        card.className = "manager-card";

        card.innerHTML = `
            <div class="manager-top">
                <div class="manager-initials">${manager.initials}</div>

                <div>
                    <h3 class="manager-name">${manager.name}</h3>
                    <p class="manager-role">${manager.hostel}</p>
                </div>
            </div>

            <div class="manager-info">
                <p class="manager-university">${manager.university}</p>
                <p>⌖ ${manager.location}</p>
                ${contactContent}
            </div>
        `;

        managerTrack.appendChild(card);
    });
}



/* MANAGER CAROUSEL */

const managerPrev = document.getElementById("managerPrev");
const managerNext = document.getElementById("managerNext");

if (managerTrack && managerPrev && managerNext) {
    managerNext.addEventListener("click", function() {
        managerTrack.scrollBy({
            left: 303,
            behavior: "smooth"
        });
    });

    managerPrev.addEventListener("click", function() {
        managerTrack.scrollBy({
            left: -303,
            behavior: "smooth"
        });
    });
}


/* STUDENT REVIEW FORM */

const reviewForm = document.getElementById("reviewForm");
const reviewFeedback = document.getElementById("reviewFeedback");

if (reviewForm) {
    reviewForm.addEventListener("submit", function(event) {
        event.preventDefault();

        reviewFeedback.textContent =
            "Review submission will be available when student login and verified university email functionality are connected.";

        reviewForm.reset();
    });
}
