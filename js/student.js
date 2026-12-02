

// HOSTELLINK STUDENT DASHBOARD


document.addEventListener("DOMContentLoaded", function () {
        // GET THE STORED CSRF TOKEN

    function getCsrfToken() {

        return sessionStorage.getItem("csrf_token");

    }

    const navigationLinks = document.querySelectorAll(".nav-link");
    const dashboardSections = document.querySelectorAll(".dashboard-section");
    const actionButtons = document.querySelectorAll("[data-go]");

    // CONNECT CSRF TOKEN TO LOGOUT FORM

    const logoutForm = document.getElementById("logoutForm");
    const logoutCsrfToken = document.getElementById("logoutCsrfToken");

    if (logoutForm && logoutCsrfToken) {

        // Retrieve the CSRF token stored during login
        const csrfToken = getCsrfToken();

        if (csrfToken) {

            // Place the token inside the hidden form input
            logoutCsrfToken.value = csrfToken;

        } else {

            // Prevent logout if the security token is missing
            logoutForm.addEventListener("submit", function (event) {

                event.preventDefault();

                alert("Your security token is missing. Please log in again.");

            });

        }

    }



    // LOAD LOGGED-IN STUDENT PROFILE

    async function loadStudentProfile() {

        try {

            const response = await fetch(
                "../../backend/routes/student.php",
                {
                    method: "GET",
                    credentials: "same-origin"
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {

                if (response.status === 401) {
                    window.location.href = "../login.html";
                    return;
                }

                throw new Error(
                    result.message || "Unable to load student profile."
                );

            }

            const student = result.student;

        
            
            // Display student's first name
            const welcomeName = document.getElementById("welcomeName");

            if (welcomeName) {
                welcomeName.textContent = student.first_name;
            }

            // Display student's full name
            const fullName = [
                student.first_name,
                student.middle_name,
                student.last_name
            ].filter(Boolean).join(" ");

            // Display full name in dashboard header
            const headerStudentName = document.getElementById("headerStudentName");

            if (headerStudentName) {
                headerStudentName.textContent = fullName;
            }

            // Display student's initials in avatars
            const initial = student.first_name.charAt(0).toUpperCase();

            const studentAvatar = document.getElementById("studentAvatar");
            const profileAvatar = document.getElementById("profileAvatar");

            if (studentAvatar) {
                studentAvatar.textContent = initial;
            }

            if (profileAvatar) {
                profileAvatar.textContent = initial;
            }

            // Display full name in profile
            const profileName = document.getElementById("profileName");

            if (profileName) {
                profileName.textContent = fullName;
            }

            // Display university
            const universityElement = document.getElementById("studentUniversity");

            if (universityElement) {
                universityElement.textContent = student.university;
            }

            // Display email
            const emailElement = document.getElementById("studentEmail");

            if (emailElement) {
                emailElement.textContent = student.email;
            }

            // Display phone number
            const phoneElement = document.getElementById("studentPhone");

            if (phoneElement) {
                phoneElement.textContent = student.phone || "Not provided";
            }

            // Display study level
            const levelElement = document.getElementById("studentStudyLevel");

            if (levelElement) {
                levelElement.textContent = student.study_level;
            }
            

            

        
        

        } catch (error) {

            console.error("Student profile error:", error);

        }

    }


    // SWITCH DASHBOARD SECTIONS

    function showSection(sectionId) {

        dashboardSections.forEach(function (section) {
            section.classList.remove("active");
        });

        navigationLinks.forEach(function (link) {
            link.classList.remove("active");
        });

        const selectedSection = document.getElementById(sectionId);

        if (selectedSection) {
            selectedSection.classList.add("active");
        }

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


    // SIDEBAR NAVIGATION

    navigationLinks.forEach(function (link) {

        link.addEventListener("click", function () {

            const sectionId = this.dataset.section;

            showSection(sectionId);

        });

    });


    // QUICK ACTION BUTTONS

    actionButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const sectionId = this.dataset.go;

            showSection(sectionId);

        });

    });


    // LOAD PROFILE WHEN DASHBOARD OPENS

    loadStudentProfile();

});
