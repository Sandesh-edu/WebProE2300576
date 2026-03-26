"use strict";

/* ============================================================
   01. UTILITY HELPERS
   Reusable functions called from multiple modules.
   ============================================================ */

/**
 * isEmpty — true if value is blank or only whitespace.
 * WHY: .trim() catches inputs where users type only spaces.
 */
function isEmpty(val) {
  return !val || String(val).trim() === "";
}

/**
 * isValidEmail — tests email format with a regular expression.
 * WHY: Email is the login ID — a malformed address must be
 * caught before any server call is made.
 */
function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(email).toLowerCase());
}

/**
 * isValidPhone — validates Malaysian phone formats.
 * Strips spaces and dashes before testing.
 * WHY: EMS is a Malaysian government system.
 */
function isValidPhone(phone) {
  const cleaned = String(phone).replace(/[\s\-]/g, "");
  return /^(\+?60|0)[0-9]{8,10}$/.test(cleaned);
}

/**
 * isStrongPassword — checks minimum password security rules.
 * Rules: 8+ chars, 1 uppercase, 1 lowercase, 1 number.
 * WHY: Weak passwords are the #1 account compromise vector.
 */
function isStrongPassword(pw) {
  return (
    pw.length >= 8 && /[A-Z]/.test(pw) && /[a-z]/.test(pw) && /[0-9]/.test(pw)
  );
}

/**
 * getEl — shorthand for getElementById.
 * @param {string} id
 */
function getEl(id) {
  return document.getElementById(id);
}

/* ============================================================
   02. FIELD ERROR DISPLAY
   Inline error messages below input fields.
   WHY: Inline errors are instant, non-blocking, and direct
   the user's eye to the exact field that needs fixing —
   far better UX than browser alert() dialogs.
   ============================================================ */

/**
 * showError — marks a field red and shows an error message.
 * @param {string} fieldId  — ID of the input element
 * @param {string} message  — human-readable error text
 */
function showError(fieldId, message) {
  const field = getEl(fieldId);
  const err = getEl("err_" + fieldId);
  if (!field) return;

  field.classList.add("error");
  field.classList.remove("border-gray-300");

  if (err) {
    const span = err.querySelector("span");
    if (span) span.textContent = message;
    err.classList.add("show");
  }
}

/**
 * clearError — removes the error state from a field.
 * @param {string} fieldId
 */
function clearError(fieldId) {
  const field = getEl(fieldId);
  const err = getEl("err_" + fieldId);
  if (!field) return;

  field.classList.remove("error");
  if (err) err.classList.remove("show");
}

/**
 * attachRealtimeValidation — attaches oninput/onblur listeners
 * so errors appear as soon as a user leaves a field, and clear
 * as soon as the user types a valid value.
 *
 * WHY: Real-time feedback is faster and less frustrating than
 * only showing errors after the form is submitted.
 */
function attachRealtimeValidation() {
  const rules = [
    ["email", (v) => isValidEmail(v), "Please enter a valid email address."],
    [
      "password",
      (v) => v.length >= 8,
      "Password must be at least 8 characters.",
    ],
    ["org_name", (v) => !isEmpty(v), "Organisation name is required."],
    ["reg_number", (v) => !isEmpty(v), "Registration number is required."],
    ["first_name", (v) => !isEmpty(v), "First name is required."],
    ["last_name", (v) => !isEmpty(v), "Last name is required."],
    ["phone", (v) => isValidPhone(v), "Enter a valid Malaysian phone number."],
    ["contact_email", (v) => isValidEmail(v), "Enter a valid email address."],
    ["address", (v) => !isEmpty(v), "Address is required."],
    [
      "fullName",
      (v) => v.trim().length >= 3,
      "Full name must be at least 3 characters.",
    ],
    ["enrolEmail", (v) => isValidEmail(v), "Enter a valid email address."],
    ["enrolPhone", (v) => isValidPhone(v), "Enter a valid phone number."],
    ["login_email", (v) => isValidEmail(v), "Enter a valid email address."],
  ];

  rules.forEach(([id, validator, msg]) => {
    const el = getEl(id);
    if (!el) return; // Field not on this page — skip silently

    el.addEventListener("input", () => {
      if (validator(el.value)) clearError(id);
    });
    el.addEventListener("blur", () => {
      if (!validator(el.value)) showError(id, msg);
    });
  });
}

/* ============================================================
   03. TOAST NOTIFICATIONS
   WHY: Toasts give brief non-blocking feedback (e.g. "Saved!",
   "Error saving", "Promo applied") without using alert() which
   freezes the entire page.
   ============================================================ */

/**
 * showToast — shows a floating notification that auto-hides.
 * @param {string} message
 * @param {'success'|'error'|'info'|'warning'} type
 * @param {number} duration  ms before auto-hiding (default 3200)
 */
function showToast(message, type = "success", duration = 3200) {
  // Create or reuse a toast container
  let toast = getEl("ems-toast");
  if (!toast) {
    toast = document.createElement("div");
    toast.id = "ems-toast";
    toast.style.cssText =
      "position:fixed;top:24px;right:24px;z-index:9999;transition:opacity 0.3s,transform 0.3s;opacity:0;transform:translateY(-12px);pointer-events:none;";
    document.body.appendChild(toast);
  }

  const colours = {
    success: "#22c55e",
    error: "#ef4444",
    info: "#2563eb",
    warning: "#f59e0b",
  };
  const icons = {
    success: "fa-check-circle",
    error: "fa-exclamation-circle",
    info: "fa-info-circle",
    warning: "fa-exclamation-triangle",
  };

  toast.innerHTML = `
    <div style="display:flex;align-items:center;gap:10px;padding:12px 20px;border-radius:12px;
                box-shadow:0 8px 30px rgba(0,0,0,0.15);font-family:Inter,sans-serif;
                font-size:0.875rem;font-weight:600;color:white;min-width:240px;
                background:${colours[type] || colours.info}">
      <i class="fas ${icons[type] || icons.info}"></i>
      <span>${message}</span>
    </div>`;

  // Animate in
  requestAnimationFrame(() => {
    toast.style.opacity = "1";
    toast.style.transform = "translateY(0)";
    toast.style.pointerEvents = "auto";
  });

  // Auto-hide after duration
  setTimeout(() => {
    toast.style.opacity = "0";
    toast.style.transform = "translateY(-12px)";
    toast.style.pointerEvents = "none";
  }, duration);
}

/* ============================================================
   04. MOBILE SIDEBAR
   WHY: Dashboard pages have a fixed sidebar that must become
   a slide-in drawer on mobile. JS toggles the .show class
   which triggers the CSS transform.
   ============================================================ */

function initMobileNav() {
  const sidebar = document.querySelector(".sidebar");
  const menuBtn = getEl("mobileMenuBtn") || getEl("sidebarToggle");
  const closeBtn = getEl("closeMobileSidebar");

  // Don't run on pages that have no dashboard sidebar (e.g. index.php, browsecourse.php)
  if (!sidebar || !menuBtn) return;
  // Extra guard: index.php uses its own inline toggleMobileMenu() — skip it
  if (
    document.getElementById("mobileMenu") &&
    !sidebar.classList.contains("sidebar")
  )
    return;

  // Create overlay if not present
  let overlay = getEl("sidebarOverlay");
  if (!overlay) {
    overlay = document.createElement("div");
    overlay.id = "sidebarOverlay";
    overlay.className = "sidebar-overlay";
    document.body.appendChild(overlay);
  }

  function openSidebar() {
    sidebar.classList.add("show");
    overlay.classList.add("show");
    document.body.style.overflow = "hidden";
  }

  function closeSidebar() {
    sidebar.classList.remove("show");
    overlay.classList.remove("show");
    document.body.style.overflow = "";
  }

  menuBtn.addEventListener("click", openSidebar);
  if (closeBtn) closeBtn.addEventListener("click", closeSidebar);
  overlay.addEventListener("click", closeSidebar);

  // Close on Escape key (accessibility)
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeSidebar();
  });

  // Close if user resizes to desktop
  window.addEventListener("resize", () => {
    if (window.innerWidth > 992) closeSidebar();
  });
}

/* ============================================================
   05. NAVBAR ACTIVE LINK HIGHLIGHTER
   WHY: The active page should always be highlighted in the
   navbar. Doing this in JS means we don't have to hardcode
   an "active" class on every single page manually.
   ============================================================ */

function highlightActiveNavLink() {
  const current = window.location.pathname.split("/").pop() || "index.php";
  document.querySelectorAll("nav a, .nav-item").forEach((link) => {
    const href = (link.getAttribute("href") || "").split("?")[0];
    if (href === current) {
      link.classList.add("active");
    }
  });
}

/* ============================================================
   06. LOGIN PAGE
   ============================================================ */

function initLoginPage() {
  const form = getEl("loginForm");
  if (!form) return;

  // ── Password Show/Hide Toggle ──────────────────────────────
  // WHY: Toggling password visibility lets users verify what
  // they typed, reducing failed login attempts.
  const toggleBtn = getEl("togglePassword");
  const pwField = getEl("password");
  const eyeIcon = getEl("eyeIcon");

  if (toggleBtn && pwField) {
    toggleBtn.addEventListener("click", () => {
      const hidden = pwField.type === "password";
      pwField.type = hidden ? "text" : "password";
      if (eyeIcon)
        eyeIcon.className = hidden
          ? "fas fa-eye-slash text-sm"
          : "fas fa-eye text-sm";
    });
  }

  // ── Form Submission ────────────────────────────────────────
  form.addEventListener("submit", function (e) {
    e.preventDefault(); // Stop native browser submission

    let valid = true;

    if (!isValidEmail(getEl("email")?.value || "")) {
      showError("email", "Please enter a valid email address.");
      valid = false;
    } else clearError("email");

    if (isEmpty(getEl("password")?.value || "")) {
      showError("password", "Password is required.");
      valid = false;
    } else clearError("password");

    if (!valid) return;

    // ── Loading spinner then real PHP submit ─────────────────
    const btn = getEl("loginBtn");
    const btnText = getEl("btnText");
    const spinner = getEl("btnSpinner");

    if (btn) btn.disabled = true;
    if (btnText) btnText.textContent = "Signing in…";
    if (spinner) spinner.classList.remove("hidden");

    // Submit the form to PHP (loginProcess.php)
    form.submit();
  });
}

/* ============================================================
   07. REGISTER PAGE — MULTI-STEP FORM
   WHY: Breaking a 20-field form into 4 logical steps reduces
   cognitive load. Each step validates before proceeding so
   users fix errors early rather than at the final submit.
   ============================================================ */

let currentStep = 1;

/**
 * nextStep — validates the current step and moves forward.
 * @param {number} step - Step currently being left
 */
function nextStep(step) {
  if (!validateStep(step)) return;
  getEl("step" + step)?.classList.add("hidden");
  getEl("step" + (step + 1))?.classList.remove("hidden");
  currentStep = step + 1;
  markStepDone(step);
  window.scrollTo({ top: 0, behavior: "smooth" });
}

/**
 * prevStep — goes back one step without re-validating.
 * WHY: Users must freely go back to correct earlier answers.
 */
function prevStep(step) {
  getEl("step" + step)?.classList.add("hidden");
  getEl("step" + (step - 1))?.classList.remove("hidden");
  currentStep = step - 1;
  window.scrollTo({ top: 0, behavior: "smooth" });
}

/**
 * markStepDone — turns a step dot green with a checkmark.
 * Activates the next dot.
 */
function markStepDone(completedStep) {
  const dot = getEl("dot" + completedStep);
  const line = getEl("line" + completedStep);
  const next = getEl("dot" + (completedStep + 1));

  if (dot) {
    dot.classList.remove("active");
    dot.classList.add("done");
    dot.innerHTML = '<i class="fas fa-check text-xs"></i>';
  }
  if (line) line.classList.add("done");
  if (next) next.classList.add("active");
}

/**
 * validateStep — validates only the fields in the given step.
 * Returns true if all pass, false otherwise.
 *
 * WHY: We validate step-by-step so errors on future steps
 * don't show before the user has seen those fields.
 */
function validateStep(step) {
  let ok = true;

  const req = (id, msg, validator) => {
    const el = getEl(id);
    if (!el) return; // Field not on this page
    if (!validator(el.value)) {
      showError(id, msg);
      ok = false;
    } else clearError(id);
  };

  if (step === 1) {
    req("org_name", "Organisation name is required.", (v) => !isEmpty(v));
    req("reg_number", "Registration number is required.", (v) => !isEmpty(v));
    req("org_type", "Please select an organisation type.", (v) => !!v);
    req(
      "org_profile",
      "Please write at least 20 characters.",
      (v) => v.trim().length >= 20,
    );
  }

  if (step === 2) {
    req("first_name", "First name is required.", (v) => !isEmpty(v));
    req("last_name", "Last name is required.", (v) => !isEmpty(v));
    req("phone", "Enter a valid Malaysian phone number.", (v) =>
      isValidPhone(v),
    );
    req("contact_email", "Enter a valid email address.", (v) =>
      isValidEmail(v),
    );
    req("address", "Address is required.", (v) => !isEmpty(v));
  }

  if (step === 3) {
    const docReg = getEl("doc_reg");
    if (docReg && !docReg.files.length) {
      showError("doc_reg", "Please upload your registration certificate.");
      ok = false;
    } else if (docReg) clearError("doc_reg");
  }

  if (step === 4) {
    req("login_email", "Enter a valid email address.", (v) => isValidEmail(v));
    req(
      "reg_password",
      "Min 8 chars, include uppercase, lowercase and number.",
      (v) => isStrongPassword(v),
    );

    const pw = getEl("reg_password")?.value || "";
    const cpw = getEl("confirm_password");
    if (cpw) {
      if (cpw.value !== pw) {
        showError("confirm_password", "Passwords do not match.");
        ok = false;
      } else clearError("confirm_password");
    }

    const terms = getEl("agreeTerms");
    if (terms && !terms.checked) {
      showError("terms", "You must agree to the Terms of Service.");
      ok = false;
    } else if (terms) clearError("terms");
  }

  return ok;
}

/**
 * checkPasswordStrength — updates the 4-bar strength meter.
 * WHY: Visual feedback guides users toward stronger passwords.
 * Score rules: length≥8, uppercase, number, special char.
 */
function checkPasswordStrength(password) {
  const bars = ["bar1", "bar2", "bar3", "bar4"].map((id) => getEl(id));
  const label = getEl("strengthLabel");
  if (!bars[0]) return;

  let score = 0;
  if (password.length >= 8) score++;
  if (/[A-Z]/.test(password)) score++;
  if (/[0-9]/.test(password)) score++;
  if (/[^A-Za-z0-9]/.test(password)) score++;

  const colours = ["#ef4444", "#f97316", "#eab308", "#22c55e"];
  const labels = ["Too Weak", "Weak", "Good", "Strong 🔒"];

  bars.forEach((bar, i) => {
    if (bar) bar.style.background = i < score ? colours[score - 1] : "#e5e7eb";
  });

  if (label) {
    label.textContent = password.length
      ? labels[score - 1] || "Too Weak"
      : "Enter a password";
    label.style.color = password.length
      ? colours[score - 1] || "#ef4444"
      : "#9ca3af";
  }
}

/**
 * togglePassVisibility — toggles a password field to/from text.
 */
function togglePassVisibility(fieldId, iconId) {
  const field = getEl(fieldId);
  const icon = getEl(iconId);
  if (!field) return;
  const hidden = field.type === "password";
  field.type = hidden ? "text" : "password";
  if (icon)
    icon.className = hidden ? "fas fa-eye-slash text-sm" : "fas fa-eye text-sm";
}

/**
 * initDropZones — sets up drag-and-drop file upload zones.
 * WHY: UC1 requires document uploads. A DnD zone is far better
 * UX than a plain <input type="file">. We intercept dragover to
 * prevent the browser navigating away to display the dropped file.
 */
function initDropZones() {
  setupDropZone("dropZone1", "doc_reg", "fileName1", "doc_reg");
  setupDropZone("dropZone2", "doc_accred", "fileName2", null);
}

function setupDropZone(zoneId, inputId, labelId, errKey) {
  const zone = getEl(zoneId);
  const input = getEl(inputId);
  const label = getEl(labelId);
  if (!zone || !input || !label) return;

  zone.addEventListener("dragover", (e) => {
    e.preventDefault();
    zone.classList.add("dragover");
  });
  zone.addEventListener("dragleave", () => zone.classList.remove("dragover"));
  zone.addEventListener("drop", (e) => {
    e.preventDefault();
    zone.classList.remove("dragover");
    const file = e.dataTransfer.files[0];
    if (file) processUploadedFile(file, input, label, zone, errKey);
  });
  input.addEventListener("change", () => {
    if (input.files[0])
      processUploadedFile(input.files[0], input, label, zone, errKey);
  });
}

function processUploadedFile(file, input, label, zone, errKey) {
  const ALLOWED = ["application/pdf", "image/jpeg", "image/png"];
  const MAX_BYTES = 5 * 1024 * 1024;

  if (!ALLOWED.includes(file.type)) {
    if (errKey) showError(errKey, "Only PDF, JPG, PNG files allowed.");
    input.value = "";
    return;
  }
  if (file.size > MAX_BYTES) {
    if (errKey) showError(errKey, "File must be smaller than 5MB.");
    input.value = "";
    return;
  }

  label.textContent = " " + file.name;
  label.classList.remove("hidden");
  zone.style.borderColor = "#22c55e";
  zone.style.background = "#f0fdf4";
  if (errKey) clearError(errKey);
}

function initRegisterPage() {
  // Character counter for profile textarea
  const profileArea = getEl("org_profile");
  if (profileArea) {
    profileArea.addEventListener("input", function () {
      const counter = getEl("profileCount");
      if (counter) {
        counter.textContent = this.value.length;
        counter.style.color = this.value.length >= 450 ? "#ef4444" : "";
      }
    });
  }

  const regForm = getEl("registerForm");
  if (!regForm) return;

  regForm.addEventListener("submit", function (e) {
    e.preventDefault();
    if (!validateStep(4)) return;

    const btn = getEl("submitBtn");
    const spinner = getEl("submitSpinner");
    if (btn) btn.disabled = true;
    if (spinner) spinner.classList.remove("hidden");

    // Submit form to PHP registerProcess.php
    regForm.submit();
  });
}

/* ============================================================
   10. ADMIN DASHBOARD
   ============================================================ */

function initAdminDashboard() {
  // Table row action buttons
  document.querySelectorAll(".btn-review").forEach((btn) => {
    btn.addEventListener("click", function () {
      const row = this.closest("tr");
      const name = row?.querySelector("h6")?.textContent || "Provider";
      showToast(`Opening review for: ${name}`, "info");
      // In production: window.location.href = "adminApproval.php?id=" + providerId
    });
  });

  // Placeholder chart styling
  document.querySelectorAll(".placeholder-box").forEach((box) => {
    box.style.border = "2px dashed #cbd5e1";
    box.style.color = "#64748b";
    box.style.fontWeight = "600";
  });

  // Stat card counter animation
  animateCounters();
}

/* ============================================================
   11. PROVIDER DASHBOARD
   ============================================================ */

function initProviderDashboard() {
  // Mobile menu for the provider dashboard sidebar
  initMobileNav();

  // Animate stat numbers upward on load
  animateCounters();

  // Action buttons on course table rows
  document.querySelectorAll(".action-btn").forEach((btn) => {
    btn.addEventListener("click", function () {
      const action = this.dataset.action || this.textContent.trim();
      const row = this.closest("tr");
      const name =
        row?.querySelector("h6, td:first-child")?.textContent?.trim() ||
        "Course";

      if (action === "Delete" || action === "delete") {
        confirmDelete(name, () => {
          row?.remove();
          showToast(`"${name}" deleted.`, "success");
        });
      } else {
        showToast(`${action}: ${name}`, "info");
      }
    });
  });
}

/* ============================================================
   12. MANAGE COURSES (UC3)
   ============================================================ */

function initManageCourses() {
  // "Create New Course" button
  const createBtn = document.querySelector(
    ".btn-primary-custom, #createCourseBtn",
  );
  if (createBtn) {
    createBtn.addEventListener("click", () => {
      showToast("Opening course form…", "info");
      // In production: open a Bootstrap modal or navigate to addCourse.php
    });
  }

  // Edit / Delete action buttons
  document.querySelectorAll(".action-btn").forEach((btn) => {
    btn.addEventListener("click", function () {
      const action = this.textContent.trim().toLowerCase();
      const row = this.closest("tr");
      const name = row?.querySelector("h6")?.textContent?.trim() || "Course";

      if (action === "delete") {
        confirmDelete(name, () => {
          row?.remove();
          showToast(`"${name}" has been deleted.`, "success");
        });
      } else if (action === "edit") {
        showToast(`Editing "${name}"…`, "info");
      } else {
        showToast(`${action} — ${name}`, "info");
      }
    });
  });
}

/**
 * confirmDelete — shows a browser-native confirmation before deleting.
 * WHY: Irreversible actions (delete) must always have a confirmation
 * step to prevent accidental data loss.
 *
 * @param {string}   name     - Item name shown in the message
 * @param {Function} callback - Run if user confirms
 */
function confirmDelete(name, callback) {
  if (
    window.confirm(
      `Are you sure you want to delete "${name}"?\nThis action cannot be undone.`,
    )
  ) {
    callback();
  }
}

/* ============================================================
   13. BROWSE COURSES (UC4 — course browsing)
   ============================================================ */

function initBrowseCourses() {
  // ── Search bar — filter course cards as user types ──────────
  // WHY: Dynamic search gives instant results without a page
  // reload. This is a clear DOM manipulation example.
  const searchInput = document.querySelector(
    ".nav-search, input[placeholder*='Search']",
  );
  const courseCards = document.querySelectorAll(
    ".course-card, [data-course-card]",
  );

  if (searchInput && courseCards.length) {
    searchInput.addEventListener("input", function () {
      const query = this.value.toLowerCase().trim();

      courseCards.forEach((card) => {
        const title =
          card
            .querySelector("h3, h4, .course-title")
            ?.textContent.toLowerCase() || "";
        const provider =
          card.querySelector(".provider-name, p")?.textContent.toLowerCase() ||
          "";
        const matches =
          title.includes(query) || provider.includes(query) || query === "";

        // Animate hide/show
        card.style.transition = "opacity 0.2s, transform 0.2s";
        if (matches) {
          card.style.opacity = "1";
          card.style.transform = "scale(1)";
          card.style.display = "";
        } else {
          card.style.opacity = "0";
          card.style.transform = "scale(0.97)";
          setTimeout(() => {
            if (!title.includes(searchInput.value.toLowerCase()))
              card.style.display = "none";
          }, 200);
        }
      });
    });
  }

  // ── Filter checkboxes — show/hide by category ──────────────
  document.querySelectorAll("input[type='checkbox']").forEach((cb) => {
    cb.addEventListener("change", () => {
      showToast("Filters updated", "info", 1500);
    });
  });

  // ── Sort dropdown ──────────────────────────────────────────
  const sortSelect = document.querySelector("select");
  if (sortSelect) {
    sortSelect.addEventListener("change", function () {
      showToast(
        `Sorted by: ${this.options[this.selectedIndex].text}`,
        "info",
        1500,
      );
    });
  }

  // ── Course card click → course detail ─────────────────────
  courseCards.forEach((card) => {
    card.addEventListener("click", function () {
      window.location.href = "courseDetail.php";
    });
  });

  // ── "Clear All" filters button ────────────────────────────
  const clearBtn = document.querySelector(
    "button[data-action='clear'], .clear-filters",
  );
  if (clearBtn) {
    clearBtn.addEventListener("click", () => {
      document
        .querySelectorAll("input[type='checkbox']")
        .forEach((cb) => (cb.checked = false));
      courseCards.forEach((card) => {
        card.style.display = "";
        card.style.opacity = "1";
      });
      showToast("Filters cleared", "success", 1500);
    });
  }
}

/* ============================================================
   14. COURSE DETAIL PAGE
   ============================================================ */

function initCourseDetail() {
  // Tab switching (Overview / Curriculum / Instructor / Reviews)
  const tabs = document.querySelectorAll("[data-tab]");
  const panels = document.querySelectorAll("[data-panel]");

  tabs.forEach((tab) => {
    tab.addEventListener("click", function () {
      const target = this.dataset.tab;

      // Update tab active state
      tabs.forEach((t) =>
        t.classList.remove(
          "active",
          "border-b-2",
          "border-blue-600",
          "text-blue-600",
        ),
      );
      this.classList.add(
        "active",
        "border-b-2",
        "border-blue-600",
        "text-blue-600",
      );

      // Show target panel
      panels.forEach((p) => p.classList.add("hidden"));
      document
        .querySelector(`[data-panel="${target}"]`)
        ?.classList.remove("hidden");
    });
  });

  // Enrol button → enrolment page
  document.querySelectorAll("[data-enrol], .enrol-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      window.location.href = "enrolment.php";
    });
  });
}

/* ============================================================
   15. ADMIN APPROVAL PAGE (UC2)
   ============================================================ */

function initAdminApproval() {
  // Approve buttons
  document
    .querySelectorAll("[data-action='approve'], .btn-approve")
    .forEach((btn) => {
      btn.addEventListener("click", function () {
        const row = this.closest("tr, .application-card");
        const name =
          row?.querySelector("h6, .provider-name")?.textContent?.trim() ||
          "Provider";

        if (
          window.confirm(`Approve "${name}"? They will be notified by email.`)
        ) {
          if (row) {
            // Update status badge in the DOM
            const badge = row.querySelector(
              ".status-badge, .status-pill-pending",
            );
            if (badge) {
              badge.textContent = " Approved";
              badge.className = "status-badge status-published";
            }
            // Disable the action buttons
            row.querySelectorAll("button").forEach((b) => (b.disabled = true));
          }
          showToast(`"${name}" has been approved.`, "success");
        }
      });
    });

  // Reject buttons
  document
    .querySelectorAll("[data-action='reject'], .btn-reject")
    .forEach((btn) => {
      btn.addEventListener("click", function () {
        const row = this.closest("tr, .application-card");
        const name =
          row?.querySelector("h6, .provider-name")?.textContent?.trim() ||
          "Provider";

        if (
          window.confirm(
            `Reject "${name}"? This action will notify the provider.`,
          )
        ) {
          if (row) {
            const badge = row.querySelector(
              ".status-badge, .status-pill-pending",
            );
            if (badge) {
              badge.textContent = " Rejected";
              badge.className = "status-badge status-rejected";
            }
            row.querySelectorAll("button").forEach((b) => (b.disabled = true));
          }
          showToast(`"${name}" has been rejected.`, "error");
        }
      });
    });
}

/* ============================================================
   SHARED: ANIMATED STAT COUNTERS
   WHY: Counting up from 0 to the final number draws attention
   to key metrics on dashboard pages. This uses DOM manipulation
   with requestAnimationFrame for smooth 60fps animation.
   ============================================================ */

function animateCounters() {
  document.querySelectorAll(".stat-value, [data-counter]").forEach((el) => {
    const raw = el.textContent.replace(/[^0-9.]/g, "");
    const target = parseFloat(raw);
    if (!target || isNaN(target)) return;

    const prefix = el.textContent.match(/^[^0-9]*/)?.[0] || "";
    const suffix = el.textContent.match(/[^0-9]*$/)?.[0] || "";
    const start = performance.now();
    const dur = 1200;

    function tick(now) {
      const progress = Math.min((now - start) / dur, 1);
      const eased = 1 - Math.pow(1 - progress, 3); // ease-out cubic
      const current = Math.round(eased * target);

      el.textContent = prefix + current.toLocaleString() + suffix;

      if (progress < 1) requestAnimationFrame(tick);
    }

    requestAnimationFrame(tick);
  });
}

/* ============================================================
   16. INIT ROUTER
   Detects which page we are on and runs the correct init.
   WHY: A single JS file means every function is defined but
   only the relevant ones run per-page. Guards (if !el return)
   throughout ensure no errors on pages missing those elements.
   ============================================================ */

document.addEventListener("DOMContentLoaded", () => {
  // Always run these on every page
  attachRealtimeValidation();
  highlightActiveNavLink();

  // Only run sidebar nav on dashboard/admin pages that have .sidebar element
  if (document.querySelector(".sidebar")) {
    initMobileNav();
  }

  // Detect current page from filename
  const page = window.location.pathname.split("/").pop() || "index.php";

  if (page === "login.php") initLoginPage();
  if (page === "register.php") initRegisterPage();
  if (page === "enrolment.php") {
    updateEnrolProgress(1);
  }
  if (page === "reviewCourse.php") {
    initStarRating();
    initReviewForm();
  }
  if (page === "adminDashboard.php") initAdminDashboard();
  if (page === "adminApproval.php") initAdminApproval();
  if (page === "providerDashboard.php") initProviderDashboard();
  if (page === "manageCourses.php") initManageCourses();
  if (page === "browseCourse.php") initBrowseCourses();
  if (page === "courseDetail.php") initCourseDetail();

  // Animate counters on any dashboard page
  if (page.includes("Dashboard") || page.includes("dashboard"))
    animateCounters();
});

/* ============================================================
   LOGIN PAGE — TAB SWITCHER
   ============================================================ */

/**
 * switchTab — switches between Learner / Provider / Officer login tabs.
 * Updates tab styles, role hidden input, and subtitle text.
 * CALLED FROM HTML: onclick="switchTab('learner')"
 */
function switchTab(role) {
  const tabs = {
    learner: getEl("tab-learner"),
    provider: getEl("tab-provider"),
    admin: getEl("tab-admin"),
  };
  const title = getEl("loginTitle");
  const roleIn = getEl("roleInput");
  const provNote = getEl("providerRegNote");

  // Reset all tabs to inactive
  Object.values(tabs).forEach((t) => {
    if (t) {
      t.className = "flex-1 pb-3 text-sm tab-inactive";
    }
  });

  // Activate clicked tab
  const active = tabs[role];
  if (active) active.className = "flex-1 pb-3 text-sm tab-active";

  // Update form role hidden input
  if (roleIn) roleIn.value = role;

  // Update title and provider note
  const titles = {
    learner: "Welcome back, Learner",
    provider: "Provider Sign In",
    admin: "Ministry Officer Login",
  };
  if (title) title.textContent = titles[role] || "Sign In";
  if (provNote) provNote.classList.toggle("hidden", role !== "provider");
}

/**
 * togglePassword — show/hide password on login.php.
 * CALLED FROM HTML: onclick="togglePassword()"
 */
function togglePassword() {
  const pw = getEl("password");
  const icon = getEl("eyeIcon");
  if (!pw) return;
  const hidden = pw.type === "password";
  pw.type = hidden ? "text" : "password";
  if (icon)
    icon.className = hidden ? "fas fa-eye-slash text-sm" : "fas fa-eye text-sm";
}
