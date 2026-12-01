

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

        feedback.textContent = message;
        feedback.className = "form-feedback show " + type;

    }

    // FORGOT PASSWORD

    forgotPassword.addEventListener("click", function (event) {

        event.preventDefault();

        showFeedback(
            "Password reset will be available once we connect the backend and email verification.",
            "error"
        );

    });

    // LOGIN FORM

    loginForm.addEventListener("submit", function (event) {

        event.preventDefault();

        feedback.className = "form-feedback";

        showFeedback(
            "Your details have been entered. Actual login will be activated when we connect PHP and MySQL authentication.",
            "success"
        );

    });

});
