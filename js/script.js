// Client-side validation and interactive feedback

const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const phonePattern = /^[0-9 +()-]{7,20}$/;

// Returns an error message for a field, or "" if the field is valid
function validateField(field) {
    const value = field.value.trim();

    if (field.hasAttribute("required") && value === "") {
        return "This field is required.";
    }
    if (value === "") {
        return ""; // optional and empty -> fine
    }
    if (field.type === "email" && !emailPattern.test(value)) {
        return "Please enter a valid email address (e.g. name@example.com).";
    }
    if (field.name === "credits") {
        const credits = Number(value);
        if (!Number.isInteger(credits) || credits <= 0) {
            return "Credits must be a positive whole number.";
        }
    }
    if (field.name === "phone" && !phonePattern.test(value)) {
        return "Phone may only contain digits, spaces and + ( ) - (7-20 characters).";
    }
    return "";
}

// Shows or hides the red error message under a field
function showFieldResult(field, message) {
    const feedback = field.nextElementSibling;

    if (message) {
        field.classList.add("is-invalid");
        field.classList.remove("is-valid");
        if (feedback && feedback.classList.contains("invalid-feedback")) {
            feedback.textContent = message;
        }
    } else {
        field.classList.remove("is-invalid");
        field.classList.add("is-valid");
    }
}

document.querySelectorAll("form").forEach(function (form) {
    const fields = form.querySelectorAll("input:not([type=hidden]), select");

    // 1) Validate the form before it is sent
    form.addEventListener("submit", function (event) {
        if (form.classList.contains("needs-validation")) {
            let formIsValid = true;

            fields.forEach(function (field) {
                const message = validateField(field);
                showFieldResult(field, message);
                if (message) {
                    formIsValid = false;
                }
            });

            if (!formIsValid) {
                event.preventDefault();
                form.querySelector(".is-invalid").focus();
                return;
            }
        }

        // 2) Ask the user to confirm (update and delete forms)
        const confirmMessage = form.dataset.confirm;
        if (confirmMessage && !confirm(confirmMessage)) {
            event.preventDefault();
        }
    });

    // Re-check a field while the user is fixing it
    if (form.classList.contains("needs-validation")) {
        fields.forEach(function (field) {
            field.addEventListener("input", function () {
                if (field.classList.contains("is-invalid")) {
                    showFieldResult(field, validateField(field));
                }
            });
        });
    }
});

// 3) Highlight the row that was just added / updated
const highlightedRow = document.querySelector(".highlight-row");
if (highlightedRow) {
    highlightedRow.scrollIntoView({ behavior: "smooth", block: "center" });
    setTimeout(function () {
        highlightedRow.classList.add("fade-out");
    }, 3000);
}

// 4) Close success / error alerts automatically after 5 seconds
document.querySelectorAll(".auto-dismiss").forEach(function (alertBox) {
    setTimeout(function () {
        bootstrap.Alert.getOrCreateInstance(alertBox).close();
    }, 5000);
});

// 5) Live search in the table
const searchInput = document.getElementById("tableSearch");
if (searchInput) {
    searchInput.addEventListener("input", function () {
        const term = searchInput.value.toLowerCase();
        document.querySelectorAll("#dataTable tbody tr").forEach(function (row) {
            const matches = row.textContent.toLowerCase().includes(term);
            row.style.display = matches ? "" : "none";
        });
    });
}
