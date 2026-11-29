
const hostels = [
    {
        id: 1,
        name: "Charlotte Courts",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/Charlotte Courts.jpeg",
        roomTypes: {
            "3-in-1": 5900,
            "2-in-1": 6800,
            "1-in-1": 8300
        }
    },
    {
        id: 2,
        name: "Columbiana",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/Columbiana Hostel.jpeg",
        roomTypes: {
            "3-in-1": 5900,
            "2-in-1": 6900,
            "1-in-1": 7500
        }
    },
    {
        id: 3,
        name: "Dufie Platinum",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/Dufie Platinum.jpeg",
        roomTypes: {
            "3-in-1": 6100,
            "2-in-1": 7400,
            "1-in-1": 9300
        }
    },
    {
        id: 4,
        name: "Hosanna",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/Hosanna Hostel.jpeg",
        roomTypes: {
            "3-in-1": 6300,
            "2-in-1": 7500,
            "1-in-1": 9500
        }
    },
    {
        id: 5,
        name: "Masere",
        university: "Ashesi University",
        location: "Berekuso, Eastern Region",
        image: "assets/images/ashesi/masere.jpeg",
        roomTypes: {
            "3-in-1": 6100,
            "2-in-1": 7400,
            "1-in-1": 9300
        }
    }
];

// Format prices in Ghana Cedis
function formatPrice(price) {
    return `GH₵${price.toLocaleString("en-GH")}`;
}

// Get the lowest available room price for a hostel
function getStartingPrice(hostel) {
    return Math.min(...Object.values(hostel.roomTypes));
}

// Display hostel cards
function displayHostels(hostelList = hostels) {
    const hostelContainer = document.getElementById("hostelContainer");

    if (!hostelContainer) return;

    hostelContainer.innerHTML = "";

    if (hostelList.length === 0) {
        hostelContainer.innerHTML = `
            <p class="no-results">
                No hostels found. Try changing your search.
            </p>
        `;
        return;
    }

    hostelList.forEach(hostel => {
        const startingPrice = getStartingPrice(hostel);

        const hostelCard = document.createElement("div");
        hostelCard.className = "hostel-card";

        hostelCard.innerHTML = `
            <img
                src="${hostel.image}"
                alt="${hostel.name}"
                class="hostel-image"
            >

            <div class="hostel-info">
                <h3>${hostel.name}</h3>

                <p class="hostel-location">
                    ${hostel.location}
                </p>

                <p class="hostel-price">
                    From ${formatPrice(startingPrice)} / semester
                </p>

                <button
                    class="view-hostel-btn"
                    onclick="viewHostel(${hostel.id})"
                >
                    View Hostel
                </button>
            </div>
        `;

        hostelContainer.appendChild(hostelCard);
    });
}

// Search and filter hostels
function searchHostels() {
    const nameInput = document.getElementById("hostelName");
    const roomInput = document.getElementById("roomType");
    const budgetInput = document.getElementById("budget");
    const letterInput = document.getElementById("alphabet");

    const name = nameInput?.value.trim().toLowerCase() || "";
    const room = roomInput?.value || "";
    const budget = Number(budgetInput?.value) || Infinity;
    const letter = letterInput?.value.trim().toUpperCase() || "";

    const filteredHostels = hostels.filter(hostel => {
        const matchesName = hostel.name.toLowerCase().includes(name);

        const matchesRoom =
            !room || hostel.roomTypes[room] !== undefined;

        const matchesBudget =
            !room
                ? getStartingPrice(hostel) <= budget
                : (hostel.roomTypes[room] || Infinity) <= budget;

        const matchesLetter =
            !letter || hostel.name.toUpperCase().startsWith(letter);

        return (
            matchesName &&
            matchesRoom &&
            matchesBudget &&
            matchesLetter
        );
    });

    displayHostels(filteredHostels);
}

// View individual hostel
function viewHostel(id) {
    const hostel = hostels.find(item => item.id === id);

    if (!hostel) return;

    alert(
        `${hostel.name}\n\n` +
        `Location: ${hostel.location}\n\n` +
        `Room prices per semester:\n` +
        Object.entries(hostel.roomTypes)
            .map(([room, price]) => `${room}: ${formatPrice(price)}`)
            .join("\n")
    );
}

// Initialize page
document.addEventListener("DOMContentLoaded", () => {
    displayHostels();

    const searchButton = document.getElementById("searchButton");

    if (searchButton) {
        searchButton.addEventListener("click", searchHostels);
    }
});
