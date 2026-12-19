/* =====================================================================
   EventEase - dashboard.js
   Sidebar toggle, charts embedded in pages, the analytics page (loads
   JSON from api/analytics.php) and the notification bell counter.
   ===================================================================== */

// ---------- Sidebar on small screens ----------
const sideToggle = document.getElementById("sideToggle");
const sidebar = document.getElementById("sidebar");
if (sideToggle && sidebar) {
    sideToggle.addEventListener("click", function (e) {
        e.stopPropagation();
        const open = sidebar.classList.toggle("open");
        sideToggle.setAttribute("aria-expanded", open);
    });
    document.addEventListener("click", function (e) {
        if (sidebar.classList.contains("open") && !sidebar.contains(e.target)) sidebar.classList.remove("open");
    });
}

// ---------- Charts whose data is printed by PHP in data-config ----------
document.querySelectorAll("[data-chart]").forEach(function (el) {
    const config = JSON.parse(el.dataset.config || "{}");
    const type = el.dataset.chart;
    if (type === "bar-line") EEChart.barLine(el, config);
    if (type === "donut") EEChart.donut(el, config);
    if (type === "hbar") EEChart.hbar(el, config);
    if (type === "line") EEChart.line(el, config);
});

// ---------- Analytics page: fetch JSON and draw every chart ----------
const analytics = document.getElementById("analytics");
if (analytics) {
    const slot = function (name) { return analytics.querySelector('[data-slot="' + name + '"]'); };
    const money = function (n) { return "PKR " + Math.round(n).toLocaleString("en-US"); };

    const load = function (months) {
        fetch(analytics.dataset.endpoint + "?months=" + months)
            .then(function (r) { return r.json(); })
            .then(function (d) {
                analytics.querySelector('[data-total="revenue"]').textContent = money(d.totals.revenue);
                analytics.querySelector('[data-total="tickets"]').textContent = d.totals.tickets.toLocaleString("en-US");
                analytics.querySelector('[data-total="bookings"]').textContent = d.totals.bookings;
                analytics.querySelector('[data-total="customers"]').textContent = d.totals.customers;

                EEChart.barLine(slot("revenue"), { labels: d.months, bars: d.revenue, line: d.tickets, barName: "Revenue (PKR)", lineName: "Tickets" });
                EEChart.donut(slot("status"), { items: [
                    { label: "Confirmed", value: d.status.confirmed || 0, color: "#198754" },
                    { label: "Pending", value: d.status.pending || 0, color: "#e0a93b" },
                    { label: "Cancelled", value: d.status.cancelled || 0, color: "#c0353f" },
                ] });
                EEChart.hbar(slot("events"), { labels: d.topEvents.map(function (e) { return e.title; }), values: d.topEvents.map(function (e) { return e.tickets; }), unit: "tickets" });
                EEChart.line(slot("growth"), { labels: d.months, values: d.customerGrowth, name: "customers" });
                EEChart.line(slot("bookings"), { labels: d.months, values: d.bookings, name: "bookings" });

                // Popular events table (built with textContent = safe)
                const box = slot("popular");
                box.innerHTML = "";
                if (!d.topEvents.length) box.innerHTML = '<p class="muted">No ticket sales yet.</p>';
                d.topEvents.forEach(function (e, i) {
                    const row = document.createElement("div");
                    row.className = "list-row";
                    const name = document.createElement("span");
                    name.textContent = (i + 1) + ". " + e.title;
                    const value = document.createElement("b");
                    value.textContent = e.tickets + " tickets · " + money(e.revenue);
                    row.appendChild(name);
                    row.appendChild(value);
                    box.appendChild(row);
                });
            });
    };
    const range = document.querySelector("[data-analytics-range]");
    range.addEventListener("change", function () { load(range.value); });
    load(range.value);
}

// ---------- Notification bell: refresh the unread count every 30 s ----------
const bell = document.querySelector(".topbar .bell");
if (bell) {
    setInterval(function () {
        fetch(window.EE_BASE + "api/notifications.php")
            .then(function (r) { return r.json(); })
            .then(function (d) {
                let badge = bell.querySelector(".count");
                if (d.unread > 0) {
                    if (!badge) { badge = document.createElement("span"); badge.className = "count"; bell.appendChild(badge); }
                    badge.textContent = d.unread;
                } else if (badge) {
                    badge.remove();
                }
                bell.setAttribute("aria-label", "Notifications, " + d.unread + " unread");
            })
            .catch(function () {});
    }, 30000);
}
