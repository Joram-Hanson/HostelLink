

// HOSTELLINK SIGNUP PAGE


document.addEventListener("DOMContentLoaded", function () {

    const signupForm = document.getElementById("signupForm");
    const passwordInput = document.getElementById("signupPassword");
    const confirmPassword = document.getElementById("confirmPassword");
    const passwordMatch = document.getElementById("passwordMatch");
    const feedback = document.getElementById("signupFeedback");
    const termsLink = document.getElementById("termsLink");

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

    // PASSWORD REQUIREMENTS

    function checkPasswordRules(password) {

        const rules = {
            length: password.length >= 8,
            uppercase: /[A-Z]/.test(password),
            lowercase: /[a-z]/.test(password),
            number: /[0-9]/.test(password)
        };

        Object.keys(rules).forEach(function (rule) {

            const element = document.querySelector(
                '[data-rule="' + rule + '"]'
            );

            if (!element) return;

            if (rules[rule]) {
                element.classList.add("valid");
                element.textContent = "✓ " + getRuleText(rule);
            } else {
                element.classList.remove("valid");
                element.textContent = "○ " + getRuleText(rule);
            }

        });

        return Object.values(rules).every(Boolean);
    }

    function getRuleText(rule) {

        const messages = {
            length: "At least 8 characters",
            uppercase: "An uppercase letter",
            lowercase: "A lowercase letter",
            number: "A number"
        };

        return messages[rule];
    }

    // CHECK PASSWORD WHILE TYPING

    passwordInput.addEventListener("input", function () {

        checkPasswordRules(passwordInput.value);
        checkPasswordMatch();

    });

    // CHECK PASSWORD MATCH

    function checkPasswordMatch() {

        if (!confirmPassword.value) {
            passwordMatch.textContent = "";
            passwordMatch.className = "password-match";
            return false;
        }

        if (passwordInput.value === confirmPassword.value) {
            passwordMatch.textContent = "Passwords match.";
            passwordMatch.className = "password-match match";
            return true;
        }

        passwordMatch.textContent = "Passwords do not match.";
        passwordMatch.className = "password-match no-match";
        return false;
    }

    confirmPassword.addEventListener("input", checkPasswordMatch);

    // FEEDBACK MESSAGE

    function showFeedback(message, type) {

        feedback.textContent = message;
        feedback.className = "form-feedback show " + type;

    }

    // TERMS LINK

    if (termsLink) {
        termsLink.addEventListener("click", function (event) {
            event.preventDefault();

            showFeedback(
                "The HostelLink Terms of Use will be added before the authentication system goes live.",
                "error"
            );
        });
    }

    // SIGNUP FORM SUBMISSION

    signupForm.addEventListener("submit", function (event) {

        event.preventDefault();

        feedback.className = "form-feedback";

        const passwordIsValid = checkPasswordRules(passwordInput.value);
        const passwordsMatch = checkPasswordMatch();

        if (!passwordIsValid) {
            showFeedback(
                "Please make sure your password meets all four requirements.",
                "error"
            );
            passwordInput.focus();
            return;
        }

        if (!passwordsMatch) {
            showFeedback(
                "Your passwords do not match. Please check them.",
                "error"
            );
            confirmPassword.focus();
            return;
        }

        if (!document.getElementById("terms").checked) {
            showFeedback(
                "Please agree to the Terms of Use before continuing.",
                "error"
            );
            return;
        }

        showFeedback(
            "Your details have passed the frontend checks. Account creation and email verification will be connected when we build the backend.",
            "success"
        );

    });

});
