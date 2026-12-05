// HOSTELLINK STAFF LOGIN (admins and hostel managers)
document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("staffLoginForm");
    const feedback = document.getElementById("staffLoginFeedback");
    const button = document.getElementById("staffLoginButton");
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const role = form.dataset.role;


    // Show / hide password
    document.querySelectorAll(".password-toggle").forEach(function (toggle) {
        toggle.addEventListener("click", function () {
            const input = document.getElementById(toggle.dataset.target);
            const hidden = input.type === "password";

            input.type = hidden ? "text" : "password";
            toggle.textContent = hidden ? "Hide" : "Show";
        });
    });


    function showFeedback(message, type) {
        feedback.textContent = message;
        feedback.className = "form-feedback show " + type;
    }


    form.addEventListener("submit", async function (event) {
        event.preventDefault();

        const email = form.email.value.trim();
        const password = form.password.value;

        // Quick checks before bothering the server (the server checks again)
        if (email === "" || password === "") {
            showFeedback("Please enter your email and password.", "error");
            return;
        }

        if (!form.email.checkValidity()) {
            showFeedback("Please enter a valid email address.", "error");
            return;
        }

        button.disabled = true;
        button.textContent = "Logging in...";

        try {
            const response = await fetch("../../backend/routes/staff-auth.php", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify({ role: role, email: email, password: password })
            });

            const result = await response.json();

            if (!result.success) {
                showFeedback(result.message || "Login failed.", "error");
                form.password.value = "";
                return;
            }

            showFeedback("Login successful. Opening your dashboard...", "success");

            // Build the address ourselves instead of trusting a URL from the reply
            window.location.href = role === "admin"
                ? "../admin/dashboard.php"
                : "../manager/dashboard.php";

        } catch (error) {
            showFeedback("Could not reach the server. Please try again.", "error");
        } finally {
            button.disabled = false;
            button.textContent = "Log in";
        }
    });
});
