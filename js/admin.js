// HOSTELLINK ADMIN DASHBOARD
// The admin-only parts: overview numbers, adding hostels, staff accounts
// and students. Hostels, bookings, tours and My Account come from staff-common.js.

document.addEventListener("DOMContentLoaded", function () {

    const esc = Staff.escapeHtml;


    // ---------- Overview ----------

    async function loadOverview() {
        const cards = document.getElementById("overviewCards");

        try {
            const result = await Staff.getData("overview");
            const s = result.stats;

            cards.innerHTML =
                Staff.summaryCard("▥", "Hostels", s.active_hostels, s.hostels + " in total, " + s.available_rooms + " rooms free") +
                Staff.summaryCard("◎", "Students", s.students, s.verified_students + " verified accounts") +
                Staff.summaryCard("▤", "Pending Bookings", s.pending_bookings, s.approved_bookings + " approved so far") +
                Staff.summaryCard("▦", "Pending Tours", s.pending_tours, s.active_managers + " active hostel managers");

            Staff.renderRecentBookings(result);
        } catch (error) {
            cards.innerHTML = Staff.tableMessage(error.message);
        }
    }


    // ---------- Adding a hostel ----------

    const newHostelCard = document.getElementById("newHostelCard");
    const newHostelForm = document.getElementById("newHostelForm");
    const newHostelMessage = document.getElementById("newHostelMessage");

    document.getElementById("newHostelButton").addEventListener("click", function () {
        newHostelCard.hidden = !newHostelCard.hidden;

        if (!newHostelCard.hidden) {
            newHostelForm.innerHTML = Staff.hostelFormFields(null, true) +
                '<div class="full-width form-actions">' +
                '<button type="submit" class="primary-button">Create Hostel</button>' +
                '<button type="button" class="secondary-button" id="cancelHostelButton">Cancel</button></div>';
            Staff.showMessage(newHostelMessage, "");
        }
    });

    newHostelForm.addEventListener("click", function (event) {
        if (event.target.id === "cancelHostelButton") {
            newHostelCard.hidden = true;
        }
    });

    newHostelForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        try {
            const result = await Staff.postData("create_hostel", Staff.readHostelForm(newHostelForm));
            newHostelCard.hidden = true;
            // Jump straight into the new hostel so they can add rooms
            Staff.openHostel(result.hostel.id);
        } catch (error) {
            Staff.showMessage(newHostelMessage, error.message, false);
        }
    });


    // ---------- Staff accounts ----------

    let staffData = { managers: [], admins: [], hostels: [], my_id: 0 };
    const staffMessage = document.getElementById("staffMessage");

    async function loadStaff() {
        document.getElementById("managerTable").innerHTML = Staff.tableMessage("Loading...");
        document.getElementById("adminTable").innerHTML = Staff.tableMessage("Loading...");

        try {
            staffData = await Staff.getData("staff");
            renderStaffTables();
        } catch (error) {
            document.getElementById("managerTable").innerHTML = Staff.tableMessage(error.message);
            document.getElementById("adminTable").innerHTML = "";
        }
    }

    function lastLogin(value) {
        return value ? Staff.niceDate(value, true) : "Never";
    }

    function statusButton(role, account) {
        const active = account.status === "active";
        return '<button class="small-button' + (active ? " danger" : "") + '" data-status="' +
            (active ? "inactive" : "active") + '" data-role="' + role + '" data-id="' + account.id + '">' +
            (active ? "Deactivate" : "Activate") + "</button>";
    }

    function resetButton(role, account) {
        return '<button class="small-button" data-reset data-role="' + role + '" data-id="' + account.id +
            '" data-name="' + esc(account.full_name) + '">Reset password</button>';
    }

    function renderStaffTables() {
        const managerTable = document.getElementById("managerTable");
        const adminTable = document.getElementById("adminTable");

        if (staffData.managers.length === 0) {
            managerTable.innerHTML = Staff.emptyState("☷", "No hostel managers yet",
                "Create one with the New Account button, then assign their hostels.");
        } else {
            managerTable.innerHTML = '<table class="data-table"><thead><tr>' +
                "<th>Manager</th><th>Hostels</th><th>Status</th><th>Last login</th><th></th>" +
                "</tr></thead><tbody>" +
                staffData.managers.map(function (manager) {
                    const hostels = manager.hostels.length
                        ? manager.hostels.map(function (h) {
                            return '<span class="hostel-tag">' + esc(h.name) + "</span>";
                        }).join("")
                        : '<span class="cell-sub">None assigned</span>';

                    return "<tr>" +
                        '<td><span class="cell-main">' + esc(manager.full_name) + "</span>" +
                        '<span class="cell-sub">' + esc(manager.email) + "</span>" +
                        (manager.phone ? '<span class="cell-sub">' + esc(manager.phone) + "</span>" : "") + "</td>" +
                        "<td>" + hostels + "</td>" +
                        "<td>" + Staff.badge(manager.status) + "</td>" +
                        "<td>" + lastLogin(manager.last_login_at) + "</td>" +
                        '<td><div class="row-actions">' +
                        '<button class="small-button" data-assign-hostels="' + manager.id + '">Hostels</button>' +
                        resetButton("manager", manager) + statusButton("manager", manager) +
                        "</div></td></tr>";
                }).join("") +
                "</tbody></table>";
        }

        adminTable.innerHTML = '<table class="data-table"><thead><tr>' +
            "<th>Admin</th><th>Status</th><th>Last login</th><th></th>" +
            "</tr></thead><tbody>" +
            staffData.admins.map(function (admin) {
                const isMe = Number(admin.id) === Number(staffData.my_id);

                return "<tr>" +
                    '<td><span class="cell-main">' + esc(admin.full_name) +
                    (isMe ? ' <span class="role-chip">YOU</span>' : "") + "</span>" +
                    '<span class="cell-sub">' + esc(admin.email) + "</span></td>" +
                    "<td>" + Staff.badge(admin.status) + "</td>" +
                    "<td>" + lastLogin(admin.last_login_at) + "</td>" +
                    '<td><div class="row-actions">' +
                    // You change your own password under My Account instead
                    (isMe ? "-" : resetButton("admin", admin) + statusButton("admin", admin)) +
                    "</div></td></tr>";
            }).join("") +
            "</tbody></table>";
    }

    // New account form
    const newStaffCard = document.getElementById("newStaffCard");
    const newStaffForm = document.getElementById("newStaffForm");
    const newStaffMessage = document.getElementById("newStaffMessage");

    document.getElementById("newStaffButton").addEventListener("click", function () {
        newStaffCard.hidden = !newStaffCard.hidden;
        Staff.showMessage(newStaffMessage, "");
    });

    document.getElementById("cancelStaffButton").addEventListener("click", function () {
        newStaffForm.reset();
        newStaffCard.hidden = true;
    });

    newStaffForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        try {
            const result = await Staff.postData("create_staff", Staff.readHostelForm(newStaffForm));
            newStaffForm.reset();
            newStaffCard.hidden = true;

            const extra = result.role === "manager" ? " Now click Hostels to assign their hostels." : "";
            Staff.showMessage(staffMessage, result.message + extra, true);
            loadStaff();
        } catch (error) {
            Staff.showMessage(newStaffMessage, error.message, false);
        }
    });

    // Buttons in the staff tables
    let resetTarget = null;
    let assignManagerId = null;

    document.getElementById("staff").addEventListener("click", async function (event) {
        const statusBtn = event.target.closest("[data-status]");
        if (statusBtn) {
            const deactivating = statusBtn.dataset.status === "inactive";
            if (deactivating && !confirm("Deactivate this account? They won't be able to log in.")) return;

            try {
                const result = await Staff.postData("set_staff_status", {
                    role: statusBtn.dataset.role,
                    id: Number(statusBtn.dataset.id),
                    status: statusBtn.dataset.status
                });
                Staff.showMessage(staffMessage, result.message, true);
                loadStaff();
            } catch (error) {
                Staff.showMessage(staffMessage, error.message, false);
            }
            return;
        }

        const resetBtn = event.target.closest("[data-reset]");
        if (resetBtn) {
            resetTarget = { role: resetBtn.dataset.role, id: Number(resetBtn.dataset.id) };
            document.getElementById("resetDialogText").textContent =
                "Set a new temporary password for " + resetBtn.dataset.name + ".";
            document.getElementById("resetForm").reset();
            Staff.showMessage(document.getElementById("resetMessage"), "");
            document.getElementById("resetDialog").showModal();
            return;
        }

        const assignBtn = event.target.closest("[data-assign-hostels]");
        if (assignBtn) {
            openAssignDialog(Number(assignBtn.dataset.assignHostels));
        }
    });

    document.getElementById("resetForm").addEventListener("submit", async function (event) {
        event.preventDefault();

        try {
            const result = await Staff.postData("reset_staff_password", {
                role: resetTarget.role,
                id: resetTarget.id,
                new_password: document.getElementById("resetPassword").value
            });
            document.getElementById("resetDialog").close();
            Staff.showMessage(staffMessage, result.message, true);
        } catch (error) {
            Staff.showMessage(document.getElementById("resetMessage"), error.message, false);
        }
    });

    function openAssignDialog(managerId) {
        const manager = staffData.managers.find(function (m) { return Number(m.id) === managerId; });
        if (!manager) return;

        assignManagerId = managerId;

        const current = manager.hostels.map(function (h) { return Number(h.id); });

        document.getElementById("assignDialogText").textContent =
            "Tick the hostels " + manager.full_name + " looks after.";

        document.getElementById("assignHostelList").innerHTML = staffData.hostels.map(function (hostel) {
            const checked = current.includes(Number(hostel.id)) ? " checked" : "";
            return '<label><input type="checkbox" value="' + hostel.id + '"' + checked + "> " +
                esc(hostel.name) + "<small>" + esc(hostel.university) + "</small></label>";
        }).join("");

        Staff.showMessage(document.getElementById("assignMessage"), "");
        document.getElementById("assignDialog").showModal();
    }

    document.getElementById("assignForm").addEventListener("submit", async function (event) {
        event.preventDefault();

        const hostelIds = Array.from(
            document.querySelectorAll("#assignHostelList input:checked")
        ).map(function (box) { return Number(box.value); });

        try {
            const result = await Staff.postData("set_manager_hostels", {
                manager_id: assignManagerId,
                hostel_ids: hostelIds
            });
            document.getElementById("assignDialog").close();
            staffData.managers = result.managers;
            renderStaffTables();
            Staff.showMessage(staffMessage, result.message, true);
        } catch (error) {
            Staff.showMessage(document.getElementById("assignMessage"), error.message, false);
        }
    });


    // ---------- Students ----------

    const universityNames = {
        ashesi: "Ashesi", acity: "Academic City", ug: "University of Ghana", upsa: "UPSA", knust: "KNUST"
    };

    async function loadStudents() {
        const table = document.getElementById("studentTable");
        table.innerHTML = Staff.tableMessage("Loading students...");

        try {
            const result = await Staff.getData("students", {
                q: document.getElementById("studentSearch").value.trim(),
                university: document.getElementById("studentUniversityFilter").value
            });

            document.getElementById("studentCount").textContent =
                result.total + " registered student account" + (result.total === 1 ? "" : "s") + ".";

            if (result.students.length === 0) {
                table.innerHTML = Staff.emptyState("◎", "No students found", "Try a different search.");
                return;
            }

            table.innerHTML = '<table class="data-table"><thead><tr>' +
                "<th>Student</th><th>University</th><th>Phone</th><th>Email</th><th>Bookings</th><th>Joined</th>" +
                "</tr></thead><tbody>" +
                result.students.map(function (student) {
                    const name = [student.first_name, student.middle_name, student.last_name]
                        .filter(Boolean).join(" ");
                    const verified = Number(student.verified) === 1;

                    return "<tr>" +
                        '<td><span class="cell-main">' + esc(name) + "</span>" +
                        '<span class="cell-sub">' + esc(student.email) + "</span></td>" +
                        "<td>" + esc(universityNames[student.university] || student.university) +
                        '<span class="cell-sub">' + esc(student.study_level) + "</span></td>" +
                        "<td>" + esc(student.phone) + "</td>" +
                        "<td>" + (verified
                            ? '<span class="badge active">Verified</span>'
                            : '<button class="small-button" data-verify="' + student.id + '">Mark verified</button>') +
                        "</td>" +
                        "<td>" + esc(student.booking_count) + "</td>" +
                        "<td>" + Staff.niceDate(student.created_at) + "</td></tr>";
                }).join("") +
                "</tbody></table>";

        } catch (error) {
            table.innerHTML = Staff.tableMessage(error.message);
        }
    }

    // Wait until they stop typing before searching
    let searchTimer = null;
    document.getElementById("studentSearch").addEventListener("input", function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadStudents, 350);
    });

    document.getElementById("studentUniversityFilter").addEventListener("change", loadStudents);

    document.getElementById("studentTable").addEventListener("click", async function (event) {
        const button = event.target.closest("[data-verify]");
        if (!button) return;

        if (!confirm("Mark this student's email as verified? Only do this once you're sure the email is theirs.")) return;

        const message = document.getElementById("studentMessage");

        try {
            const result = await Staff.postData("verify_student", { student_id: Number(button.dataset.verify) });
            Staff.showMessage(message, result.message, true);
            loadStudents();
        } catch (error) {
            Staff.showMessage(message, error.message, false);
        }
    });


    // ---------- Start ----------

    Staff.onSectionOpen("overview", loadOverview);
    Staff.onSectionOpen("staff", loadStaff);
    Staff.onSectionOpen("students", loadStudents);
    Staff.start();

    loadOverview();
});
