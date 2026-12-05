// STUDENT DASHBOARD: SAVED HOSTELS AND MY TOURS (Member 3)
// Fills the "Saved Hostels" and "My Tours" sections and their summary cards.

document.addEventListener("DOMContentLoaded", function () {

    const ROUTES = "../../backend/routes/";

    const savedBox = document.getElementById("savedHostelsList");
    const toursBox = document.getElementById("toursList");
    const savedCount = document.getElementById("savedHostelCount");
    const tourCount = document.getElementById("tourRequestCount");

    if (!savedBox || !toursBox) return;

    // Keep the empty states from the page so they can be shown again later
    const savedEmptyHtml = savedBox.innerHTML;
    const toursEmptyHtml = toursBox.innerHTML;


    function csrfToken() {
        try {
            return sessionStorage.getItem("csrf_token") || window.HOSTELLINK_CSRF || "";
        } catch (error) {
            return window.HOSTELLINK_CSRF || "";
        }
    }

    function escapeHtml(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    function money(value) {
        if (value === null || value === undefined) return "";
        return "From GH₵" + Number(value).toLocaleString("en-GH", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + " / semester";
    }

    function niceDate(value) {
        const date = new Date(value + "T00:00:00");
        return date.toLocaleDateString("en-GB", { weekday: "short", day: "numeric", month: "short", year: "numeric" });
    }

    function todayString() {
        const now = new Date();
        return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    }

    async function send(route, data) {
        const response = await fetch(ROUTES + route, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken()
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || "Something went wrong.");
        }

        return result;
    }


    // ---------- Saved hostels ----------

    async function loadSaved() {
        try {
            const response = await fetch(ROUTES + "saved-hostels.php", { credentials: "same-origin" });
            const result = await response.json();

            if (!result.success) throw new Error(result.message);

            const hostels = result.data;
            if (savedCount) savedCount.textContent = hostels.length;

            if (hostels.length === 0) {
                savedBox.innerHTML = savedEmptyHtml;
                return;
            }

            savedBox.innerHTML = '<div class="saved-grid">' + hostels.map(function (hostel) {
                const link = hostel.page ? "../../" + hostel.page : null;
                const image = hostel.image_path
                    ? '<img src="../../' + escapeHtml(hostel.image_path) + '" alt="' + escapeHtml(hostel.name) + '" loading="lazy">'
                    : '<div class="saved-image-placeholder">♡</div>';

                return '<article class="saved-card">' + image +
                    '<div class="saved-card-body">' +
                    "<h3>" + escapeHtml(hostel.name) + "</h3>" +
                    "<p>" + escapeHtml(hostel.location) + "</p>" +
                    "<p>" + escapeHtml(hostel.university) + "</p>" +
                    '<p class="saved-price">' + escapeHtml(money(hostel.lowest_price)) + "</p>" +
                    '<div class="saved-actions">' +
                    (link ? '<a class="primary-button" href="' + escapeHtml(link) + '">View Hostel</a>' : "") +
                    '<button type="button" class="secondary-button" data-unsave="' + hostel.id + '">Remove</button>' +
                    "</div></div></article>";
            }).join("") + "</div>" +
            '<p class="form-message" id="savedMessage" role="status"></p>';

        } catch (error) {
            savedBox.innerHTML = '<p class="form-message error-message">Could not load your saved hostels. ' +
                escapeHtml(error.message || "") + "</p>";
        }
    }

    savedBox.addEventListener("click", async function (event) {
        const button = event.target.closest("[data-unsave]");
        if (!button) return;

        button.disabled = true;

        try {
            await send("saved-hostels.php", { action: "remove", hostel_id: Number(button.dataset.unsave) });
            loadSaved();
        } catch (error) {
            button.disabled = false;
            const message = document.getElementById("savedMessage");
            if (message) {
                message.textContent = error.message;
                message.className = "form-message error-message";
            }
        }
    });


    // ---------- My tours ----------

    function tourRow(tour, canCancel) {
        const time = tour.preferred_time.charAt(0).toUpperCase() + tour.preferred_time.slice(1);

        return '<div class="tour-row">' +
            '<div><h3>' + escapeHtml(tour.hostel_name) + "</h3>" +
            "<p>" + escapeHtml(niceDate(tour.tour_date)) + " · " + escapeHtml(time) + "</p>" +
            (tour.message ? '<p class="tour-note">“' + escapeHtml(tour.message) + "”</p>" : "") +
            "</div>" +
            '<div class="tour-row-side">' +
            '<span class="tour-badge ' + escapeHtml(tour.status) + '">' + escapeHtml(tour.status) + "</span>" +
            (canCancel ? '<button type="button" class="secondary-button" data-cancel-tour="' + tour.id + '">Cancel</button>' : "") +
            "</div></div>";
    }

    async function loadTours() {
        try {
            const response = await fetch(ROUTES + "tours.php", { credentials: "same-origin" });
            const result = await response.json();

            if (!result.success) throw new Error(result.message);

            const tours = result.data;
            if (tourCount) tourCount.textContent = tours.length;

            if (tours.length === 0) {
                toursBox.innerHTML = toursEmptyHtml;
                return;
            }

            const today = todayString();

            // Upcoming: still to happen and not turned down or cancelled
            const upcoming = tours.filter(function (tour) {
                return tour.tour_date >= today && (tour.status === "pending" || tour.status === "approved");
            }).reverse();

            const previous = tours.filter(function (tour) {
                return !upcoming.includes(tour);
            });

            let html = '<h2 class="tour-heading">Upcoming</h2>';
            html += upcoming.length
                ? upcoming.map(function (tour) { return tourRow(tour, true); }).join("")
                : '<p class="tour-none">No upcoming tours.</p>';

            html += '<h2 class="tour-heading">Previous</h2>';
            html += previous.length
                ? previous.map(function (tour) { return tourRow(tour, false); }).join("")
                : '<p class="tour-none">No previous tours.</p>';

            html += '<p class="form-message" id="tourListMessage" role="status"></p>';

            toursBox.innerHTML = html;

        } catch (error) {
            toursBox.innerHTML = '<p class="form-message error-message">Could not load your tours. ' +
                escapeHtml(error.message || "") + "</p>";
        }
    }

    toursBox.addEventListener("click", async function (event) {
        const button = event.target.closest("[data-cancel-tour]");
        if (!button) return;

        if (!confirm("Cancel this tour request?")) return;

        button.disabled = true;

        try {
            await send("tours.php", { action: "cancel", tour_id: Number(button.dataset.cancelTour) });
            loadTours();
        } catch (error) {
            button.disabled = false;
            const message = document.getElementById("tourListMessage");
            if (message) {
                message.textContent = error.message;
                message.className = "form-message error-message";
            }
        }
    });


    loadSaved();
    loadTours();
});
