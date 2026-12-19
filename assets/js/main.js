/* =====================================================================
   EventEase - main.js (vanilla JavaScript, no libraries)
   1. Mobile menu   2. Form validation   3. Ticket total + live seats
   4. Live event search   5. Payment form helpers   6. Image preview
   Server-side PHP validation ALWAYS runs too; this only gives faster feedback.
   ===================================================================== */

const BASE = window.EE_BASE || "/";

// ---------- 1. Mobile menu ----------
const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");
if (menuToggle && navLinks) {
    menuToggle.addEventListener("click", function () {
        const open = navLinks.classList.toggle("open");
        menuToggle.setAttribute("aria-expanded", open);
    });
}

// ---------- 2. Form validation (fields with data-rule="...") ----------
function fieldError(input, message) {
    let note = input.parentElement.querySelector(".field-error");
    if (!note) {
        note = document.createElement("span");
        note.className = "field-error";
        note.setAttribute("role", "alert");
        input.parentElement.appendChild(note);
    }
    note.textContent = message;
    input.classList.toggle("is-invalid", message !== "");
    input.setAttribute("aria-invalid", message !== "" ? "true" : "false");
}

function checkField(input) {
    const value = input.value.trim();
    const rule = input.dataset.rule;
    let message = "";
    if (rule === "required" && value === "") message = "This field is required.";
    if (rule === "name" && value.length < 3) message = "Enter at least 3 characters.";
    if (rule === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) message = "Enter a valid email address.";
    if (rule === "phone" && !/^03\d{9}$/.test(value)) message = "Use 11 digits starting with 03, e.g. 03001234567.";
    if (rule === "password" && !(value.length >= 8 && /[A-Za-z]/.test(value) && /\d/.test(value))) message = "8+ characters with a letter and a number.";
    if (rule === "confirm") {
        const pass = input.form.querySelector("[name=password]");
        if (pass && value !== pass.value) message = "Passwords do not match.";
    }
    if (rule === "positive" && !(Number(value) >= 1)) message = "Enter 1 or more.";
    if (rule === "nonnegative" && (value === "" || Number(value) < 0)) message = "Enter 0 or more.";
    if (rule === "qty") {
        const max = Number(input.max);
        if (!Number.isInteger(Number(value)) || Number(value) < 1 || Number(value) > max) message = "Choose between 1 and " + max + ".";
    }
    fieldError(input, message);
    return message === "";
}

document.querySelectorAll("form.validate-form").forEach(function (form) {
    const fields = form.querySelectorAll("[data-rule]");
    fields.forEach(function (input) {
        input.addEventListener("blur", function () { checkField(input); });
    });
    form.addEventListener("submit", function (event) {
        let ok = true;
        fields.forEach(function (input) { if (!checkField(input)) ok = false; });
        if (!ok) {
            event.preventDefault();
            const first = form.querySelector(".is-invalid");
            if (first) first.focus();
            return;
        }
        // Stop double clicks: disable the button after the first submit
        const button = form.querySelector("button[type=submit], button:not([type])");
        if (button && form.id === "bookForm") {
            button.disabled = true;
            button.textContent = "Please wait...";
        }
    });
});

// ---------- 3. Ticket total + live seat count ----------
function formatPKR(amount) {
    return "PKR " + Math.round(amount).toLocaleString("en-US");
}
const qty = document.getElementById("quantity");
const totalEl = document.getElementById("totalAmount");
if (qty && totalEl) {
    const updateTotal = function () {
        const n = Math.max(0, Number(qty.value) || 0);
        totalEl.textContent = formatPKR(n * Number(qty.dataset.price));
    };
    qty.addEventListener("input", updateTotal);
    updateTotal();
}

const seatsEl = document.getElementById("seatsLeft");
if (seatsEl) {
    setInterval(function () {
        fetch(BASE + "api/seats.php?id=" + encodeURIComponent(seatsEl.dataset.event))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                seatsEl.textContent = data.seats;
                if (qty) {
                    qty.max = Math.min(10, data.seats);
                    const btn = document.getElementById("bookBtn");
                    if (data.seats <= 0 && btn) { btn.disabled = true; btn.textContent = "Sold out"; }
                }
            })
            .catch(function () { /* network hiccup: try again next time */ });
    }, 15000);
}

// ---------- 4. Live search on events.php ----------
const liveSearch = document.getElementById("liveSearch");
const results = document.getElementById("eventResults");
const resultCount = document.getElementById("resultCount");
const filterForm = document.getElementById("filterForm");
if (liveSearch && results && filterForm) {
    let timer = null;
    const runSearch = function () {
        const params = new URLSearchParams(new FormData(filterForm));
        fetch(BASE + "api/events.php?" + params.toString())
            .then(function (r) { return r.json(); })
            .then(function (data) {
                results.innerHTML = data.html;            // HTML is escaped by PHP
                resultCount.textContent = data.count + (data.count === 1 ? " event" : " events") + " found";
                history.replaceState(null, "", "?" + params.toString());
            });
    };
    liveSearch.addEventListener("input", function () {
        clearTimeout(timer);
        timer = setTimeout(runSearch, 300);
    });
    filterForm.querySelectorAll("select, input[type=date]").forEach(function (el) {
        el.addEventListener("change", runSearch);
    });
}

// ---------- 5. Payment form ----------
const payForm = document.getElementById("paymentForm");
if (payForm && payForm.querySelector("[name=method]")) {
    const cardBox = document.getElementById("cardFields");
    const walletBox = document.getElementById("walletFields");
    payForm.querySelectorAll("[name=method]").forEach(function (radio) {
        radio.addEventListener("change", function () {
            const card = radio.value === "card";
            cardBox.classList.toggle("sr-only", !card);
            walletBox.classList.toggle("sr-only", card);
        });
    });
    const number = document.getElementById("card_number");
    number.addEventListener("input", function () {
        const digits = number.value.replace(/\D/g, "").slice(0, 16);
        number.value = digits.replace(/(\d{4})(?=\d)/g, "$1 ");
    });
    const expiry = document.getElementById("expiry");
    expiry.addEventListener("input", function () {
        let v = expiry.value.replace(/\D/g, "").slice(0, 4);
        if (v.length > 2) v = v.slice(0, 2) + "/" + v.slice(2);
        expiry.value = v;
    });
    payForm.addEventListener("submit", function (event) {
        const method = payForm.querySelector("[name=method]:checked").value;
        let ok = true;
        if (method === "card") {
            const name = document.getElementById("card_name");
            const cvv = document.getElementById("cvv");
            fieldError(name, name.value.trim().length < 3 ? "Enter the name on the card." : "");
            fieldError(number, number.value.replace(/\D/g, "").length !== 16 ? "Card number must be 16 digits." : "");
            const m = expiry.value.match(/^(0[1-9]|1[0-2])\/(\d{2})$/);
            let expMsg = m ? "" : "Use MM/YY, e.g. 12/29.";
            if (m && new Date(2000 + Number(m[2]), Number(m[1]), 0, 23, 59) < new Date()) expMsg = "This card has expired.";
            fieldError(expiry, expMsg);
            fieldError(cvv, /^\d{3}$/.test(cvv.value) ? "" : "CVV must be 3 digits.");
            ok = !cardBox.querySelector(".is-invalid");
        } else {
            const provider = document.getElementById("provider");
            const wallet = document.getElementById("wallet_number");
            fieldError(provider, provider.value ? "" : "Choose a wallet.");
            fieldError(wallet, /^03\d{9}$/.test(wallet.value) ? "" : "Use 11 digits starting with 03.");
            ok = !walletBox.querySelector(".is-invalid");
        }
        if (!ok) event.preventDefault();
        else payForm.querySelector("button[type=submit]").disabled = true;   // no double payment
    });
}

// ---------- 6. Image preview before upload ----------
document.querySelectorAll("input[type=file][data-preview]").forEach(function (input) {
    input.addEventListener("change", function () {
        const img = document.getElementById(input.dataset.preview);
        const file = input.files[0];
        if (!img || !file) return;
        if (file.size > 2 * 1024 * 1024) {
            fieldError(input, "Images must be 2 MB or smaller.");
            input.value = "";
            return;
        }
        fieldError(input, "");
        img.src = URL.createObjectURL(file);
    });
});
