// HOSTELLINK LOGIN PAGE

document.addEventListener("DOMContentLoaded", function () {

    const loginForm = document.getElementById("loginForm");
    const feedback = document.getElementById("loginFeedback");
    const forgotPassword = document.getElementById("forgotPassword");


    // SHOW / HIDE PASSWORD

    document.querySelectorAll(".password-toggle").forEach(function (button) {

        button.addEventListener("click", function () {

            const target = document.getElementById(button.dataset.target);

            if (!target) return;

            if (target.type === "password") {
                target.type = "text";
                button.textContent = "Hide";
            } else {
                target.type = "password";
                button.textContent = "Show";
            }

        });

    });


    // DISPLAY FEEDBACK

    function showFeedback(message, type) {

        if (!feedback) return;

        feedback.textContent = message;
        feedback.className = "form-feedback show " + type;

    }


    // FORGOT PASSWORD

    if (forgotPassword) {

        forgotPassword.addEventListener("click", function (event) {

            event.preventDefault();

            showFeedback(
                "Password reset is not available yet. Please check back later.",
                "error"
            );

        });

    }


    // LOGIN FORM

    if (loginForm) {

        loginForm.addEventListener("submit", async function (event) {

            event.preventDefault();

            const submitButton = loginForm.querySelector(
                'button[type="submit"]'
            );

            if (submitButton) {
                submitButton.disabled = true;
            }

            if (feedback) {
                feedback.className = "form-feedback";
            }

            // GET LOGIN DETAILS

            const emailInput = document.getElementById("loginEmail");
            const passwordInput = document.getElementById("loginPassword");

            if (!emailInput || !passwordInput) {

                if (submitButton) {
                    submitButton.disabled = false;
                }

                showFeedback(
                    "Login form fields could not be found.",
                    "error"
                );

                return;
            }

            const email = emailInput.value.trim();
            const password = passwordInput.value;

            // CHECK EMPTY FIELDS

            if (!email || !password) {

                if (submitButton) {
                    submitButton.disabled = false;
                }

                showFeedback(
                    "Please enter your email and password.",
                    "error"
                );

                return;
            }

            try {

                const response = await fetch(
                    "../backend/routes/auth.php",
                    {
                        method: "POST",

                        headers: {
                            "Content-Type": "application/json"
                        },

                        body: JSON.stringify({
                            action: "login",
                            email: email,
                            password: password
                        })
                    }
                );

                const result = await response.json();

                if (result.success) {

                    // CHECK THAT THE CSRF TOKEN WAS RECEIVED

                    if (!result.csrf_token) {

                        if (submitButton) {
                            submitButton.disabled = false;
                        }

                        showFeedback(
                            "Login succeeded, but security verification failed. Please try again.",
                            "error"
                        );

                        return;
                    }

                    // STORE CSRF TOKEN

                    sessionStorage.setItem(
                        "csrf_token",
                        result.csrf_token
                    );

                    showFeedback(
                        "Login successful! Redirecting to your dashboard...",
                        "success"
                    );

                    setTimeout(function () {

                        window.location.href = "student/dashboard.php";

                    }, 1000);

                } else {

                    // RE-ENABLE BUTTON AFTER FAILED LOGIN

                    if (submitButton) {
                        submitButton.disabled = false;
                    }

                    showFeedback(
                        result.message || "Login failed. Please try again.",
                        "error"
                    );

                }

            } catch (error) {

                // RE-ENABLE BUTTON AFTER AN ERROR

                if (submitButton) {
                    submitButton.disabled = false;
                }

                showFeedback(
                    "Unable to connect to the server. Please try again.",
                    "error"
                );

                console.error("Login error:", error);

            }

        });

    }

});
