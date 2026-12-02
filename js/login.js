// HOSTELLINK LOGIN PAGE
document.addEventListener("DOMContentLoaded", function () {

    const loginForm = document.getElementById("loginForm");
    const feedback = document.getElementById("loginFeedback");
    const forgotPassword = document.getElementById("forgotPassword");

    const AUTH_URL = "../backend/routes/auth.php";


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


    // DISPLAY LOGIN FEEDBACK

    function showFeedback(message, type) {

        if (!feedback) return;

        feedback.textContent = message;
        feedback.className = "form-feedback show " + type;

    }


    // CLEAR LOGIN FEEDBACK

    function clearFeedback() {

        if (!feedback) return;

        feedback.textContent = "";
        feedback.className = "form-feedback";

    }


    // SEND REQUEST TO AUTHENTICATION ROUTE

    async function sendAuthRequest(data) {

        const response = await fetch(AUTH_URL, {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify(data)

        });

        let result;

        try {

            result = await response.json();

        } catch (error) {

            throw new Error(
                "The server returned an invalid response. Please try again."
            );

        }

        return {
            response: response,
            result: result
        };

    }


    // PASSWORD RESET WINDOW

    function createPasswordResetWindow() {

        // Prevent multiple reset windows
        if (document.getElementById("passwordResetOverlay")) {
            return;
        }

        // Create overlay
        const overlay = document.createElement("div");

        overlay.id = "passwordResetOverlay";

        overlay.innerHTML = `

            <div class="password-reset-modal"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="resetModalTitle">

                <button
                    type="button"
                    class="reset-close"
                    id="closeResetModal"
                    aria-label="Close password reset window">
                    &times;
                </button>

                <div class="reset-modal-content">

                    <div class="reset-icon">
                        &#128274;
                    </div>

                    <h2 id="resetModalTitle">
                        Reset Your Password
                    </h2>

                    <p class="reset-description">
                        Enter your registered university email address
                        to receive a password-reset code.
                    </p>

                    <form id="passwordResetForm">

                        <div class="reset-form-feedback"
                             id="resetFeedback"
                             role="status"
                             aria-live="polite">
                        </div>

                        <div class="reset-field">

                            <label for="resetEmail">
                                University Email
                            </label>

                            <input
                                type="email"
                                id="resetEmail"
                                name="email"
                                placeholder="Enter your university email"
                                autocomplete="email"
                                required>

                        </div>

                        <button
                            type="button"
                            id="requestResetCode"
                            class="reset-submit">
                            Send Reset Code
                        </button>

                        <div id="resetPasswordFields" hidden>

                            <div class="reset-divider"></div>

                            <p class="reset-instruction">
                                Enter the six-digit code sent to your email
                                and choose a new password.
                            </p>

                            <div class="reset-field">

                                <label for="resetOtp">
                                    Six-Digit Verification Code
                                </label>

                                <input
                                    type="text"
                                    id="resetOtp"
                                    name="otp"
                                    placeholder="Enter your six-digit code"
                                    inputmode="numeric"
                                    maxlength="6"
                                    autocomplete="one-time-code">

                            </div>

                            <div class="reset-field">

                                <label for="newResetPassword">
                                    New Password
                                </label>

                                <input
                                    type="password"
                                    id="newResetPassword"
                                    name="new_password"
                                    placeholder="Enter your new password"
                                    autocomplete="new-password">

                            </div>

                            <div class="reset-field">

                                <label for="confirmResetPassword">
                                    Confirm New Password
                                </label>

                                <input
                                    type="password"
                                    id="confirmResetPassword"
                                    name="confirm_password"
                                    placeholder="Confirm your new password"
                                    autocomplete="new-password">

                            </div>

                            <button
                                type="submit"
                                id="resetPasswordButton"
                                class="reset-submit">
                                Reset Password
                            </button>

                            <button
                                type="button"
                                id="resendResetCode"
                                class="reset-resend">
                                Send Another Code
                            </button>

                        </div>

                    </form>

                    <button
                        type="button"
                        id="backToLogin"
                        class="reset-back">
                        Back to Login
                    </button>

                </div>

            </div>

        `;

        document.body.appendChild(overlay);


        // ADD PASSWORD RESET STYLES

        const style = document.createElement("style");

        style.id = "passwordResetStyles";

        style.textContent = `

            #passwordResetOverlay {
                position: fixed;
                inset: 0;
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
                background: rgba(0, 0, 0, 0.65);
                overflow-y: auto;
            }

            .password-reset-modal {
                position: relative;
                width: 100%;
                max-width: 450px;
                max-height: 90vh;
                overflow-y: auto;
                background: #ffffff;
                border-radius: 14px;
                padding: 35px;
                box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
                animation: resetModalAppear 0.25s ease;
            }

            @keyframes resetModalAppear {
                from {
                    opacity: 0;
                    transform: translateY(15px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            .reset-close {
                position: absolute;
                top: 12px;
                right: 17px;
                border: none;
                background: transparent;
                font-size: 28px;
                color: #64748b;
                cursor: pointer;
            }

            .reset-modal-content {
                width: 100%;
            }

            .reset-icon {
                width: 55px;
                height: 55px;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 15px;
                border-radius: 50%;
                background: #eaf1ff;
                font-size: 25px;
            }

            .reset-modal-content h2 {
                margin: 0 0 10px;
                text-align: center;
                color: #102b46;
                font-size: 24px;
            }

            .reset-description {
                margin: 0 0 22px;
                color: #64748b;
                text-align: center;
                font-size: 14px;
                line-height: 1.6;
            }

            .reset-field {
                margin-bottom: 17px;
            }

            .reset-field label {
                display: block;
                margin-bottom: 7px;
                color: #334155;
                font-size: 14px;
                font-weight: 600;
            }

            .reset-field input {
                width: 100%;
                box-sizing: border-box;
                padding: 12px 13px;
                border: 1px solid #cbd5e1;
                border-radius: 7px;
                outline: none;
                font-size: 14px;
                transition: border-color 0.2s;
            }

            .reset-field input:focus {
                border-color: #2563eb;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            }

            .reset-submit {
                width: 100%;
                padding: 13px;
                border: none;
                border-radius: 7px;
                background: #102b46;
                color: #ffffff;
                font-size: 15px;
                font-weight: 600;
                cursor: pointer;
                transition: background 0.2s;
            }

            .reset-submit:hover {
                background: #1d456b;
            }

            .reset-submit:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }

            .reset-divider {
                height: 1px;
                margin: 24px 0;
                background: #e2e8f0;
            }

            .reset-instruction {
                margin: 0 0 17px;
                color: #64748b;
                font-size: 13px;
                line-height: 1.5;
            }

            .reset-resend {
                display: block;
                margin: 15px auto 0;
                padding: 5px;
                border: none;
                background: transparent;
                color: #2563eb;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
            }

            .reset-resend:disabled {
                color: #94a3b8;
                cursor: not-allowed;
            }

            .reset-back {
                display: block;
                margin: 20px auto 0;
                padding: 5px;
                border: none;
                background: transparent;
                color: #64748b;
                font-size: 14px;
                cursor: pointer;
            }

            .reset-back:hover,
            .reset-resend:hover:not(:disabled) {
                text-decoration: underline;
            }

            .reset-form-feedback {
                display: none;
                margin-bottom: 15px;
                padding: 11px;
                border-radius: 6px;
                font-size: 13px;
                line-height: 1.5;
            }

            .reset-form-feedback.show {
                display: block;
            }

            .reset-form-feedback.success {
                background: #dcfce7;
                color: #166534;
            }

            .reset-form-feedback.error {
                background: #fee2e2;
                color: #991b1b;
            }

            @media (max-width: 480px) {

                .password-reset-modal {
                    padding: 28px 20px;
                }

                .reset-modal-content h2 {
                    font-size: 21px;
                }

            }

        `;

        document.head.appendChild(style);


        // GET RESET FORM ELEMENTS

        const resetForm = document.getElementById("passwordResetForm");

        const resetEmail = document.getElementById("resetEmail");

        const requestButton = document.getElementById("requestResetCode");

        const resetFields = document.getElementById("resetPasswordFields");

        const resetFeedback = document.getElementById("resetFeedback");

        const resetButton = document.getElementById("resetPasswordButton");

        const resendButton = document.getElementById("resendResetCode");


        // RESET FEEDBACK

        function showResetFeedback(message, type) {

            resetFeedback.textContent = message;

            resetFeedback.className =
                "reset-form-feedback show " + type;

        }


        function clearResetFeedback() {

            resetFeedback.textContent = "";

            resetFeedback.className = "reset-form-feedback";

        }


        // CLOSE RESET WINDOW

        function closeResetWindow() {

            overlay.remove();

            const styles = document.getElementById(
                "passwordResetStyles"
            );

            if (styles) {
                styles.remove();
            }

        }


        document.getElementById("closeResetModal")
            .addEventListener("click", closeResetWindow);


        document.getElementById("backToLogin")
            .addEventListener("click", closeResetWindow);


        // Close when clicking outside the modal
        overlay.addEventListener("click", function (event) {

            if (event.target === overlay) {
                closeResetWindow();
            }

        });


        // Close using Escape key
        function handleEscape(event) {

            if (event.key === "Escape") {

                closeResetWindow();

                document.removeEventListener(
                    "keydown",
                    handleEscape
                );

            }

        }

        document.addEventListener("keydown", handleEscape);


        // REQUEST PASSWORD RESET CODE

        async function requestPasswordResetCode() {

            const email = resetEmail.value.trim();

            if (!email) {

                showResetFeedback(
                    "Please enter your university email address.",
                    "error"
                );

                resetEmail.focus();

                return;
            }

            if (!resetEmail.checkValidity()) {

                showResetFeedback(
                    "Please enter a valid email address.",
                    "error"
                );

                resetEmail.focus();

                return;
            }

            requestButton.disabled = true;

            requestButton.textContent = "Sending Code...";

            clearResetFeedback();

            try {

                const { result } = await sendAuthRequest({

                    action: "forgot_password",
                    email: email

                });

                if (result.success) {

                    showResetFeedback(
                        result.message,
                        "success"
                    );

                    resetFields.hidden = false;

                    resetEmail.readOnly = true;

                    requestButton.hidden = true;

                    document.getElementById("resetOtp").focus();

                } else {

                    showResetFeedback(
                        result.message || "Unable to request a reset code.",
                        "error"
                    );

                }

            } catch (error) {

                showResetFeedback(
                    error.message || "Unable to connect to the server.",
                    "error"
                );

                console.error("Password reset request error:", error);

            } finally {

                requestButton.disabled = false;

                requestButton.textContent = "Send Reset Code";

            }

        }


        requestButton.addEventListener(
            "click",
            requestPasswordResetCode
        );


        // RESEND PASSWORD RESET CODE

        resendButton.addEventListener("click", async function () {

            const email = resetEmail.value.trim();

            resendButton.disabled = true;

            resendButton.textContent = "Sending...";

            clearResetFeedback();

            try {

                const { result } = await sendAuthRequest({

                    action: "forgot_password",
                    email: email

                });

                if (result.success) {

                    showResetFeedback(
                        result.message,
                        "success"
                    );

                } else {

                    showResetFeedback(
                        result.message || "Unable to resend the reset code.",
                        "error"
                    );

                }

            } catch (error) {

                showResetFeedback(
                    error.message || "Unable to connect to the server.",
                    "error"
                );

                console.error("Password reset resend error:", error);

            } finally {

                resendButton.disabled = false;

                resendButton.textContent = "Send Another Code";

            }

        });


        // RESET PASSWORD FORM SUBMISSION

        resetForm.addEventListener("submit", async function (event) {

            event.preventDefault();

            const email = resetEmail.value.trim();

            const otp = document.getElementById("resetOtp").value.trim();

            const newPassword = document.getElementById(
                "newResetPassword"
            ).value;

            const confirmPassword = document.getElementById(
                "confirmResetPassword"
            ).value;


            // Validate OTP
            if (!/^[0-9]{6}$/.test(otp)) {

                showResetFeedback(
                    "Please enter the six-digit code sent to your email.",
                    "error"
                );

                return;
            }


            // Validate password
            if (
                newPassword.length < 8 ||
                !/[A-Z]/.test(newPassword) ||
                !/[a-z]/.test(newPassword) ||
                !/[0-9]/.test(newPassword)
            ) {

                showResetFeedback(
                    "Your password must contain at least 8 characters, including uppercase, lowercase and a number.",
                    "error"
                );

                return;
            }


            // Confirm passwords
            if (newPassword !== confirmPassword) {

                showResetFeedback(
                    "Your passwords do not match.",
                    "error"
                );

                return;
            }


            resetButton.disabled = true;

            resetButton.textContent = "Resetting Password...";

            clearResetFeedback();


            try {

                const { result } = await sendAuthRequest({

                    action: "reset_password",
                    email: email,
                    otp: otp,
                    new_password: newPassword,
                    confirm_password: confirmPassword

                });


                if (result.success) {

                    showResetFeedback(
                        "Your password has been changed successfully. You can now log in with your new password.",
                        "success"
                    );

                    // Clear sensitive form values
                    document.getElementById("resetOtp").value = "";

                    document.getElementById(
                        "newResetPassword"
                    ).value = "";

                    document.getElementById(
                        "confirmResetPassword"
                    ).value = "";

                    resetButton.textContent = "Password Changed";

                    // Return student to login
                    setTimeout(function () {

                        closeResetWindow();

                        if (feedback) {

                            showFeedback(
                                "Password changed successfully. Please log in with your new password.",
                                "success"
                            );

                        }

                        if (loginForm) {

                            loginForm.reset();

                        }

                        const loginEmail = document.getElementById(
                            "loginEmail"
                        );

                        if (loginEmail) {

                            loginEmail.value = email;

                            loginEmail.focus();

                        }

                        const loginPassword = document.getElementById(
                            "loginPassword"
                        );

                        if (loginPassword) {
                            loginPassword.value = "";
                        }

                    }, 1800);

                } else {

                    showResetFeedback(
                        result.message || "Password reset failed. Please try again.",
                        "error"
                    );

                }

            } catch (error) {

                showResetFeedback(
                    error.message || "Unable to connect to the server.",
                    "error"
                );

                console.error("Password reset error:", error);

            } finally {

                if (resetButton.textContent !== "Password Changed") {

                    resetButton.disabled = false;

                    resetButton.textContent = "Reset Password";

                }

            }

        });


        // Put cursor in email field
        resetEmail.focus();

    }


    // FORGOT PASSWORD LINK

    if (forgotPassword) {

        forgotPassword.addEventListener("click", function (event) {

            event.preventDefault();

            createPasswordResetWindow();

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

            clearFeedback();


            // GET LOGIN FIELDS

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


            if (!emailInput.checkValidity()) {

                if (submitButton) {
                    submitButton.disabled = false;
                }

                showFeedback(
                    "Please enter a valid email address.",
                    "error"
                );

                return;
            }


            // SEND LOGIN REQUEST

            try {

                const { result } = await sendAuthRequest({

                    action: "login",
                    email: email,
                    password: password

                });


                if (result.success) {

                    // Check that CSRF token was received
                    if (
                        !result.csrf_token ||
                        typeof result.csrf_token !== "string"
                    ) {

                        if (submitButton) {
                            submitButton.disabled = false;
                        }

                        showFeedback(
                            "Login succeeded, but security verification failed. Please try again.",
                            "error"
                        );

                        return;
                    }


                    // Store CSRF token
                    sessionStorage.setItem(
                        "csrf_token",
                        result.csrf_token
                    );


                    showFeedback(
                        "Login successful! Redirecting to your dashboard...",
                        "success"
                    );


                    // Redirect to student dashboard
                    window.location.href = "student/dashboard.php";


                } else {

                    if (submitButton) {
                        submitButton.disabled = false;
                    }

                    showFeedback(
                        result.message || "Login failed. Please try again.",
                        "error"
                    );

                }

            } catch (error) {

                if (submitButton) {
                    submitButton.disabled = false;
                }

                showFeedback(
                    error.message || "Unable to connect to the server. Please try again.",
                    "error"
                );

                console.error("Login error:", error);

            }

        });

    }

});