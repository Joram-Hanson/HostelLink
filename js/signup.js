// HOSTELLINK STUDENT REGISTRATION
// Connected to the PHP registration backend.

document.addEventListener("DOMContentLoaded", function () {

    const signupForm = document.getElementById("signupForm");
    const passwordInput = document.getElementById("signupPassword");
    const confirmPassword = document.getElementById("confirmPassword");
    const passwordMatch = document.getElementById("passwordMatch");
    const feedback = document.getElementById("signupFeedback");
    const termsLink = document.getElementById("termsLink");
    const submitButton = document.getElementById("signupSubmit");

    const API_URL = "../backend/routes/auth.php";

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
                "The HostelLink Terms of Use will be published before registration goes live.",
                "error"
            );

        });

    }

    // REGISTRATION FORM SUBMISSION

    signupForm.addEventListener("submit", async function (event) {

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

        // GET FORM VALUES

        const formData = {
            action: "register",

            first_name: document.getElementById("firstName").value.trim(),

            middle_name: document.getElementById("middleName").value.trim(),

            last_name: document.getElementById("lastName").value.trim(),

            university: document.getElementById("university").value,

            study_level: document.getElementById("studyLevel").value,

            phone: document.getElementById("phone").value.trim(),

            email: document.getElementById("signupEmail").value.trim(),

            password: passwordInput.value
        };

        // DISABLE BUTTON WHILE REQUEST IS PROCESSING

        submitButton.disabled = true;
        submitButton.textContent = "Creating account...";

        try {

            const response = await fetch(API_URL, {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify(formData)

            });

            const result = await response.json();

            if (!response.ok || !result.success) {

                showFeedback(
                    result.message || "Registration failed. Please try again.",
                    "error"
                );

                return;
            }

            showFeedback(
                result.message,
                "success"
            );

            signupForm.reset();

            checkPasswordRules("");
            checkPasswordMatch();

        } catch (error) {

            console.error("HostelLink registration error:", error);

            showFeedback(
                "Unable to connect to the server. Please make sure XAMPP Apache and MySQL are running.",
                "error"
            );

        } finally {

            submitButton.disabled = false;
            submitButton.textContent = "Create account";

        }

    });

});
