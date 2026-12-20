// Shared buttons, menus and table helpers.

// 1. Keep page names and icons in the same order.
const pages = [
    "Dashboard",
    "Orders",
    "Menu",
    "Members",
    "Reports",
    "Reservations",
    "Inventory",
    "Activity logs",
];

const symbols = [
    "layout-dashboard",
    "shopping-bag",
    "utensils",
    "users",
    "chart-no-axes-combined",
    "calendar-days",
    "package",
    "history",
];

const money = (n) => "RM " + n.toFixed(2);
const sum = (list) => list.reduce((n, o) => n + o.amount, 0);

const initials = (name) =>
    name
        .split(" ")
        .map((w) => w[0])
        .slice(0, 2)
        .join("");

const person = (name) => `
    <div class="person">
        <span class="avatar">${initials(name)}</span>
        ${name}
    </div>
`;

// Use the same colours wherever a status appears.
function statusText(label) {
    let colour = "";

    if (["Pending", "Low stock", "Unpaid"].includes(label)) {
        colour = "warning";
    } else if (
        [
            "Out of stock",
            "Sold out",
            "Rejected",
            "Cancelled",
            "No-show",
            "Failed",
            "Refunded",
        ].includes(label)
    ) {
        colour = "danger";
    } else if (label === "Arrived") {
        colour = "arrived";
    }

    return `<span class="badge ${colour}">${esc(label)}</span>`;
}

function badge(yes, a = "Paid", b = "Pending") {
    return statusText(yes ? a : b);
}

const esc = (s) =>
    s
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;");

let page = Math.max(0, Math.min(7, parseInt(params.get("view")) || 0));
let period = 1;
let offset = 0;

const view = document.querySelector("#view");
const modal = document.querySelector("#modal");

// 2. Show food and drinks in one list per type.
let type = "ALL";

function menuType(dish) {
    return ["Iced Drinks", "Soda Drinks"].includes(dish.category) ? "DRINK" : "FOOD";
}

function matchesType(dish) {
    return type === "ALL" || menuType(dish) === type;
}

function chooseType(value) {
    type = value;
    offset = 0;

    for (const button of document.querySelectorAll("#types button")) {
        const active = button.textContent === type;

        button.classList.toggle("selected", active);
        button.setAttribute("aria-pressed", active);
    }

    const category = document.querySelector("#category");

    const groups = new Set(dishes.filter(matchesType).map((dish) => dish.category));

    category.replaceChildren(new Option("All categories"));

    for (const group of groups) {
        category.add(new Option(group));
    }

    searchRows();
}

// 3. Current stock stays the same when the sales dates change.
function stockAlerts() {
    const alerts = stock
        .filter((item) => stockLabel(item) !== "In stock")
        .sort((a, b) => a[1] / a[2] - b[1] / b[2]);

    const entries = alerts.slice(0, 3).map((item) => {
        const [name, amount, min, unit] = item;

        return `
            <article>
                <div class="pair">
                    <b>${esc(name)}</b>
                    ${statusText(stockLabel(item))}
                </div>

                <p>${amount} ${esc(unit)} left · Minimum ${min} ${esc(unit)}</p>

                <div class="meter">
                    <div
                        style="background:#d6a117;width:${(100 * amount) / (min || 1)}%"
                    >
                    </div>
                </div>
            </article>
        `;
    });

    return `
        <section class="panel stock-strip">
            <div>
                <h2>Stock alerts (${alerts.length})</h2>
                <button class="text" onclick="go(6);attention()">
                    View affected items ${icon("arrow-up-right")}
                </button>
            </div>
            ${entries.join("") || "<p>All ingredients are above their minimum.</p>"}
        </section>
    `;
}

// 4. Reset the page and filters when the admin switches sections.
function go(n) {
    if (n === 5) {
        resetFilters(todayDate);
        calendarOpen = false;
    }

    if (n === 2) {
        type = "ALL";
    }

    page = n;
    offset = 0;

    render();
    window.scrollTo(0, 0);
}

function action(label, fn, symbol, css = "primary") {
    return `<button class="${css}" onclick="${fn}">${icon(symbol)}${label}</button>`;
}

// 5. Use the same table layout on every page.
function table(cols, rows) {
    const headings = cols.map((title) => `<th>${title}</th>`);
    const empty = '<tr><td colspan="8">No matching results</td></tr>';

    return `
        <div class="scroll">
            <table>
                <thead>
                    <tr>${headings.join("")}</tr>
                </thead>
                <tbody>${rows || empty}</tbody>
            </table>
        </div>
    `;
}

// 6. Stop Enter from also pressing Close when the window opens.
function openRow(event, rowElement) {
    if (event.key === "Enter") {
        event.preventDefault();
        rowElement.click();
    }
}

function row(cells, fn) {
    const columns = cells.map((value) => `<td>${value}</td>`);

    return `
        <tr
            data-id
            tabindex="0"
            onclick="${fn}"
            onkeydown="openRow(event, this)"
        >
            ${columns.join("")}
        </tr>
    `;
}
