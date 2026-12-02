// HOSTELLINK STUDENT REGISTRATION
// Registration, OTP email verification and OTP resend.

document.addEventListener("DOMContentLoaded", function () {

    // MAIN REGISTRATION ELEMENTS

    const signupForm = document.getElementById("signupForm");
    const passwordInput = document.getElementById("signupPassword");
    const confirmPassword = document.getElementById("confirmPassword");
    const passwordMatch = document.getElementById("passwordMatch");
    const feedback = document.getElementById("signupFeedback");
    const termsLink = document.getElementById("termsLink");
    const submitButton = document.getElementById("signupSubmit");

    // OTP ELEMENTS

    const otpModal = document.getElementById("otpModal");
    const otpForm = document.getElementById("otpForm");
    const otpInput = document.getElementById("otpCode");
    const otpEmailDisplay = document.getElementById("otpEmailDisplay");
    const otpFeedback = document.getElementById("otpFeedback");
    const verifyOtpButton = document.getElementById("verifyOtpButton");
    const resendOtpButton = document.getElementById("resendOtpButton");

    const API_URL = "../backend/routes/auth.php";

    let registeredEmail = "";
    let otpVerified = false;
    let resendCountdownInterval = null;

    // CHECK REQUIRED HTML ELEMENTS

    if (
        !signupForm ||
        !passwordInput ||
        !confirmPassword ||
        !passwordMatch ||
        !feedback ||
        !submitButton ||
        !otpModal ||
        !otpForm ||
        !otpInput ||
        !otpEmailDisplay ||
        !otpFeedback ||
        !verifyOtpButton ||
        !resendOtpButton
    ) {

        console.error(
            "HostelLink signup error: One or more required HTML elements are missing."
        );

        return;
    }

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

    // FEEDBACK MESSAGES

    function showFeedback(message, type) {

        feedback.textContent = message;
        feedback.className = "form-feedback show " + type;

    }

    function showOtpFeedback(message, type) {

        otpFeedback.textContent = message;
        otpFeedback.className = "form-feedback show " + type;

    }

    // OTP RESEND COUNTDOWN

    function startResendCountdown(seconds = 60) {

        if (resendCountdownInterval) {
            clearInterval(resendCountdownInterval);
        }

        let remaining = seconds;

        resendOtpButton.disabled = true;
        resendOtpButton.textContent = `Resend code in ${remaining}s`;

        resendCountdownInterval = setInterval(function () {

            remaining--;

            if (remaining <= 0) {

                clearInterval(resendCountdownInterval);
                resendCountdownInterval = null;

                if (!otpVerified) {
                    resendOtpButton.disabled = false;
                    resendOtpButton.textContent = "Resend code";
                }

                return;
            }

            resendOtpButton.textContent = `Resend code in ${remaining}s`;

        }, 1000);

    }

    // OPEN OTP POPUP

    function openOtpPopup(email) {

        registeredEmail = email;
        otpVerified = false;

        otpEmailDisplay.textContent = email;

        otpFeedback.textContent = "";
        otpFeedback.className = "form-feedback";

        otpInput.value = "";
        otpInput.disabled = false;

        verifyOtpButton.disabled = false;
        verifyOtpButton.textContent = "Verify email";

        otpModal.hidden = false;
        otpModal.setAttribute("aria-hidden", "false");

        document.body.style.overflow = "hidden";

        startResendCountdown(60);

        otpInput.focus();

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

        if (submitButton.disabled) {
            return;
        }

        feedback.className = "form-feedback";

        // CHECK PASSWORD REQUIREMENTS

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

        // CHECK PASSWORD MATCH

        if (!passwordsMatch) {

            showFeedback(
                "Your passwords do not match. Please check them.",
                "error"
            );

            confirmPassword.focus();
            return;

        }

        // CHECK TERMS AGREEMENT

        const termsCheckbox = document.getElementById("terms");

        if (!termsCheckbox || !termsCheckbox.checked) {

            showFeedback(
                "Please agree to the Terms of Use before continuing.",
                "error"
            );

            return;

        }

        // COLLECT REGISTRATION DATA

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

        // DISABLE SUBMIT BUTTON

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

            // HANDLE REGISTRATION FAILURE

            if (!response.ok || !result.success) {

                showFeedback(
                    result.message || "Registration failed. Please try again.",
                    "error"
                );

                return;

            }

            // REGISTRATION SUCCESSFUL

            showFeedback(
                "Your account has been created. Please verify your email.",
                "success"
            );

            openOtpPopup(formData.email);

        } catch (error) {

            console.error(
                "HostelLink registration error:",
                error
            );

            showFeedback(
                "Unable to connect to the server. Please make sure XAMPP Apache and MySQL are running.",
                "error"
            );

        } finally {

            submitButton.disabled = false;
            submitButton.textContent = "Create account";

        }

    });

    // VERIFY OTP

    otpForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        if (verifyOtpButton.disabled || otpVerified) {
            return;
        }

        const otp = otpInput.value.trim();

        // CHECK OTP FORMAT

        if (!/^[0-9]{6}$/.test(otp)) {

            showOtpFeedback(
                "Please enter a valid six-digit verification code.",
                "error"
            );

            otpInput.focus();
            return;

        }

        // DISABLE VERIFICATION BUTTON

        verifyOtpButton.disabled = true;
        verifyOtpButton.textContent = "Verifying...";

        try {

            const response = await fetch(API_URL, {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify({

                    action: "verify_otp",
                    email: registeredEmail,
                    otp: otp

                })

            });

            const result = await response.json();

            // HANDLE VERIFICATION FAILURE

            if (!response.ok || !result.success) {

                showOtpFeedback(
                    result.message || "Incorrect or expired verification code.",
                    "error"
                );

                return;

            }

            // OTP VERIFICATION SUCCESSFUL

            otpVerified = true;

            if (resendCountdownInterval) {
                clearInterval(resendCountdownInterval);
                resendCountdownInterval = null;
            }

            resendOtpButton.disabled = true;
            resendOtpButton.textContent = "Email verified";

            showOtpFeedback(
                "Your email has been successfully verified! You can now log in.",
                "success"
            );

            otpInput.disabled = true;

            verifyOtpButton.textContent = "Go to login";
            verifyOtpButton.disabled = false;

        } catch (error) {

            console.error(
                "HostelLink OTP verification error:",
                error
            );

            showOtpFeedback(
                "Unable to connect to the server. Please try again.",
                "error"
            );

        } finally {

            if (!otpVerified) {

                verifyOtpButton.disabled = false;
                verifyOtpButton.textContent = "Verify email";

            }

        }

    });

    // GO TO LOGIN AFTER SUCCESSFUL VERIFICATION

    verifyOtpButton.addEventListener("click", function () {

        if (otpVerified) {
            window.location.href = "login.html";
        }

    });

    // RESEND OTP

    resendOtpButton.addEventListener("click", async function () {

        if (otpVerified || resendOtpButton.disabled) {
            return;
        }

        resendOtpButton.disabled = true;
        resendOtpButton.textContent = "Sending...";

        try {

            const response = await fetch(API_URL, {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify({

                    action: "resend_otp",
                    email: registeredEmail

                })

            });

            const result = await response.json();

            // HANDLE RESEND FAILURE

            if (!response.ok || !result.success) {

                showOtpFeedback(
                    result.message || "Unable to resend your verification code.",
                    "error"
                );

                if (/wait|60 seconds|cooldown/i.test(result.message || "")) {

                    startResendCountdown(60);

                } else {

                    resendOtpButton.disabled = false;
                    resendOtpButton.textContent = "Resend code";

                }

                return;
            }

            // RESEND SUCCESSFUL

            showOtpFeedback(
                result.message || "A new verification code has been sent to your email.",
                "success"
            );

            startResendCountdown(60);

        } catch (error) {

            console.error(
                "HostelLink resend OTP error:",
                error
            );

            showOtpFeedback(
                "Unable to connect to the server. Please try again.",
                "error"
            );

            resendOtpButton.disabled = false;
            resendOtpButton.textContent = "Resend code";

        }

    });

    // ACCEPT ONLY NUMBERS IN OTP INPUT

    otpInput.addEventListener("input", function () {

        otpInput.value = otpInput.value
            .replace(/[^0-9]/g, "")
            .slice(0, 6);

    });

});
