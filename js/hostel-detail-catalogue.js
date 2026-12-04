async function loadDetailCatalogue(roomPrices, defaultRoom) {
    const buttons = Array.from(document.querySelectorAll(".room-option[data-room]"));
    const booking = document.querySelector('[onclick="startBooking()"]');
    const bookingWasDisabled = booking?.disabled ?? false;
    buttons.forEach(button => { button.disabled = true; });
    if (booking) booking.disabled = true;

    const status = document.createElement("p");
    status.setAttribute("role", "status");
    status.textContent = "Loading room prices and availability…";
    document.getElementById("mainPrice").after(status);

    try {
        const filename = decodeURIComponent(window.location.pathname.split("/").pop());
        const slug = filename.replace(/\.html$/i, "").toLowerCase()
            .replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
        const endpoint = new URL("../../backend/api/hostels.php", window.location.href);
        endpoint.searchParams.set("slug", slug);

        const response = await fetch(endpoint);
        if (!response.ok) throw new Error("Hostel API returned HTTP " + response.status);
        const { data: hostel } = await response.json();
        fillHostelStats(hostel);
        const roomTypes = new Map(hostel.room_types.map(room => [room.name, room]));

        document.querySelector(".hostel-title").textContent = hostel.name;
        document.querySelector(".location-line").textContent = hostel.location;

        for (const button of buttons) {
            const room = button.dataset.room;
            const roomType = roomTypes.get(room);
            const price = Number(roomType?.price_per_semester);
            const label = button.querySelector("b");
            if (!Number.isFinite(price)) {
                delete roomPrices[room];
                button.classList.remove("active");
                if (label) label.textContent = "Not currently listed";
                continue;
            }
            roomPrices[room] = price;
            if (label) label.textContent = money(price);
            button.disabled = !showRoomAvailability(button, roomType);
        }

        const listed = buttons.filter(button => !button.disabled);
        const initial = listed.find(button => button.dataset.room === defaultRoom) ?? listed[0];
        if (!initial) {
            const anyListed = buttons.some(button => roomPrices[button.dataset.room] !== undefined);
            buttons.forEach(button => button.classList.remove("active"));
            document.getElementById("mainPrice").textContent = anyListed
                ? "All room types are fully booked"
                : "No room types currently listed";
            for (const id of ["selectedRoomLabel", "summaryRoom", "summaryPrice", "summaryTotal"]) {
                const element = document.getElementById(id);
                if (element) element.textContent = "—";
            }
            status.remove();
            return;
        }

        selectRoom(initial.dataset.room);
        status.remove();
        if (booking) booking.disabled = bookingWasDisabled;
    } catch (error) {
        console.error("Could not load hostel catalogue details.", error);
        status.textContent = "Live room prices are unavailable. Reload the page to try again.";
        buttons.forEach(button => { button.disabled = true; });
    }
}

/* Fills the "Total rooms", "Hostel floors" and "Year built/established"
   tiles from the hostel API. Tiles with other labels are left alone. */
function fillHostelStats(hostel) {
    const fields = {
        "total rooms": "total_rooms",
        "hostel floors": "floors",
        "year built": "year_built",
        "year established": "year_built",
    };

    document.querySelectorAll(".hostel-stats .stat").forEach(stat => {
        const label = stat.querySelector("small")?.textContent.trim().toLowerCase();
        const value = hostel[fields[label]];
        const target = stat.querySelector("strong");
        if (target && value !== null && value !== undefined) {
            target.textContent = String(value);
        }
    });
}

/* Shows "N left" or "Fully booked" on a room button, using room_count and
   available_count from the hostel API (see docs/DATABASE_AND_API.md).
   Returns false when the room type is fully booked, so the caller can
   disable the button. A room type with no rooms entered yet (room_count 0)
   shows no badge and stays selectable. */
function showRoomAvailability(button, roomType) {
    button.querySelector(".room-availability")?.remove();
    button.classList.remove("fully-booked");

    const total = Number(roomType?.room_count);
    const free = Number(roomType?.available_count);
    if (!Number.isFinite(total) || !Number.isFinite(free) || total === 0) {
        return true;
    }

    const badge = document.createElement("small");
    badge.className = "room-availability";
    if (free > 0) {
        badge.textContent = free === 1 ? "1 room left" : free + " rooms left";
    } else {
        badge.textContent = "Fully booked";
        button.classList.add("fully-booked");
        button.classList.remove("active");
    }
    button.append(badge);
    return free > 0;
}
