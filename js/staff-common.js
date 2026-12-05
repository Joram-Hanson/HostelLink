// HOSTELLINK STAFF DASHBOARDS
// Code shared by the Admin and Manager dashboards: talking to the server,
// the sidebar, hostels and rooms, booking requests, tours and My Account.
// admin.js and manager.js add the parts that only one of them has.
//
// Note: hiding buttons here is just for a tidy screen. The PHP routes check
// the role and the manager's hostels on every request anyway.

const Staff = (function () {

    const role = document.body.dataset.role;
    const API_URL = "../../backend/routes/" + role + ".php";
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const isAdmin = role === "admin";


    // ---------- Talking to the server ----------

    async function handleResponse(response) {
        // Session ran out or account was deactivated
        if (response.status === 401) {
            window.location.href = "login.php";
            throw new Error("Your session has ended. Please log in again.");
        }

        let result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error("The server sent back something unexpected.");
        }

        if (!result.success) {
            throw new Error(result.message || "Something went wrong.");
        }

        return result;
    }

    async function getData(action, params) {
        const query = new URLSearchParams(Object.assign({ action: action }, params || {}));

        const response = await fetch(API_URL + "?" + query.toString(), {
            credentials: "same-origin"
        });

        return handleResponse(response);
    }

    async function postData(action, data) {
        const response = await fetch(API_URL, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken
            },
            body: JSON.stringify(Object.assign({ action: action }, data || {}))
        });

        return handleResponse(response);
    }


    // ---------- Small display helpers ----------

    // Everything from the database goes through this before it's put in HTML
    function escapeHtml(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    function badge(status) {
        const safe = escapeHtml(status);
        return '<span class="badge ' + safe + '">' + safe + "</span>";
    }

    function money(value) {
        if (value === null || value === undefined || value === "") return "-";
        return '<span class="nowrap">GH₵ ' + Number(value).toLocaleString("en-GH", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + "</span>";
    }

    function niceDate(value, withTime) {
        if (!value) return "-";

        // MySQL gives "2026-12-04 10:30:00", which Safari won't parse without the T
        const date = new Date(String(value).replace(" ", "T"));
        if (isNaN(date)) return escapeHtml(value);

        const options = { day: "numeric", month: "short", year: "numeric" };
        if (withTime) {
            options.hour = "numeric";
            options.minute = "2-digit";
        }

        return date.toLocaleString("en-GB", options);
    }

    function showMessage(element, message, success) {
        if (!element) return;

        element.textContent = message || "";
        element.classList.remove("success-message", "error-message");

        if (message) {
            element.classList.add(success ? "success-message" : "error-message");
        }
    }

    function tableMessage(text) {
        return '<p class="table-message">' + escapeHtml(text) + "</p>";
    }

    function emptyState(icon, title, text) {
        return '<div class="empty-state"><div class="empty-icon">' + icon + "</div>" +
            "<h3>" + escapeHtml(title) + "</h3><p>" + escapeHtml(text) + "</p></div>";
    }

    function fillHostelFilter(select, hostels) {
        const current = select.value;
        const firstOption = select.options[0].outerHTML;

        select.innerHTML = firstOption + hostels.map(function (hostel) {
            return '<option value="' + hostel.id + '">' + escapeHtml(hostel.name) + "</option>";
        }).join("");

        select.value = current;
    }


    // ---------- Sidebar and sections ----------

    const sectionLoaders = {};

    function onSectionOpen(sectionId, loader) {
        sectionLoaders[sectionId] = loader;
    }

    function openSection(sectionId) {
        document.querySelectorAll(".nav-link").forEach(function (link) {
            link.classList.toggle("active", link.dataset.section === sectionId);
        });

        document.querySelectorAll(".dashboard-section").forEach(function (section) {
            section.classList.toggle("active", section.id === sectionId);

            if (section.id === sectionId) {
                document.getElementById("topbarTitle").textContent = section.dataset.title;
            }
        });

        // Reload the section's data every time it's opened, so it's never stale
        if (sectionLoaders[sectionId]) {
            sectionLoaders[sectionId]();
        }

        window.scrollTo(0, 0);
    }

    function setUpNavigation() {
        document.querySelectorAll(".nav-link").forEach(function (link) {
            link.addEventListener("click", function () {
                openSection(link.dataset.section);
            });
        });

        // Any "Cancel" button inside a pop-up closes it
        document.querySelectorAll("[data-close-dialog]").forEach(function (button) {
            button.addEventListener("click", function () {
                button.closest("dialog").close();
            });
        });
    }


    // ---------- Overview ----------

    function renderRecentBookings(result) {
        const box = document.getElementById("recentBookings");

        if (!result.bookings_ready) {
            box.innerHTML = emptyState("▤", "No booking requests yet",
                "Booking requests aren't set up on this database yet.");
            return;
        }

        if (result.recent_bookings.length === 0) {
            box.innerHTML = emptyState("▤", "No booking requests yet",
                "New requests from students will show up here.");
            return;
        }

        box.innerHTML = '<ul class="activity-list">' + result.recent_bookings.map(function (booking) {
            return "<li><div>" +
                '<span class="cell-main">' + escapeHtml(booking.student_name) + "</span>" +
                '<span class="cell-sub">' + escapeHtml(booking.room_type_name) + " at " +
                escapeHtml(booking.hostel_name) + " · " + niceDate(booking.created_at) + "</span>" +
                "</div>" + badge(booking.status) + "</li>";
        }).join("") + "</ul>";
    }

    function summaryCard(icon, label, value, note) {
        return '<div class="summary-card"><div class="summary-icon">' + icon + "</div>" +
            "<p>" + escapeHtml(label) + "</p><h3>" + escapeHtml(value) + "</h3>" +
            "<span>" + escapeHtml(note) + "</span></div>";
    }


    // ---------- Hostels and rooms ----------

    let allHostels = [];
    let universities = [];
    let openHostelId = null;

    async function loadHostels() {
        const table = document.getElementById("hostelTable");

        // Opening the section always goes back to the list
        showHostelList();
        table.innerHTML = tableMessage("Loading hostels...");

        try {
            const result = await getData("hostels");
            allHostels = result.hostels;
            universities = result.universities;
            renderHostelTable();
        } catch (error) {
            table.innerHTML = tableMessage(error.message);
        }
    }

    function renderHostelTable() {
        const table = document.getElementById("hostelTable");
        const search = document.getElementById("hostelSearch").value.trim().toLowerCase();

        const hostels = allHostels.filter(function (hostel) {
            return (hostel.name + " " + hostel.location + " " + hostel.university)
                .toLowerCase().includes(search);
        });

        if (allHostels.length === 0) {
            table.innerHTML = isAdmin
                ? emptyState("▥", "No hostels yet", "Add the first hostel with the button above.")
                : emptyState("▥", "No hostels assigned", "Ask a HostelLink admin to assign your hostel to your account.");
            return;
        }

        if (hostels.length === 0) {
            table.innerHTML = tableMessage("No hostels match your search.");
            return;
        }

        table.innerHTML = '<table class="data-table"><thead><tr>' +
            "<th>Hostel</th><th>University</th><th>Rooms free</th><th>From</th><th>Status</th><th></th>" +
            "</tr></thead><tbody>" +
            hostels.map(function (hostel) {
                return "<tr>" +
                    '<td><span class="cell-main">' + escapeHtml(hostel.name) + "</span>" +
                    '<span class="cell-sub">' + escapeHtml(hostel.location) + "</span></td>" +
                    "<td>" + escapeHtml(hostel.university) + "</td>" +
                    "<td>" + hostel.available_count + " of " + hostel.room_count + "</td>" +
                    "<td>" + money(hostel.lowest_price) + "</td>" +
                    "<td>" + badge(hostel.is_active ? "active" : "hidden") + "</td>" +
                    '<td><button class="small-button" data-open-hostel="' + hostel.id + '">Manage</button></td>' +
                    "</tr>";
            }).join("") +
            "</tbody></table>";
    }

    function showHostelList() {
        openHostelId = null;
        document.getElementById("hostelListView").hidden = false;
        document.getElementById("hostelDetailView").hidden = true;
    }

    async function openHostel(hostelId) {
        const view = document.getElementById("hostelDetailView");

        document.getElementById("hostelListView").hidden = true;
        view.hidden = false;
        view.innerHTML = tableMessage("Loading hostel...");
        window.scrollTo(0, 0);

        try {
            const result = await getData("hostel", { id: hostelId });
            openHostelId = result.hostel.id;
            renderHostelDetail(result.hostel);
        } catch (error) {
            view.innerHTML = '<button class="back-link" data-back>← Back to hostels</button>' +
                tableMessage(error.message);
        }
    }

    // The form fields for a hostel. Admins also get name and university.
    // admin.js reuses this for the "Add Hostel" form.
    function hostelFormFields(hostel, showAdminFields) {
        hostel = hostel || {};
        let html = "";

        if (showAdminFields) {
            html += '<div><label>Hostel name</label>' +
                '<input name="name" maxlength="150" required value="' + escapeHtml(hostel.name) + '"></div>' +
                '<div><label>University</label><select name="university" required>' +
                '<option value="">Choose a university</option>' +
                universities.map(function (name) {
                    const selected = name === hostel.university ? " selected" : "";
                    return "<option" + selected + ">" + escapeHtml(name) + "</option>";
                }).join("") +
                "</select></div>";
        }

        html += '<div class="full-width"><label>Location</label>' +
            '<input name="location" maxlength="255" required value="' + escapeHtml(hostel.location) + '"></div>' +
            '<div><label>Total rooms</label><input name="total_rooms" type="number" min="0" max="5000" value="' + escapeHtml(hostel.total_rooms) + '"></div>' +
            '<div><label>Floors</label><input name="floors" type="number" min="0" max="100" value="' + escapeHtml(hostel.floors) + '"></div>' +
            '<div><label>Year built</label><input name="year_built" type="number" min="1900" max="2100" value="' + escapeHtml(hostel.year_built) + '"></div>' +
            '<div class="full-width"><label>Description</label>' +
            '<textarea name="description" maxlength="2000">' + escapeHtml(hostel.description) + "</textarea></div>";

        return html;
    }

    // Turns a hostel form into the object the API expects
    function readHostelForm(form) {
        const data = {};
        new FormData(form).forEach(function (value, key) {
            data[key] = typeof value === "string" ? value.trim() : value;
        });
        return data;
    }

    function renderHostelDetail(hostel) {
        const view = document.getElementById("hostelDetailView");
        const active = Number(hostel.is_active) === 1;

        // Count rooms per room type for the table
        const counts = {};
        hostel.rooms.forEach(function (room) {
            const key = room.room_type_id;
            counts[key] = counts[key] || { total: 0, free: 0 };
            if (Number(room.is_active) === 1) {
                counts[key].total++;
                if (room.status === "available") counts[key].free++;
            }
        });

        const typeNames = {};
        hostel.room_types.forEach(function (type) {
            typeNames[type.id] = type.name;
        });

        let html = '<button class="back-link" data-back>← Back to hostels</button>';

        // Heading (admins can also hide or show the hostel)
        html += '<div class="page-heading heading-row"><div>' +
            "<h1>" + escapeHtml(hostel.name) + "</h1>" +
            "<p>" + escapeHtml(hostel.university) + " · " + escapeHtml(hostel.location) + " " +
            badge(active ? "active" : "hidden") + "</p></div>";

        if (isAdmin) {
            html += '<button class="secondary-button" data-toggle-hostel="' + (active ? "0" : "1") + '">' +
                (active ? "Hide from students" : "Show to students") + "</button>";
        }
        html += "</div>";

        // Details
        html += '<div class="content-card"><h2 class="subsection-title">Hostel details</h2>' +
            '<p class="subsection-text">What students see on the hostel page.</p>' +
            '<form id="hostelDetailsForm" class="staff-form">' + hostelFormFields(hostel, isAdmin) +
            '<div class="full-width"><button type="submit" class="primary-button">Save Details</button></div>' +
            '</form><p class="form-message" id="hostelDetailsMessage" role="status"></p></div>';

        // Room types and prices
        html += '<div class="content-card"><h2 class="subsection-title">Room types and prices</h2>' +
            '<p class="subsection-text">Prices are per semester. Turning a type off hides it from students.</p>';

        if (hostel.room_types.length === 0) {
            html += tableMessage("No room types yet. Add one below.");
        } else {
            html += '<div class="table-wrap"><table class="data-table"><thead><tr>' +
                "<th>Type</th><th>Rooms free</th><th>Price per semester (GH₵)</th><th>Offered</th><th></th>" +
                "</tr></thead><tbody>" +
                hostel.room_types.map(function (type) {
                    const count = counts[type.id] || { total: 0, free: 0 };
                    return '<tr data-room-type="' + type.id + '">' +
                        '<td><span class="cell-main">' + escapeHtml(type.name) + "</span>" +
                        '<span class="cell-sub">' + type.capacity + " per room</span></td>" +
                        "<td>" + count.free + " of " + count.total + "</td>" +
                        '<td><input class="inline-input" name="price" type="number" min="0" step="0.01" value="' + escapeHtml(type.price_per_semester) + '"></td>' +
                        '<td><label class="inline-check"><input type="checkbox" name="active"' +
                        (Number(type.is_active) === 1 ? " checked" : "") + "> Yes</label></td>" +
                        '<td><button class="small-button" data-save-type="' + type.id + '">Save</button></td>' +
                        "</tr>";
                }).join("") +
                "</tbody></table></div>";
        }

        html += '<div class="add-row">' +
            '<div><label for="newTypeCapacity">New room type</label><select id="newTypeCapacity" class="inline-select">' +
            [1, 2, 3, 4, 5, 6].map(function (n) {
                return '<option value="' + n + '">' + n + "-in-1</option>";
            }).join("") + "</select></div>" +
            '<div><label for="newTypePrice">Price per semester (GH₵)</label>' +
            '<input id="newTypePrice" class="inline-input" type="number" min="0" step="0.01" placeholder="e.g. 5900"></div>' +
            '<button class="primary-button" data-add-type>Add Room Type</button></div>' +
            '<p class="form-message" id="roomTypeMessage" role="status"></p></div>';

        // Rooms
        html += '<div class="content-card"><h2 class="subsection-title">Rooms</h2>' +
            '<p class="subsection-text">Each physical room. Only rooms marked available can be booked.</p>';

        if (hostel.rooms.length === 0) {
            html += tableMessage("No rooms entered yet.");
        } else {
            html += '<div class="table-wrap"><table class="data-table"><thead><tr>' +
                "<th>Room</th><th>Type</th><th>Status</th><th>In use</th><th>Booking</th><th></th>" +
                "</tr></thead><tbody>" +
                hostel.rooms.map(function (room) {
                    const locked = room.booking_id !== null;
                    const disabled = locked ? " disabled" : "";

                    return '<tr data-room="' + room.id + '">' +
                        '<td><span class="cell-main">' + escapeHtml(room.room_number) + "</span></td>" +
                        "<td>" + escapeHtml(typeNames[room.room_type_id] || "") + "</td>" +
                        '<td><select class="inline-select" name="status"' + disabled + ">" +
                        ["available", "reserved", "occupied"].map(function (status) {
                            return "<option" + (status === room.status ? " selected" : "") + ">" + status + "</option>";
                        }).join("") + "</select></td>" +
                        '<td><label class="inline-check"><input type="checkbox" name="active"' +
                        (Number(room.is_active) === 1 ? " checked" : "") + disabled + "> Yes</label></td>" +
                        "<td>" + (locked ? "Request #" + escapeHtml(room.booking_id) : "-") + "</td>" +
                        '<td><button class="small-button" data-save-room="' + room.id + '"' + disabled + ">Save</button></td>" +
                        "</tr>";
                }).join("") +
                "</tbody></table></div>";
        }

        if (hostel.room_types.length > 0) {
            html += '<div class="add-row">' +
                '<div><label for="newRoomType">Room type</label><select id="newRoomType" class="inline-select">' +
                hostel.room_types.map(function (type) {
                    return '<option value="' + type.id + '">' + escapeHtml(type.name) + "</option>";
                }).join("") + "</select></div>" +
                '<div><label for="newRoomNumber">Room number</label>' +
                '<input id="newRoomNumber" class="inline-input" maxlength="50" placeholder="e.g. A12"></div>' +
                '<button class="primary-button" data-add-room>Add Room</button></div>';
        }

        html += '<p class="form-message" id="roomMessage" role="status"></p></div>';

        view.innerHTML = html;

        document.getElementById("hostelDetailsForm").addEventListener("submit", async function (event) {
            event.preventDefault();
            const message = document.getElementById("hostelDetailsMessage");
            const data = readHostelForm(event.target);
            data.hostel_id = hostel.id;

            try {
                const result = await postData("update_hostel", data);
                renderHostelDetail(result.hostel);
                showMessage(document.getElementById("hostelDetailsMessage"), result.message, true);
            } catch (error) {
                showMessage(message, error.message, false);
            }
        });
    }

    // Runs one hostel action and redraws the page with the fresh hostel
    async function hostelAction(action, data, messageId) {
        try {
            const result = await postData(action, data);
            renderHostelDetail(result.hostel);
            showMessage(document.getElementById(messageId), result.message, true);
        } catch (error) {
            showMessage(document.getElementById(messageId), error.message, false);
        }
    }

    function setUpHostels() {
        document.getElementById("hostelSearch").addEventListener("input", renderHostelTable);

        document.getElementById("hostelTable").addEventListener("click", function (event) {
            const button = event.target.closest("[data-open-hostel]");
            if (button) openHostel(button.dataset.openHostel);
        });

        // All the buttons on the hostel detail page
        document.getElementById("hostelDetailView").addEventListener("click", async function (event) {
            const target = event.target;

            if (target.closest("[data-back]")) {
                loadHostels();
                return;
            }

            const toggle = target.closest("[data-toggle-hostel]");
            if (toggle) {
                try {
                    await postData("set_hostel_active", {
                        hostel_id: openHostelId,
                        is_active: toggle.dataset.toggleHostel === "1"
                    });
                    openHostel(openHostelId);
                } catch (error) {
                    alert(error.message);
                }
                return;
            }

            const saveType = target.closest("[data-save-type]");
            if (saveType) {
                const row = saveType.closest("tr");
                hostelAction("update_room_type", {
                    room_type_id: Number(saveType.dataset.saveType),
                    price_per_semester: row.querySelector('[name="price"]').value,
                    is_active: row.querySelector('[name="active"]').checked
                }, "roomTypeMessage");
                return;
            }

            if (target.closest("[data-add-type]")) {
                hostelAction("add_room_type", {
                    hostel_id: openHostelId,
                    capacity: Number(document.getElementById("newTypeCapacity").value),
                    price_per_semester: document.getElementById("newTypePrice").value
                }, "roomTypeMessage");
                return;
            }

            const saveRoom = target.closest("[data-save-room]");
            if (saveRoom) {
                const row = saveRoom.closest("tr");
                hostelAction("update_room", {
                    room_id: Number(saveRoom.dataset.saveRoom),
                    status: row.querySelector('[name="status"]').value,
                    is_active: row.querySelector('[name="active"]').checked
                }, "roomMessage");
                return;
            }

            if (target.closest("[data-add-room]")) {
                hostelAction("add_room", {
                    room_type_id: Number(document.getElementById("newRoomType").value),
                    room_number: document.getElementById("newRoomNumber").value
                }, "roomMessage");
            }
        });

        onSectionOpen("hostels", loadHostels);
    }


    // ---------- Booking requests ----------

    async function loadBookings() {
        const table = document.getElementById("bookingTable");
        const hostelFilter = document.getElementById("bookingHostelFilter");

        table.innerHTML = tableMessage("Loading booking requests...");

        try {
            const result = await getData("bookings", {
                status: document.getElementById("bookingStatusFilter").value,
                hostel_id: hostelFilter.value
            });

            fillHostelFilter(hostelFilter, result.hostels);

            if (!result.ready) {
                table.innerHTML = emptyState("▤", "No booking requests yet",
                    "Booking requests aren't set up on this database yet.");
                return;
            }

            if (result.bookings.length === 0) {
                table.innerHTML = emptyState("▤", "Nothing here", "No booking requests match these filters.");
                return;
            }

            table.innerHTML = '<table class="data-table"><thead><tr>' +
                "<th>Student</th><th>Hostel and room</th><th>Semester</th>" +
                "<th>Price</th><th>Status</th><th>Room</th><th></th>" +
                "</tr></thead><tbody>" +
                result.bookings.map(bookingRow).join("") +
                "</tbody></table>";

        } catch (error) {
            table.innerHTML = tableMessage(error.message);
        }
    }

    function bookingRow(booking) {
        let actions = "-";

        if (booking.status === "pending") {
            actions = '<div class="row-actions">' +
                '<button class="small-button approve" data-booking="' + booking.id + '" data-decision="approved">Approve</button>' +
                '<button class="small-button danger" data-booking="' + booking.id + '" data-decision="rejected">Reject</button>' +
                "</div>";
        } else if (booking.status === "approved" && (!booking.room_id || booking.room_status === "reserved")) {
            // Approving holds a room; the manager confirms it (or picks another) here
            actions = '<button class="small-button" data-assign="' + booking.id + '" data-label="' +
                escapeHtml(booking.student_name + ", " + booking.room_type_name + " at " + booking.hostel_name) +
                '">' + (booking.room_id ? "Confirm room" : "Assign room") + "</button>";
        }

        let roomCell = booking.room_number ? escapeHtml(booking.room_number) : "-";
        if (booking.room_number && booking.room_status === "reserved") {
            roomCell += '<span class="cell-sub">Held, not confirmed</span>';
        }

        const note = booking.message
            ? '<span class="cell-sub" title="' + escapeHtml(booking.message) + '">Note: ' +
              escapeHtml(booking.message.length > 40 ? booking.message.slice(0, 40) + "..." : booking.message) + "</span>"
            : "";

        return "<tr>" +
            '<td><span class="cell-main">' + escapeHtml(booking.student_name) + "</span>" +
            '<span class="cell-sub">' + escapeHtml(booking.student_email) + "</span>" +
            '<span class="cell-sub">' + escapeHtml(booking.student_phone) + "</span></td>" +
            '<td><span class="cell-main">' + escapeHtml(booking.hostel_name) + "</span>" +
            '<span class="cell-sub">' + escapeHtml(booking.room_type_name) + "</span>" + note + "</td>" +
            '<td><span class="cell-main nowrap">' + escapeHtml(booking.semester.replace(" Semester ", ", Sem ")) + "</span>" +
            '<span class="cell-sub">Moves in ' + niceDate(booking.requested_move_in) + "</span></td>" +
            "<td>" + money(booking.price_per_semester) + "</td>" +
            "<td>" + badge(booking.status) + "</td>" +
            "<td>" + roomCell + "</td>" +
            "<td>" + actions + "</td>" +
            "</tr>";
    }

    let assignBookingId = null;

    async function openRoomDialog(bookingId, label) {
        const dialog = document.getElementById("roomDialog");
        const select = document.getElementById("roomSelect");
        const message = document.getElementById("roomMessage");

        assignBookingId = bookingId;
        document.getElementById("roomDialogText").textContent = label;
        select.innerHTML = "<option>Loading...</option>";
        showMessage(message, "");
        dialog.showModal();

        try {
            const result = await getData("booking_rooms", { booking_id: bookingId });

            if (result.rooms.length === 0) {
                select.innerHTML = '<option value="">No free rooms of this type</option>';
                showMessage(message, "Free up or add a room of this type in the hostel's Rooms list first.", false);
                return;
            }

            select.innerHTML = result.rooms.map(function (room) {
                const held = Number(room.is_held) === 1 ? " (held for this student)" : "";
                return '<option value="' + room.id + '">' + escapeHtml(room.room_number) + held + "</option>";
            }).join("");
        } catch (error) {
            showMessage(message, error.message, false);
        }
    }

    function setUpBookings() {
        document.getElementById("bookingStatusFilter").addEventListener("change", loadBookings);
        document.getElementById("bookingHostelFilter").addEventListener("change", loadBookings);

        document.getElementById("bookingTable").addEventListener("click", async function (event) {
            const message = document.getElementById("bookingMessage");

            const decide = event.target.closest("[data-decision]");
            if (decide) {
                const rejecting = decide.dataset.decision === "rejected";
                if (rejecting && !confirm("Reject this booking request?")) return;

                decide.disabled = true;
                try {
                    const result = await postData("decide_booking", {
                        booking_id: Number(decide.dataset.booking),
                        decision: decide.dataset.decision
                    });
                    showMessage(message, result.message, true);
                    loadBookings();
                } catch (error) {
                    showMessage(message, error.message, false);
                    decide.disabled = false;
                }
                return;
            }

            const assign = event.target.closest("[data-assign]");
            if (assign) {
                openRoomDialog(Number(assign.dataset.assign), assign.dataset.label);
            }
        });

        document.getElementById("roomForm").addEventListener("submit", async function (event) {
            event.preventDefault();
            const roomId = Number(document.getElementById("roomSelect").value);
            const message = document.getElementById("roomMessage");

            if (!roomId) {
                showMessage(message, "Choose a room first.", false);
                return;
            }

            try {
                const result = await postData("assign_room", { booking_id: assignBookingId, room_id: roomId });
                document.getElementById("roomDialog").close();
                showMessage(document.getElementById("bookingMessage"), result.message, true);
                loadBookings();
            } catch (error) {
                showMessage(message, error.message, false);
            }
        });

        onSectionOpen("bookings", loadBookings);
    }


    // ---------- Tour requests ----------

    async function loadTours() {
        const table = document.getElementById("tourTable");
        const hostelFilter = document.getElementById("tourHostelFilter");

        table.innerHTML = tableMessage("Loading tour requests...");

        try {
            const result = await getData("tours", {
                status: document.getElementById("tourStatusFilter").value,
                hostel_id: hostelFilter.value
            });

            fillHostelFilter(hostelFilter, result.hostels);

            if (!result.ready) {
                table.innerHTML = emptyState("▦", "No tour requests yet",
                    "Tour requests aren't set up on this database yet.");
                return;
            }

            if (result.tours.length === 0) {
                table.innerHTML = emptyState("▦", "Nothing here", "No tour requests match these filters.");
                return;
            }

            table.innerHTML = '<table class="data-table"><thead><tr>' +
                "<th>Student</th><th>Hostel</th><th>Date</th><th>Time</th><th>Status</th><th></th>" +
                "</tr></thead><tbody>" +
                result.tours.map(function (tour) {
                    // preferred_time is morning, afternoon or evening
                    const time = tour.preferred_time
                        ? tour.preferred_time.charAt(0).toUpperCase() + tour.preferred_time.slice(1)
                        : "-";

                    const note = tour.message
                        ? '<span class="cell-sub" title="' + escapeHtml(tour.message) + '">Note: ' +
                          escapeHtml(tour.message.length > 40 ? tour.message.slice(0, 40) + "..." : tour.message) + "</span>"
                        : "";

                    const actions = tour.status === "pending"
                        ? '<div class="row-actions">' +
                          '<button class="small-button approve" data-tour="' + tour.id + '" data-decision="approved">Approve</button>' +
                          '<button class="small-button danger" data-tour="' + tour.id + '" data-decision="rejected">Reject</button></div>'
                        : "-";

                    return "<tr>" +
                        '<td><span class="cell-main">' + escapeHtml(tour.student_name) + "</span>" +
                        '<span class="cell-sub">' + escapeHtml(tour.student_email) + "</span>" +
                        '<span class="cell-sub">' + escapeHtml(tour.student_phone) + "</span></td>" +
                        '<td><span class="cell-main">' + escapeHtml(tour.hostel_name) + "</span>" + note + "</td>" +
                        "<td>" + niceDate(tour.tour_date) + "</td>" +
                        "<td>" + escapeHtml(time) + "</td>" +
                        "<td>" + badge(tour.status) + "</td>" +
                        "<td>" + actions + "</td></tr>";
                }).join("") +
                "</tbody></table>";

        } catch (error) {
            table.innerHTML = tableMessage(error.message);
        }
    }

    function setUpTours() {
        document.getElementById("tourStatusFilter").addEventListener("change", loadTours);
        document.getElementById("tourHostelFilter").addEventListener("change", loadTours);

        document.getElementById("tourTable").addEventListener("click", async function (event) {
            const button = event.target.closest("[data-tour]");
            if (!button) return;

            const message = document.getElementById("tourMessage");
            if (button.dataset.decision === "rejected" && !confirm("Reject this tour request?")) return;

            button.disabled = true;
            try {
                const result = await postData("decide_tour", {
                    tour_id: Number(button.dataset.tour),
                    decision: button.dataset.decision
                });
                showMessage(message, result.message, true);
                loadTours();
            } catch (error) {
                showMessage(message, error.message, false);
                button.disabled = false;
            }
        });

        onSectionOpen("tours", loadTours);
    }


    // ---------- My Account ----------

    function setUpPasswordForm() {
        const form = document.getElementById("changePasswordForm");
        const message = document.getElementById("passwordMessage");
        const button = document.getElementById("changePasswordButton");

        form.addEventListener("submit", async function (event) {
            event.preventDefault();

            const current = document.getElementById("currentPassword").value;
            const newPassword = document.getElementById("newPassword").value;
            const confirmPassword = document.getElementById("confirmNewPassword").value;

            if (newPassword !== confirmPassword) {
                showMessage(message, "The new passwords don't match.", false);
                return;
            }

            button.disabled = true;

            try {
                const result = await postData("change_password", {
                    current_password: current,
                    new_password: newPassword,
                    confirm_password: confirmPassword
                });
                form.reset();
                showMessage(message, result.message, true);
            } catch (error) {
                showMessage(message, error.message, false);
            } finally {
                button.disabled = false;
            }
        });
    }


    // ---------- Start-up ----------

    function start() {
        setUpNavigation();
        setUpHostels();
        setUpBookings();
        setUpTours();
        setUpPasswordForm();
    }

    return {
        role: role,
        isAdmin: isAdmin,
        getData: getData,
        postData: postData,
        escapeHtml: escapeHtml,
        badge: badge,
        niceDate: niceDate,
        showMessage: showMessage,
        tableMessage: tableMessage,
        emptyState: emptyState,
        summaryCard: summaryCard,
        renderRecentBookings: renderRecentBookings,
        hostelFormFields: hostelFormFields,
        readHostelForm: readHostelForm,
        loadHostels: loadHostels,
        openHostel: openHostel,
        onSectionOpen: onSectionOpen,
        openSection: openSection,
        start: start
    };
})();
