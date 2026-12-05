// HOSTELLINK MANAGER DASHBOARD
// Managers only get the overview here. Hostels, bookings, tours and
// My Account come from staff-common.js, and the server limits all of them
// to the manager's own hostels.

document.addEventListener("DOMContentLoaded", function () {

    async function loadOverview() {
        const cards = document.getElementById("overviewCards");

        try {
            const result = await Staff.getData("overview");
            const s = result.stats;

            document.getElementById("noHostelsNotice").hidden = s.hostels > 0;

            cards.innerHTML =
                Staff.summaryCard("▥", "My Hostels", s.hostels, s.active_hostels + " visible to students") +
                Staff.summaryCard("◫", "Rooms Free", s.available_rooms, "out of " + s.rooms + " rooms") +
                Staff.summaryCard("▤", "Pending Bookings", s.pending_bookings, s.approved_bookings + " approved so far") +
                Staff.summaryCard("▦", "Pending Tours", s.pending_tours, "Waiting for your reply");

            Staff.renderRecentBookings(result);
        } catch (error) {
            cards.innerHTML = Staff.tableMessage(error.message);
        }
    }

    Staff.onSectionOpen("overview", loadOverview);
    Staff.start();

    loadOverview();
});
