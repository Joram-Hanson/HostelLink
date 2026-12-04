async function loadUniversityCatalogue(university) {
    const endpoint = new URL("../../backend/api/hostels.php", window.location.href);
    endpoint.searchParams.set("university", university);

    const response = await fetch(endpoint);
    if (!response.ok) {
        throw new Error("Hostel API returned HTTP " + response.status);
    }

    const { data } = await response.json();
    const hostels = data.map(hostel => ({
        id: Number(hostel.id),
        name: hostel.name,
        university: hostel.university,
        location: hostel.location,
        image: hostel.image_path?.startsWith("assets/") ? "../../" + hostel.image_path : "",
        roomTypes: Object.fromEntries(
            hostel.room_types.map(room => [room.name, Number(room.price_per_semester)])
        )
    }));

    const suggestions = document.getElementById("hostelSuggestions");
    suggestions?.replaceChildren(
        ...hostels.map(hostel => new Option(hostel.name, hostel.name))
    );
    return hostels;
}

function escapeCatalogueText(value) {
    return String(value)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;");
}
