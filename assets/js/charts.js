/* =====================================================================
   EventEase - charts.js
   Small SVG charts written in plain JavaScript (no chart library).
   Each function receives a container element and data, and draws an <svg>.
     EEChart.barLine(el, {labels, bars, line, barName, lineName})
     EEChart.donut(el, {items:[{label, value, color}]})
     EEChart.hbar(el, {labels, values, format})
     EEChart.line(el, {labels, values, name})
   ===================================================================== */

const EEChart = (function () {
    const NS = "http://www.w3.org/2000/svg";
    const PURPLE = "#5b3fd6", LAVENDER = "#c9bdfb", NAVY = "#141a33";
    const tip = document.getElementById("chartTip");

    function svg(width, height) {
        const s = document.createElementNS(NS, "svg");
        s.setAttribute("viewBox", "0 0 " + width + " " + height);
        s.setAttribute("role", "img");
        return s;
    }
    function add(parent, name, attrs, text) {
        const node = document.createElementNS(NS, name);
        for (const key in attrs) node.setAttribute(key, attrs[key]);
        if (text !== undefined) node.textContent = text;
        parent.appendChild(node);
        return node;
    }
    function short(n) {
        if (n >= 1000000) return (n / 1000000).toFixed(1).replace(".0", "") + "M";
        if (n >= 1000) return (n / 1000).toFixed(1).replace(".0", "") + "k";
        return String(Math.round(n));
    }
    function niceMax(v) {
        if (v <= 0) return 1;
        const p = Math.pow(10, Math.floor(Math.log10(v)));
        const steps = [1, 2, 2.5, 5, 10];
        for (const s of steps) if (v <= s * p) return s * p;
        return 10 * p;
    }
    function showTip(event, text) {
        if (!tip) return;
        tip.textContent = text;
        tip.style.display = "block";
        tip.style.left = event.clientX + 12 + "px";
        tip.style.top = event.clientY - 30 + "px";
    }
    function hideTip() { if (tip) tip.style.display = "none"; }
    function hover(node, text) {
        node.addEventListener("mousemove", function (e) { showTip(e, text); });
        node.addEventListener("mouseleave", hideTip);
        node.setAttribute("tabindex", "0");
        node.setAttribute("aria-label", text);
    }
    function empty(el, message) {
        el.innerHTML = '<p class="muted" style="padding:30px 0;text-align:center">' + message + "</p>";
    }

    /** Bars (e.g. revenue) with a line on a second axis (e.g. bookings). */
    function barLine(el, d) {
        const W = 560, H = 250, L = 48, R = 40, T = 16, B = 30;
        const s = svg(W, H);
        const maxBar = niceMax(Math.max.apply(null, d.bars.concat([0])));
        const maxLine = niceMax(Math.max.apply(null, d.line.concat([0])));
        const plotW = W - L - R, plotH = H - T - B, n = d.labels.length;
        const slot = plotW / n;
        const grid = add(s, "g", { class: "grid" });
        const axis = add(s, "g", { class: "axis" });
        for (let i = 0; i <= 4; i++) {
            const y = T + plotH - (plotH * i) / 4;
            add(grid, "line", { x1: L, x2: W - R, y1: y, y2: y });
            add(axis, "text", { x: L - 8, y: y + 4, "text-anchor": "end" }, short((maxBar * i) / 4));
            add(axis, "text", { x: W - R + 8, y: y + 4 }, short((maxLine * i) / 4));
        }
        d.bars.forEach(function (v, i) {
            const h = (v / maxBar) * plotH;
            const x = L + i * slot + slot * 0.2;
            const rect = add(s, "rect", { x: x, y: T + plotH - h, width: slot * 0.6, height: Math.max(h, 0), rx: 5, fill: i === n - 1 ? PURPLE : LAVENDER });
            hover(rect, d.labels[i] + ": " + (d.barName || "") + " " + Math.round(v).toLocaleString("en-US"));
            add(axis, "text", { x: L + i * slot + slot / 2, y: H - 8, "text-anchor": "middle" }, d.labels[i]);
        });
        const pts = d.line.map(function (v, i) {
            return [L + i * slot + slot / 2, T + plotH - (v / maxLine) * plotH];
        });
        add(s, "polyline", { points: pts.map(function (p) { return p.join(","); }).join(" "), fill: "none", stroke: NAVY, "stroke-width": 2.2 });
        pts.forEach(function (p, i) {
            const c = add(s, "circle", { cx: p[0], cy: p[1], r: 4.5, fill: "#fff", stroke: NAVY, "stroke-width": 2 });
            hover(c, d.labels[i] + ": " + d.line[i] + " " + (d.lineName || ""));
        });
        el.innerHTML = "";
        el.appendChild(s);
        const legend = document.createElement("div");
        legend.className = "legend";
        legend.innerHTML = '<span><i style="background:' + LAVENDER + '"></i>' + (d.barName || "") + " (left)</span>" +
            '<span><i style="background:' + NAVY + '"></i>' + (d.lineName || "") + " (right)</span>";
        el.appendChild(legend);
    }

    /** Donut chart with a legend. */
    function donut(el, d) {
        const total = d.items.reduce(function (a, b) { return a + b.value; }, 0);
        if (!total) return empty(el, "No data yet.");
        const s = svg(160, 160), cx = 80, cy = 80, r = 62, w = 22;
        let angle = -Math.PI / 2;
        d.items.forEach(function (item) {
            if (!item.value) return;
            const part = (item.value / total) * Math.PI * 2;
            const end = angle + part - (part >= Math.PI * 2 ? 0.0001 : 0);
            const large = part > Math.PI ? 1 : 0;
            const p = "M" + (cx + r * Math.cos(angle)) + " " + (cy + r * Math.sin(angle)) +
                " A" + r + " " + r + " 0 " + large + " 1 " + (cx + r * Math.cos(end)) + " " + (cy + r * Math.sin(end));
            const path = add(s, "path", { d: p, fill: "none", stroke: item.color, "stroke-width": w });
            hover(path, item.label + ": " + item.value + " (" + Math.round((item.value / total) * 100) + "%)");
            angle += part;
        });
        add(s, "text", { x: cx, y: cy - 2, "text-anchor": "middle", class: "value", style: "font-size:22px" }, total);
        add(s, "text", { x: cx, y: cy + 16, "text-anchor": "middle", class: "label" }, "bookings");
        const wrap = document.createElement("div");
        wrap.className = "donut-wrap";
        wrap.appendChild(s);
        const list = document.createElement("div");
        d.items.forEach(function (item) {
            const row = document.createElement("div");
            row.className = "list-row";
            row.innerHTML = '<span><i style="display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:8px;background:' + item.color + '"></i>' + item.label + "</span>";
            const b = document.createElement("b");
            b.textContent = item.value + " (" + Math.round((item.value / total) * 100) + "%)";
            row.appendChild(b);
            list.appendChild(row);
        });
        wrap.appendChild(list);
        el.innerHTML = "";
        el.appendChild(wrap);
    }

    /** Horizontal bars, best for long labels such as event names. */
    function hbar(el, d) {
        if (!d.values.length) return empty(el, "No ticket sales yet.");
        const rowH = 34, L = 170, R = 60, W = 560, H = d.values.length * rowH + 10;
        const s = svg(W, H);
        const max = Math.max.apply(null, d.values);
        d.values.forEach(function (v, i) {
            const y = 6 + i * rowH;
            const label = d.labels[i].length > 24 ? d.labels[i].slice(0, 23) + "…" : d.labels[i];
            add(s, "text", { x: L - 10, y: y + 18, "text-anchor": "end", class: "label" }, label);
            const w = (v / max) * (W - L - R);
            const rect = add(s, "rect", { x: L, y: y + 4, width: Math.max(w, 2), height: 20, rx: 5, fill: i === 0 ? PURPLE : LAVENDER });
            hover(rect, d.labels[i] + ": " + v.toLocaleString("en-US") + " " + (d.unit || ""));
            add(s, "text", { x: L + w + 6, y: y + 18, class: "value" }, short(v));
        });
        el.innerHTML = "";
        el.appendChild(s);
    }

    /** Simple line with area, e.g. customer growth. */
    function line(el, d) {
        const W = 560, H = 220, L = 40, R = 16, T = 16, B = 30;
        const s = svg(W, H);
        const max = niceMax(Math.max.apply(null, d.values.concat([0])));
        const plotW = W - L - R, plotH = H - T - B, n = d.values.length;
        const grid = add(s, "g", { class: "grid" }), axis = add(s, "g", { class: "axis" });
        for (let i = 0; i <= 4; i++) {
            const y = T + plotH - (plotH * i) / 4;
            add(grid, "line", { x1: L, x2: W - R, y1: y, y2: y });
            add(axis, "text", { x: L - 8, y: y + 4, "text-anchor": "end" }, short((max * i) / 4));
        }
        const pts = d.values.map(function (v, i) {
            return [L + (n === 1 ? plotW / 2 : (plotW * i) / (n - 1)), T + plotH - (v / max) * plotH];
        });
        const area = "M" + pts[0][0] + " " + (T + plotH) + " L" + pts.map(function (p) { return p.join(" "); }).join(" L") + " L" + pts[n - 1][0] + " " + (T + plotH) + " Z";
        add(s, "path", { d: area, fill: PURPLE, "fill-opacity": 0.1 });
        add(s, "polyline", { points: pts.map(function (p) { return p.join(","); }).join(" "), fill: "none", stroke: PURPLE, "stroke-width": 2.4 });
        pts.forEach(function (p, i) {
            const c = add(s, "circle", { cx: p[0], cy: p[1], r: 4, fill: PURPLE });
            hover(c, d.labels[i] + ": " + d.values[i] + " " + (d.name || ""));
            add(axis, "text", { x: p[0], y: H - 8, "text-anchor": "middle" }, d.labels[i]);
        });
        el.innerHTML = "";
        el.appendChild(s);
    }

    return { barLine: barLine, donut: donut, hbar: hbar, line: line };
})();
