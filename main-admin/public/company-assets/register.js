// Configuration
const API_BASE_URL = window.location.origin + "/company";

// Get CSRF token
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");

// Current step tracker
let currentStep = window.initialStep || 1;

// Form data storage
const formData = {
    user_id: window.userId || null,
};

function syncStepUI(targetStep) {
    document.querySelectorAll(".form-step").forEach((el) => el.classList.remove("active"));
    document.getElementById(`step${targetStep}`)?.classList.add("active");

    document.querySelectorAll(".steps-progress .step-item").forEach((item) => {
        const stepNo = Number(item.dataset.step);
        item.classList.remove("active", "completed");
        if (stepNo === targetStep) {
            item.classList.add("active");
        } else if (stepNo < targetStep || (targetStep === 1 && formData.user_id && stepNo === 2)) {
            item.classList.add("completed");
        }
    });
}

function goToStep(step) {
    if (step === currentStep) return;
    if (step === 1) {
        prevStep(1);
    } else if (step === 2 && formData.user_id) {
        nextStep(2);
    }
}

// Step navigation
async function nextStep(step) {
    if (!validateStep(currentStep)) {
        return;
    }

    saveStepData(currentStep);

    if (currentStep === 1 && step === 2) {
        const success = await registerStep1();
        if (!success) return;
    }

    if (currentStep === 2) {
        const success = await registerStep2();
        if (!success) return;
        return;
    }

    currentStep = step;
    syncStepUI(step);
    window.scrollTo({ top: 0, behavior: "smooth" });
}

function prevStep(step) {
    saveStepData(currentStep);
    currentStep = step;
    syncStepUI(step);
    syncPasswordOptionalState();
    window.scrollTo({ top: 0, behavior: "smooth" });
}

// Password is optional when returning to edit Step 1 after the pending account was created
function syncPasswordOptionalState() {
    const pw = document.getElementById("password");
    const pwConf = document.getElementById("password_confirmation");
    if (!pw || !pwConf) return;

    const editingPending = Boolean(formData.user_id);
    if (editingPending) {
        pw.removeAttribute("required");
        pwConf.removeAttribute("required");
        pw.placeholder = "Leave blank to keep existing password";
        pwConf.placeholder = "Re-enter only if changing password";
    } else {
        pw.setAttribute("required", "required");
        pwConf.setAttribute("required", "required");
    }
}

// Dynamic Account Type labels & placeholders
function applyAccountTypeLabels(typeKey) {
    const metaMap = window.accountTypeMeta || {};
    const meta = metaMap[typeKey] || metaMap.company || {
        name_label: "Company Name",
        name_placeholder: "Enter your company name",
        size_label: "Company Size",
        about_label: "About Company",
        about_placeholder: "Brief description (max 1000 characters)",
    };

    const entityNameLabel = document.getElementById("entityNameLabel");
    const companyNameInput = document.getElementById("company_name");
    const entitySizeLabel = document.getElementById("entitySizeLabel");
    const companySizeSelect = document.getElementById("company_size");
    const aboutLabel = document.getElementById("aboutLabel");
    const aboutTextarea = document.getElementById("about_us");

    if (entityNameLabel) entityNameLabel.textContent = meta.name_label;
    if (companyNameInput) companyNameInput.placeholder = meta.name_placeholder;
    if (entitySizeLabel) entitySizeLabel.textContent = meta.size_label;
    if (aboutLabel) aboutLabel.textContent = meta.about_label;
    if (aboutTextarea) aboutTextarea.placeholder = meta.about_placeholder;

    if (companySizeSelect && typeKey === "personal" && !companySizeSelect.value) {
        companySizeSelect.value = "solo";
        clearError(companySizeSelect);
    }
}

function updateAboutCounter() {
    const textarea = document.getElementById("about_us");
    const counter = document.getElementById("aboutUsCounter");
    if (!textarea || !counter) return;
    const len = textarea.value.length;
    counter.textContent = `${len} / 1000`;
    counter.classList.toggle("text-danger", len >= 1000);
    counter.classList.toggle("text-muted", len < 1000);
}

// Save step data to formData object
function saveStepData(step) {
    const stepElement = document.getElementById(`step${step}`);
    if (!stepElement) return;
    const inputs = stepElement.querySelectorAll("input, select, textarea");

    inputs.forEach((input) => {
        if (!input.name) return;
        if (input.type === "radio") {
            if (input.checked) {
                formData[input.name] = input.value;
            }
        } else if (input.type === "checkbox") {
            formData[input.name] = input.checked ? input.value || true : false;
        } else {
            formData[input.name] = input.value;
        }
    });
}

// Validate current step
function validateStep(step) {
    const stepElement = document.getElementById(`step${step}`);
    if (!stepElement) return false;
    const inputs = stepElement.querySelectorAll("input, select, textarea");
    let isValid = true;

    inputs.forEach((input) => {
        if (!input.name) return;
        clearError(input);

        const isRequired = input.hasAttribute("required");
        const val = (input.value || "").trim();

        if (input.type === "checkbox") {
            if (isRequired && !input.checked) {
                showError(input, "Please accept the Terms & Conditions to continue");
                isValid = false;
            }
            return;
        }

        if (isRequired && !val) {
            showError(input, "This field is required");
            isValid = false;
            return;
        }

        if (!val) {
            // Optional field left blank — valid
            if (input.name === "password_confirmation") {
                const pwVal = document.getElementById("password")?.value || "";
                if (pwVal !== "") {
                    showError(input, "Please confirm your new password");
                    isValid = false;
                }
            }
            return;
        }

        if (input.type === "email" && !validateEmail(val)) {
            showError(input, "Please enter a valid email address");
            isValid = false;
        }

        if (input.type === "tel" && !validatePhone(val)) {
            showError(input, "Please enter a valid phone number (7–15 digits)");
            isValid = false;
        }

        if (input.type === "url" && !validateURL(val)) {
            showError(input, "Please enter a valid URL starting with http:// or https://");
            isValid = false;
        }

        if (input.name === "password" && input.value.length < 8) {
            showError(input, "Password must be at least 8 characters");
            isValid = false;
        }

        if (input.name === "password_confirmation") {
            const password = document.getElementById("password")?.value || "";
            if (input.value !== password) {
                showError(input, "Passwords do not match");
                isValid = false;
            }
        }

        if (input.name === "about_us" && input.value.length > 1000) {
            showError(input, "About description may not exceed 1000 characters");
            isValid = false;
        }
    });

    return isValid;
}

// Validation helpers
function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function validatePhone(phone) {
    const digits = phone.replace(/\D/g, "");
    return digits.length >= 7 && digits.length <= 15;
}

function validateURL(url) {
    try {
        const parsed = new URL(url);
        return parsed.protocol === "http:" || parsed.protocol === "https:";
    } catch {
        return false;
    }
}

// Error handling
function showError(input, message) {
    const formGroup = input.closest(".form-group");
    if (!formGroup) return;
    let errorElement = formGroup.querySelector(".error-message");

    if (!errorElement) {
        errorElement = document.createElement("div");
        errorElement.className = "error-message text-danger small mt-1";
        formGroup.appendChild(errorElement);
    }

    input.style.borderColor = "#e74c3c";
    errorElement.textContent = message;
}

function clearError(input) {
    const formGroup = input.closest(".form-group");
    if (!formGroup) return;
    const errorElement = formGroup.querySelector(".error-message");
    input.style.borderColor = "";
    if (errorElement) {
        errorElement.textContent = "";
    }
}

// Show alert message
function showAlert(message, type = "info") {
    const alertElement = document.getElementById("alertMessage");
    const alertText = document.getElementById("alertText");
    if (!alertElement) return;
    const bsClass =
        type === "error"
            ? "alert-danger"
            : type === "success"
              ? "alert-success"
              : type === "warning"
                ? "alert-warning"
                : "alert-info";
    alertElement.className = `alert alert-dismissible fade show ${bsClass}`;
    if (alertText) {
        alertText.textContent = message;
    } else {
        alertElement.textContent = message;
    }
    alertElement.style.display = "flex";

    setTimeout(() => {
        alertElement.style.display = "none";
    }, 5000);
}

// Social login
function socialLogin(provider) {
    showAlert("Redirecting to " + provider + "...", "info");
    window.location.href = `${window.location.origin}/company/auth/${provider}`;
}

// Register Step 1: Contact Details (creates or updates pending session)
async function registerStep1() {
    const btn = document.getElementById("step1ContinueBtn") || document.querySelector("#step1 button");
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = "Processing...";

    try {
        const cleanDigits = String(formData.phone || "").replace(/\D/g, "");
        const fullPhone = (formData.country_code || "+91") + cleanDigits;

        const payload = {
            contact_name: formData.contact_name,
            email: formData.email,
            phone: fullPhone,
            terms_accepted: Boolean(formData.terms_accepted),
        };
        if (formData.password) {
            payload.password = formData.password;
            payload.password_confirmation = formData.password_confirmation;
        }

        const response = await fetch(`${API_BASE_URL}/register-step1`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken,
            },
            body: JSON.stringify(payload),
        });

        const data = await response.json();

        if (response.ok && data.success) {
            formData.user_id = data.company_id;
            window.userId = data.company_id;
            syncPasswordOptionalState();
            btn.disabled = false;
            btn.innerHTML = originalText;
            return true;
        }

        if (data.errors) {
            Object.keys(data.errors).forEach((key) => {
                const input = document.querySelector(`[name="${key}"]`);
                if (input) {
                    const message = data.errors[key][0];
                    if (key === "email" && message.includes("taken")) {
                        const formGroup = input.closest(".form-group");
                        const errorElement = formGroup?.querySelector(".error-message");
                        if (errorElement) {
                            input.style.borderColor = "#e74c3c";
                            errorElement.innerHTML = 'Email already registered. <a href="/company/login">Login here</a>';
                        }
                    } else {
                        showError(input, message);
                    }
                }
            });
        } else {
            showAlert(data.message || "Registration failed", "error");
        }
        btn.disabled = false;
        btn.innerHTML = originalText;
        return false;
    } catch (error) {
        console.error("Step 1 Error:", error);
        showAlert("An error occurred. Please try again.", "error");
        btn.disabled = false;
        btn.innerHTML = originalText;
        return false;
    }
}

// Register Step 2: Account Details
async function registerStep2() {
    const btn = document.getElementById("step2SubmitBtn");
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = "Processing...";

    try {
        const response = await fetch(`${API_BASE_URL}/register-step2`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken,
            },
            body: JSON.stringify({
                company_id: formData.user_id,
                name: formData.company_name,
                company_type: formData.company_type,
                industry_id: formData.industry_id || null,
                company_size: formData.company_size || null,
                country: formData.country,
                state: formData.state,
                district: formData.district,
                city: formData.city,
                website: (formData.website || "").trim() || null,
                about_us: (formData.about_us || "").trim() || null,
            }),
        });

        const data = await response.json();

        if (response.ok && data.success) {
            window.location.href = "/company-registration/verify-otp";
            return true;
        }

        if (data.errors) {
            const unmappedErrors = [];
            Object.keys(data.errors).forEach((key) => {
                const inputKey = key === "name" ? "company_name" : key;
                const input = document.querySelector(`[name="${inputKey}"]`);
                if (input) {
                    showError(input, data.errors[key][0]);
                } else {
                    unmappedErrors.push(data.errors[key][0]);
                }
            });
            if (unmappedErrors.length > 0) {
                showAlert(unmappedErrors[0], "error");
            }
        } else {
            showAlert(data.message || "Account registration failed", "error");
        }
        btn.disabled = false;
        btn.innerHTML = originalText;
        return false;
    } catch (error) {
        console.error("Step 2 Error:", error);
        showAlert("An error occurred. Please try again.", "error");
        btn.disabled = false;
        btn.innerHTML = originalText;
        return false;
    }
}

// Location cascade loaders
async function loadStates(countryId, selectedStateId = null) {
    const stateEl = document.getElementById("state");
    const districtEl = document.getElementById("district");
    const cityEl = document.getElementById("city");
    if (!stateEl || !districtEl || !cityEl) return;

    stateEl.innerHTML = '<option value="">Select State</option>';
    stateEl.disabled = true;
    districtEl.innerHTML = '<option value="">Select District</option>';
    districtEl.disabled = true;
    cityEl.innerHTML = '<option value="">Select City</option>';
    cityEl.disabled = true;

    if (!countryId) return;

    const url = window.locationRoutes.states.replace(":id", countryId);
    const res = await fetch(url, { headers: { Accept: "application/json" } });
    const list = await res.json();

    list.forEach((item) => {
        const opt = document.createElement("option");
        opt.value = item.id;
        opt.textContent = item.name;
        if (selectedStateId && String(item.id) === String(selectedStateId)) {
            opt.selected = true;
        }
        stateEl.appendChild(opt);
    });
    stateEl.disabled = false;
    stateEl.dispatchEvent(new Event("change"));
}

async function loadDistricts(stateId, selectedDistrictId = null) {
    const districtEl = document.getElementById("district");
    const cityEl = document.getElementById("city");
    if (!districtEl || !cityEl) return;

    districtEl.innerHTML = '<option value="">Select District</option>';
    districtEl.disabled = true;
    cityEl.innerHTML = '<option value="">Select City</option>';
    cityEl.disabled = true;

    if (!stateId) return;

    const url = window.locationRoutes.districts.replace(":id", stateId);
    const res = await fetch(url, { headers: { Accept: "application/json" } });
    const list = await res.json();

    list.forEach((item) => {
        const opt = document.createElement("option");
        opt.value = item.id;
        opt.textContent = item.name;
        if (selectedDistrictId && String(item.id) === String(selectedDistrictId)) {
            opt.selected = true;
        }
        districtEl.appendChild(opt);
    });
    districtEl.disabled = false;
    districtEl.dispatchEvent(new Event("change"));
}

async function loadCities(districtId, selectedCityId = null) {
    const cityEl = document.getElementById("city");
    if (!cityEl) return;

    cityEl.innerHTML = '<option value="">Select City</option>';
    cityEl.disabled = true;

    if (!districtId) return;

    const url = window.locationRoutes.cities.replace(":id", districtId);
    const res = await fetch(url, { headers: { Accept: "application/json" } });
    const list = await res.json();

    list.forEach((item) => {
        const opt = document.createElement("option");
        opt.value = item.id;
        opt.textContent = item.name;
        if (selectedCityId && String(item.id) === String(selectedCityId)) {
            opt.selected = true;
        }
        cityEl.appendChild(opt);
    });
    cityEl.disabled = false;
    cityEl.dispatchEvent(new Event("change"));
}

// Prevent accidental native form submit
document.getElementById("registrationForm")?.addEventListener("submit", function (e) {
    e.preventDefault();
    nextStep(currentStep === 1 ? 2 : 3);
});

document.addEventListener("DOMContentLoaded", async function () {
    sessionStorage.removeItem("verification_data");

    document.querySelectorAll("input, select, textarea").forEach((input) => {
        input.addEventListener("input", () => clearError(input));
        input.addEventListener("change", () => clearError(input));
    });

    const companyTypeSelect = document.getElementById("company_type");
    if (companyTypeSelect) {
        applyAccountTypeLabels(companyTypeSelect.value || "company");
        companyTypeSelect.addEventListener("change", (e) => {
            applyAccountTypeLabels(e.target.value);
        });
    }

    const aboutTextarea = document.getElementById("about_us");
    if (aboutTextarea) {
        updateAboutCounter();
        aboutTextarea.addEventListener("input", updateAboutCounter);
    }

    const countryEl = document.getElementById("country");
    const stateEl = document.getElementById("state");
    const districtEl = document.getElementById("district");

    if (countryEl) {
        countryEl.addEventListener("change", (e) => {
            void loadStates(e.target.value);
        });
    }
    if (stateEl) {
        stateEl.addEventListener("change", (e) => {
            if (!e.target.value) {
                void loadDistricts("");
                return;
            }
            if (!window.__hydratingLocation) {
                void loadDistricts(e.target.value);
            }
        });
    }
    if (districtEl) {
        districtEl.addEventListener("change", (e) => {
            if (!e.target.value) {
                void loadCities("");
                return;
            }
            if (!window.__hydratingLocation) {
                void loadCities(e.target.value);
            }
        });
    }

    // Hydrate saved location cascade when returning to Step 2
    const prefill = window.prefillLocation || {};
    if (prefill.country_id) {
        window.__hydratingLocation = true;
        try {
            await loadStates(prefill.country_id, prefill.state_id);
            if (prefill.state_id) {
                await loadDistricts(prefill.state_id, prefill.district_id);
            }
            if (prefill.district_id) {
                await loadCities(prefill.district_id, prefill.city_id);
            }
        } finally {
            window.__hydratingLocation = false;
        }
    }

    syncStepUI(currentStep);
    syncPasswordOptionalState();

    if (currentStep === 1) {
        document.getElementById("contact_name")?.focus();
    }
});
