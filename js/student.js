document.addEventListener("DOMContentLoaded", function () {
    // Get the student's CSRF token
    function getCsrfToken() {
        return sessionStorage.getItem("csrf_token");
    }

    const navigationLinks = document.querySelectorAll(".nav-link");
    const dashboardSections = document.querySelectorAll(".dashboard-section");
    const actionButtons = document.querySelectorAll("[data-go]");

    const logoutForm = document.getElementById("logoutForm");
    const logoutCsrfToken = document.getElementById("logoutCsrfToken");

    // Add the CSRF token to the logout form
    if (logoutForm && logoutCsrfToken) {

        const csrfToken = getCsrfToken();

        if (csrfToken) {
            logoutCsrfToken.value = csrfToken;
        } else {
            logoutForm.addEventListener("submit", function (event) {
                event.preventDefault();
                alert("Your security token is missing. Please log in again.");
            });
        }
    }

    // Display success and error messages
    function showMessage(element, message, success = false) {

        if (!element) return;

        element.textContent = message;
        element.classList.remove("success-message", "error-message");

        if (message) {
            element.classList.add(
                success ? "success-message" : "error-message"
            );
        }
    }

    // Send a secure request to the student route
    async function sendStudentRequest(data) {

        const token = getCsrfToken();

        if (!token) {
            throw new Error("Your security token is missing. Please log in again.");
        }

        const response = await fetch("../../backend/routes/student.php", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": token
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (response.status === 401) {
            sessionStorage.removeItem("csrf_token");
            window.location.href = "../login.html";
            throw new Error("Your session has expired.");
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || "The request could not be completed.");
        }

        return result;
    }

    // Load and display the student's profile
    let currentStudent = null;

    async function loadStudentProfile() {

        const profileMessage = document.getElementById("profileMessage");

        try {

            const response = await fetch(
                "../../backend/routes/student.php",
                {
                    method: "GET",
                    credentials: "same-origin",
                    headers: {
                        "Accept": "application/json"
                    }
                }
            );

            const result = await response.json();

            if (response.status === 401) {
                sessionStorage.removeItem("csrf_token");
                window.location.href = "../login.html";
                return;
            }

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Unable to load your profile.");
            }

            currentStudent = result.student;

            displayStudentProfile(currentStudent);

            showMessage(
                profileMessage,
                "Your profile information is up to date.",
                true
            );

        } catch (error) {

            console.error("Student profile error:", error);

            showMessage(
                profileMessage,
                error.message || "Unable to load your profile."
            );
        }
    }

    // Display the student's information on the dashboard
    function displayStudentProfile(student) {

        const fullName = [
            student.first_name,
            student.middle_name,
            student.last_name
        ].filter(Boolean).join(" ");

        const firstName = student.first_name || "Student";
        const initial = firstName.charAt(0).toUpperCase();

        const welcomeName = document.getElementById("welcomeName");

        if (welcomeName) {
            welcomeName.textContent = firstName;
        }

        const headerName = document.getElementById("headerStudentName");

        if (headerName) {
            headerName.textContent = fullName;
        }

        ["studentAvatar", "profileAvatar"].forEach(function (id) {

            const avatar = document.getElementById(id);

            if (avatar) {
                avatar.textContent = initial;
            }
        });

        const profileName = document.getElementById("profileName");

        if (profileName) {
            profileName.textContent = fullName;
        }

        const fields = {
            studentUniversity: student.university,
            studentStudyLevel: student.study_level,
            studentEmail: student.email,
            studentPhone: student.phone || "Not provided"
        };

        Object.entries(fields).forEach(function ([id, value]) {

            const element = document.getElementById(id);

            if (element) {
                element.textContent = value || "Not provided";
            }
        });
    }

    // Control dashboard navigation
    function showSection(sectionId) {

        const selectedSection = document.getElementById(sectionId);

        if (!selectedSection) return;

        dashboardSections.forEach(function (section) {
            section.classList.remove("active");
        });

        navigationLinks.forEach(function (link) {
            link.classList.remove("active");
        });

        selectedSection.classList.add("active");

        const selectedLink = document.querySelector(
            `.nav-link[data-section="${sectionId}"]`
        );

        if (selectedLink) {
            selectedLink.classList.add("active");
        }

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });
    }

    navigationLinks.forEach(function (link) {

        link.addEventListener("click", function () {
            showSection(this.dataset.section);
        });

    });

    actionButtons.forEach(function (button) {

        button.addEventListener("click", function () {
            showSection(this.dataset.go);
        });

    });

    // Edit student profile
    const editProfileButton = document.getElementById("editProfileButton");
    const editProfileCard = document.getElementById("editProfileCard");
    const editProfileForm = document.getElementById("editProfileForm");
    const cancelProfileButton = document.getElementById("cancelProfileButton");

    const editProfileMessage = document.getElementById("editProfileMessage");
    const saveProfileButton = document.getElementById("saveProfileButton");

    function fillProfileForm() {

        if (!currentStudent) return;

        document.getElementById("editFirstName").value =
            currentStudent.first_name || "";

        document.getElementById("editMiddleName").value =
            currentStudent.middle_name || "";

        document.getElementById("editLastName").value =
            currentStudent.last_name || "";

        document.getElementById("editPhone").value =
            currentStudent.phone || "";
    }

    if (editProfileButton && editProfileCard) {

        editProfileButton.addEventListener("click", function () {

            if (!currentStudent) {
                alert("Your profile information is not available yet.");
                return;
            }

            fillProfileForm();

            editProfileCard.hidden = false;

            editProfileCard.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });
        });
    }

    if (cancelProfileButton) {

        cancelProfileButton.addEventListener("click", function () {

            editProfileCard.hidden = true;
            editProfileForm.reset();

            showMessage(editProfileMessage, "");
        });
    }

    if (editProfileForm) {

        editProfileForm.addEventListener("submit", async function (event) {

            event.preventDefault();

            saveProfileButton.disabled = true;
            saveProfileButton.textContent = "Saving...";

            try {

                const result = await sendStudentRequest({

                    action: "update_profile",

                    first_name: document.getElementById("editFirstName").value.trim(),

                    middle_name: document.getElementById("editMiddleName").value.trim(),

                    last_name: document.getElementById("editLastName").value.trim(),

                    phone: document.getElementById("editPhone").value.trim()

                });

                currentStudent = result.student;

                displayStudentProfile(currentStudent);

                editProfileCard.hidden = true;

                showMessage(
                    document.getElementById("profileMessage"),
                    result.message,
                    true
                );

            } catch (error) {

                showMessage(editProfileMessage, error.message);

            } finally {

                saveProfileButton.disabled = false;
                saveProfileButton.textContent = "Save Changes";
            }

        });
    }

    // Change the student's account password
    const changePasswordForm = document.getElementById("changePasswordForm");
    const passwordMessage = document.getElementById("passwordMessage");
    const changePasswordButton = document.getElementById("changePasswordButton");

    if (changePasswordForm) {

        changePasswordForm.addEventListener("submit", async function (event) {

            event.preventDefault();

            const currentPassword =
                document.getElementById("currentPassword").value;

            const newPassword =
                document.getElementById("newPassword").value;

            const confirmPassword =
                document.getElementById("confirmNewPassword").value;

            if (newPassword !== confirmPassword) {

                showMessage(passwordMessage, "Your new passwords do not match.");
                return;
            }

            changePasswordButton.disabled = true;
            changePasswordButton.textContent = "Changing...";

            try {

                const result = await sendStudentRequest({

                    action: "change_password",

                    current_password: currentPassword,

                    new_password: newPassword,

                    confirm_password: confirmPassword

                });

                changePasswordForm.reset();

                showMessage(
                    passwordMessage,
                    result.message,
                    true
                );

            } catch (error) {

                showMessage(passwordMessage, error.message);

            } finally {

                changePasswordButton.disabled = false;
                changePasswordButton.textContent = "Change Password";
            }

        });
    }

    // Initialize the dashboard
    loadStudentProfile();

});
