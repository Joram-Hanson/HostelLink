// HOSTELLINK SAVED HOSTELS AND TOUR REQUESTS (Member 3)
//
// Loaded on the university pages and every hostel page.
//  - University pages: the ♡ on each hostel card saves or removes the hostel.
//  - Hostel pages: adds a "Save hostel" button under the hostel name, and
//    sends the "Tour This Hostel" form to the server instead of the old demo alert.
//
// The hostel pages each have their own script with a demo alert for the tour
// form. Rather than edit all 25 of them, this file catches the form submit
// first (capture phase) and stops the demo handler from running.

(function () {

    const ROUTES = "../../backend/routes/";
    const LOGIN_PAGE = "../login.html";

    let savedIds = new Set();
    let loggedIn = false;
    let catalogue = null;


    // ---------- Helpers ----------

    function csrfToken() {
        try {
            return sessionStorage.getItem("csrf_token") || "";
        } catch (error) {
            return "";
        }
    }

    function askToLogIn(message) {
        if (confirm(message + "\n\nGo to the login page now?")) {
            window.location.href = LOGIN_PAGE;
        }
    }

    async function postJson(route, data) {
        const response = await fetch(ROUTES + route, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken()
            },
            body: JSON.stringify(data)
        });

        let result = {};
        try {
            result = await response.json();
        } catch (error) {
            result = { success: false, message: "Something went wrong. Please try again." };
        }

        return { status: response.status, result: result };
    }

    // Same rule the hostel pages use to turn their file name into a slug
    function slugFromPage() {
        const filename = decodeURIComponent(window.location.pathname.split("/").pop());
        return filename.replace(/\.html$/i, "").toLowerCase()
            .replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
    }

    // id, name and slug of every hostel, so cards can be matched by name
    async function loadCatalogue() {
        if (catalogue) return catalogue;

        const response = await fetch("../../backend/api/hostels.php");
        const result = await response.json();
        catalogue = result.data || [];
        return catalogue;
    }

    async function findHostelIdByName(name) {
        const list = await loadCatalogue();
        const wanted = name.trim().toLowerCase();
        const hostel = list.find(function (item) {
            return item.name.trim().toLowerCase() === wanted;
        });
        return hostel ? hostel.id : null;
    }

    // Which hostels this student has saved (empty if not logged in)
    async function loadSavedIds() {
        try {
            const response = await fetch(ROUTES + "saved-hostels.php", { credentials: "same-origin" });

            if (response.status === 401) {
                loggedIn = false;
                return;
            }

            const result = await response.json();
            loggedIn = result.success === true;
            savedIds = new Set((result.ids || []).map(Number));
        } catch (error) {
            loggedIn = false;
        }
    }

    // Save or unsave. Returns the new saved state, or null if it didn't work.
    async function toggleSaved(hostelId) {
        if (!loggedIn || !csrfToken()) {
            askToLogIn("Log in as a student to save hostels.");
            return null;
        }

        const saving = !savedIds.has(hostelId);
        const { status, result } = await postJson("saved-hostels.php", {
            action: saving ? "save" : "remove",
            hostel_id: hostelId
        });

        if (status === 401 || status === 403) {
            askToLogIn("Your session has ended. Please log in again to save hostels.");
            return null;
        }

        if (!result.success) {
            alert(result.message || "Could not update your saved hostels.");
            return null;
        }

        if (saving) {
            savedIds.add(hostelId);
        } else {
            savedIds.delete(hostelId);
        }

        return saving;
    }


    // ---------- University pages: ♡ on the hostel cards ----------

    function paintHearts() {
        if (!catalogue) return;

        document.querySelectorAll(".hostel-card .favorite-btn").forEach(function (button) {
            const name = button.closest(".hostel-card").querySelector("h3")?.textContent || "";
            const hostel = catalogue.find(function (item) {
                return item.name.trim().toLowerCase() === name.trim().toLowerCase();
            });
            const saved = hostel ? savedIds.has(Number(hostel.id)) : false;

            button.classList.toggle("is-favorite", saved);
            const heart = saved ? "♥" : "♡";
            if (button.textContent !== heart) button.textContent = heart;
        });
    }

    async function setUpCardHearts() {
        // Catch the click before the card's own "just change colour" handler
        document.addEventListener("click", async function (event) {
            const button = event.target.closest(".hostel-card .favorite-btn");
            if (!button) return;

            event.stopPropagation();
            event.preventDefault();

            const name = button.closest(".hostel-card").querySelector("h3")?.textContent || "";
            const hostelId = await findHostelIdByName(name);

            if (!hostelId) {
                alert("Sorry, this hostel can't be saved right now.");
                return;
            }

            button.disabled = true;
            const saved = await toggleSaved(Number(hostelId));
            button.disabled = false;

            if (saved !== null) {
                paintHearts();
            }
        }, true);

        await Promise.all([loadCatalogue().catch(function () { catalogue = []; }), loadSavedIds()]);
        paintHearts();

        // The cards are redrawn every time the search or filters change
        const grid = document.getElementById("hostelGrid") || document.body;
        let queued = false;

        new MutationObserver(function () {
            if (queued) return;
            queued = true;
            requestAnimationFrame(function () {
                queued = false;
                paintHearts();
            });
        }).observe(grid, { childList: true, subtree: true });
    }


    // ---------- Hostel pages: save button and tour form ----------

    let pageHostelId = null;

    async function loadPageHostelId() {
        if (pageHostelId) return pageHostelId;

        const response = await fetch("../../backend/api/hostels.php?slug=" + encodeURIComponent(slugFromPage()));
        const result = await response.json();
        pageHostelId = result.data ? Number(result.data.id) : null;
        return pageHostelId;
    }

    function paintSaveButton(button) {
        const saved = savedIds.has(pageHostelId);
        button.classList.toggle("is-saved", saved);
        button.textContent = saved ? "♥ Saved" : "♡ Save hostel";
    }

    async function setUpSaveButton() {
        const title = document.querySelector(".hostel-title");
        if (!title) return;

        const button = document.createElement("button");
        button.type = "button";
        button.className = "save-hostel-button";
        button.textContent = "♡ Save hostel";
        title.after(button);

        await Promise.all([loadPageHostelId().catch(function () { return null; }), loadSavedIds()]);

        if (!pageHostelId) {
            button.remove();
            return;
        }

        paintSaveButton(button);

        button.addEventListener("click", async function () {
            button.disabled = true;
            const saved = await toggleSaved(pageHostelId);
            button.disabled = false;

            if (saved !== null) {
                paintSaveButton(button);
            }
        });
    }

    function setUpTourForm() {
        const form = document.getElementById("tourForm");
        if (!form) return;

        const status = document.createElement("p");
        status.className = "tour-status";
        status.setAttribute("role", "status");
        form.after(status);

        function showStatus(message, ok) {
            status.textContent = message;
            status.className = "tour-status " + (ok ? "ok" : "error");
        }

        // Runs before the page's own demo handler and stops it
        window.addEventListener("submit", async function (event) {
            if (event.target !== form) return;

            event.preventDefault();
            event.stopPropagation();

            const date = document.getElementById("tourDate").value;
            const activeTime = form.querySelector(".time-option.active");
            const message = document.getElementById("tourMessage").value.trim();

            if (!date) {
                showStatus("Please pick a day for your visit.", false);
                return;
            }

            if (!activeTime) {
                showStatus("Please choose a preferred time.", false);
                return;
            }

            await loadSavedIds();

            if (!loggedIn || !csrfToken()) {
                showStatus("Please log in as a student to request a tour.", false);
                askToLogIn("Log in as a student to request a tour.");
                return;
            }

            const hostelId = await loadPageHostelId().catch(function () { return null; });

            if (!hostelId) {
                showStatus("Sorry, tours for this hostel can't be requested right now.", false);
                return;
            }

            const submitButton = form.querySelector('[type="submit"]');
            submitButton.disabled = true;

            const { status: code, result } = await postJson("tours.php", {
                action: "create",
                hostel_id: hostelId,
                tour_date: date,
                preferred_time: activeTime.textContent.trim().toLowerCase(),
                message: message
            });

            submitButton.disabled = false;

            if (code === 401 || code === 403) {
                showStatus("Your session has ended. Please log in again.", false);
                return;
            }

            showStatus(result.message || "Something went wrong.", result.success === true);

            if (result.success) {
                form.reset();
                form.querySelectorAll(".time-option").forEach(function (button) {
                    button.classList.remove("active");
                });
            }
        }, true);
    }


    // ---------- Start ----------

    document.addEventListener("DOMContentLoaded", function () {
        if (document.getElementById("tourForm")) {
            setUpSaveButton();
            setUpTourForm();
        } else if (document.getElementById("hostelGrid")) {
            setUpCardHearts();
        }
    });
})();
