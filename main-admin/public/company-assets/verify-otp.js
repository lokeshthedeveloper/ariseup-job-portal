// Configuration
const API_BASE_URL = window.location.origin + "/company";

// Get CSRF token
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");

// Countdown timers
let emailCountdownInterval = null;
let phoneCountdownInterval = null;

function syncVerificationFieldsVisibility() {
    const identifierDisplay = document.getElementById("identifierDisplay");
    if (identifierDisplay) {
        identifierDisplay.textContent = [window.userEmail, window.userPhone].filter(Boolean).join(" & ");
    }

    const emailTargetText = document.getElementById("emailTargetText");
    if (emailTargetText) emailTargetText.textContent = window.userEmail || "";

    const phoneTargetText = document.getElementById("phoneTargetText");
    if (phoneTargetText) phoneTargetText.textContent = window.userPhone || "";

    const emailInput = document.getElementById("email_otp");
    const phoneInput = document.getElementById("phone_otp");
    const emailGroup = emailInput?.closest(".form-group");
    const phoneGroup = phoneInput?.closest(".form-group");

    if (window.verificationNeeded && !window.verificationNeeded.email && emailGroup) {
        emailInput?.removeAttribute("required");
        emailGroup.style.display = "none";
    } else if (emailGroup) {
        emailInput?.setAttribute("required", "required");
        emailGroup.style.display = "";
    }

    if ((!window.userPhone || (window.verificationNeeded && !window.verificationNeeded.phone)) && phoneGroup) {
        phoneInput?.removeAttribute("required");
        phoneGroup.style.display = "none";
        if (window.verificationNeeded) window.verificationNeeded.phone = false;
    } else if (phoneGroup) {
        phoneInput?.setAttribute("required", "required");
        phoneGroup.style.display = "";
    }
}

document.addEventListener("DOMContentLoaded", function () {
    if (!window.userEmail && !window.userPhone) {
        showAlert("User verification details are missing. Redirecting to login...", "error");
        setTimeout(() => {
            window.location.href = "/company/login";
        }, 2000);
        return;
    }

    syncVerificationFieldsVisibility();

    if (window.emailVerified && window.phoneVerified) {
        showAlert("Your account is already verified. Redirecting to dashboard...", "success");
        setTimeout(() => {
            window.location.href = "/company/dashboard";
        }, 1500);
        return;
    }

    // Send initial OTPs only for unverified channels
    if (window.verificationNeeded?.email && window.userEmail) {
        sendOtp("email");
    }
    if (window.verificationNeeded?.phone && window.userPhone) {
        sendOtp("phone");
    }

    if (window.verificationNeeded?.email) {
        document.getElementById("email_otp")?.focus();
    } else if (window.verificationNeeded?.phone) {
        document.getElementById("phone_otp")?.focus();
    }

    ["email_otp", "phone_otp"].forEach((id) => {
        const input = document.getElementById(id);
        if (input) {
            input.addEventListener("input", function () {
                this.value = this.value.replace(/[^0-9]/g, "");
                clearError(this);
            });
        }
    });

    // Inline Change Email / Phone toggle & submit
    const editBox = document.getElementById("editContactBox");
    const toggleBtn = document.getElementById("toggleEditContactBtn");
    const cancelBtn1 = document.getElementById("cancelEditContactBtn");
    const cancelBtn2 = document.getElementById("cancelEditContactBtn2");
    const editForm = document.getElementById("editContactForm");

    const toggleBox = (show) => {
        if (!editBox) return;
        editBox.classList.toggle("d-none", !show);
        if (show) {
            document.getElementById("edit_email")?.focus();
        }
    };

    toggleBtn?.addEventListener("click", () => {
        toggleBox(editBox?.classList.contains("d-none"));
    });
    cancelBtn1?.addEventListener("click", () => toggleBox(false));
    cancelBtn2?.addEventListener("click", () => toggleBox(false));

    editForm?.addEventListener("submit", async function (e) {
        e.preventDefault();
        const emailVal = (document.getElementById("edit_email")?.value || "").trim();
        const dialVal = document.getElementById("edit_country_code")?.value || "+91";
        const phoneRaw = (document.getElementById("edit_phone")?.value || "").replace(/\D/g, "");
        const fullPhone = dialVal + phoneRaw;

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
            showAlert("Please enter a valid email address.", "error");
            return;
        }
        if (phoneRaw.length < 7 || phoneRaw.length > 15) {
            showAlert("Please enter a valid phone number (7–15 digits).", "error");
            return;
        }

        const saveBtn = document.getElementById("saveContactBtn");
        const origLabel = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.textContent = "Updating...";

        try {
            const res = await fetch(`${API_BASE_URL}/update-verification-contact`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({
                    email: emailVal,
                    phone: fullPhone,
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                const firstErr = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : data.message || "Unable to update contact details.";
                showAlert(firstErr, "error");
                return;
            }

            window.userEmail = data.email;
            window.userPhone = data.phone;
            window.verificationNeeded = data.verification_needed || window.verificationNeeded;
            window.emailVerified = !window.verificationNeeded.email;
            window.phoneVerified = !window.verificationNeeded.phone;

            const emailOtpEl = document.getElementById("email_otp");
            const phoneOtpEl = document.getElementById("phone_otp");
            if (data.email_changed && emailOtpEl) emailOtpEl.value = "";
            if (data.phone_changed && phoneOtpEl) phoneOtpEl.value = "";

            syncVerificationFieldsVisibility();
            if (window.verificationNeeded.email) startCountdown("email");
            if (window.verificationNeeded.phone) startCountdown("phone");

            toggleBox(false);
            showAlert(data.message || "Contact updated & fresh verification codes sent!", "success");
        } catch (err) {
            console.error("Update contact error:", err);
            showAlert("Failed to update contact details. Please try again.", "error");
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = origLabel;
        }
    });
});

// Send OTP function
async function sendOtp(type) {
    const identifier = type === "email" ? window.userEmail : window.userPhone;
    if (!identifier) return;

    try {
        const response = await fetch(`${API_BASE_URL}/resend-otp`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken,
            },
            body: JSON.stringify({
                identifier: identifier,
                type: type,
            }),
        });

        const data = await response.json();

        if (response.ok && data.success) {
            showAlert(`${type.charAt(0).toUpperCase() + type.slice(1)} OTP sent successfully!`, "success");
            startCountdown(type);
        } else {
            showAlert(`Failed to send ${type} OTP: ${data.message || "Unknown error"}`, "error");
        }
    } catch (error) {
        console.error(`Send ${type} OTP error:`, error);
    }
}

// Handle OTP form submission
document.getElementById("otpForm")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const emailOtpInput = document.getElementById("email_otp");
    const phoneOtpInput = document.getElementById("phone_otp");
    const emailOtp = emailOtpInput?.value.trim() || "";
    const phoneOtp = phoneOtpInput?.value.trim() || "";

    let isValid = true;

    if (window.verificationNeeded?.email) {
        if (emailOtp.length !== 6) {
            showError(emailOtpInput, "Please enter a valid 6-digit Email OTP");
            isValid = false;
        } else {
            clearError(emailOtpInput);
        }
    }

    if (window.verificationNeeded?.phone) {
        if (phoneOtp.length < 4 || phoneOtp.length > 6) {
            showError(phoneOtpInput, "Please enter a valid 4-6 digit Phone OTP");
            isValid = false;
        } else {
            clearError(phoneOtpInput);
        }
    }

    if (!isValid) return;

    const verifyBtn = document.getElementById("verifyBtn");
    const originalText = verifyBtn.innerHTML;
    verifyBtn.disabled = true;
    verifyBtn.classList.add("loading");
    verifyBtn.innerHTML = '<i class="bi bi-hourglass me-2"></i> Verifying...';

    try {
        const requestData = {
            email: window.userEmail,
            phone: window.userPhone,
        };

        if (window.verificationNeeded?.email) {
            requestData.email_otp = emailOtp;
        }
        if (window.verificationNeeded?.phone) {
            requestData.phone_otp = phoneOtp;
        }

        const response = await fetch(`${API_BASE_URL}/verify-both-otps`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken,
            },
            body: JSON.stringify(requestData),
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Verification failed");
        }

        if (data.token) {
            localStorage.setItem("auth_token", data.token);
            localStorage.setItem("user_data", JSON.stringify(data.company || data.user || null));
        }

        showAlert("Verification successful! Redirecting to dashboard...", "success");

        setTimeout(() => {
            window.location.href = "/company/dashboard";
        }, 1200);
    } catch (error) {
        console.error("Verification error:", error);
        showAlert(error.message || "An error occurred. Please try again.", "error");
        verifyBtn.disabled = false;
        verifyBtn.classList.remove("loading");
        verifyBtn.innerHTML = originalText;
    }
});

// Handle resend buttons
["Email", "Phone"].forEach((type) => {
    document.getElementById(`resend${type}Btn`)?.addEventListener("click", function () {
        if (this.disabled) return;
        sendOtp(type.toLowerCase());
    });
});

// Countdown timer (clears prior interval cleanly)
function startCountdown(type) {
    const btnId = type === "email" ? "resendEmailBtn" : "resendPhoneBtn";
    const spanId = type === "email" ? "emailCountdown" : "phoneCountdown";
    const btn = document.getElementById(btnId);
    const span = document.getElementById(spanId);
    if (!btn || !span) return;

    if (type === "email" && emailCountdownInterval) clearInterval(emailCountdownInterval);
    if (type === "phone" && phoneCountdownInterval) clearInterval(phoneCountdownInterval);

    let seconds = 60;
    btn.disabled = true;
    span.textContent = seconds;

    const timer = setInterval(() => {
        seconds--;
        span.textContent = seconds;

        if (seconds <= 0) {
            clearInterval(timer);
            btn.disabled = false;
            span.textContent = "0";
        }
    }, 1000);

    if (type === "email") emailCountdownInterval = timer;
    else phoneCountdownInterval = timer;
}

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
    if (errorElement) errorElement.textContent = "";
}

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
    alertElement.style.display = "block";
    setTimeout(() => {
        alertElement.classList.remove("show");
        setTimeout(() => {
            alertElement.style.display = "none";
        }, 150);
    }, 5000);
}
