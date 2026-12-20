// Build the selected page and draw the sales chart.

// 1. Build the sidebar and show how many orders and ingredients need attention.
function showNavigation() {
    const sections = { 0: "Workspace", 4: "Analytics", 7: "System" };
    const order = [0, 1, 2, 3, 5, 6, 4, 7];

    const links = order.map((index) => {
        const title = sections[index];
        const heading = title ? `<small>${title}</small>` : "";
        const active = page === index ? "on" : "";
        let count = "";

        if (index === 1) {
            count = `<b>${orders.filter(orderOpen).length}</b>`;
        }

        if (index === 6) {
            const low = stock.filter((item) => stockLabel(item) !== "In stock");

            count = `<b>${low.length}</b>`;
        }

        return `
            ${heading}

            <button onclick="go(${index})" class="${active}">
                ${icon(symbols[index])}${pages[index]}${count}
            </button>
        `;
    });

    document.querySelector("#nav").innerHTML = links.join("");

    const expanded = !document.body.classList.contains("closed");

    document.querySelector("#top").innerHTML = `
        <div class="row">
            <button
                id="collapse"
                class="text"
                aria-label="Toggle sidebar"
                title="Toggle sidebar"
                aria-expanded="${expanded}"
                onclick="collapse()"
            >
                <svg
                    width="19"
                    height="19"
                    viewBox="0 0 20 20"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                >
                    <rect
                        x="1"
                        y="3"
                        width="18"
                        height="14"
                        rx="2"
                    />
                    <path d="M7 3v14"/>
                </svg>
            </button>
            <b>Wazzaabi</b>
            / Bintulu
            <span class="preview">Administrator</span>
        </div>

        <div class="row muted">${icon("calendar-days")}${dateLabel(todayDate)}</div>
    `;
}

// 2. Show the buttons that belong to the current page.
function pageButtons(start, end) {
    if (page === 0) {
        return action("View report", "go(4)", "file-text");
    }

    if (page === 4) {
        const download = `
            <button class="text" onclick="exportCSV(${start}, ${end})">Export CSV</button>
        `;

        return download + action("Print report", "window.print()", "printer");
    }

    if (page === 2) {
        return action("Add dish", "edit(-1)", "plus");
    }

    if (page === 6) {
        const history = `
            <button class="text" onclick="archiveList()">
                Archived (${archived.length})
            </button>
        `;

        const list = action(
            "Restock shopping list",
            "shoppingList()",
            "list",
            "settings9",
        );

        const add = action("Add ingredient", "ingredient()", "plus");

        return history + list + add;
    }

    return "";
}

// 3. Pick the dates and find the orders for the same number of days before them.
function render() {
    showNavigation();

    if (page === 5) {
        return reservations();
    }

    const monday = today - ((new Date(today * 86400000).getUTCDay() + 6) % 7);

    const firstOfMonth = dayNumber(todayDate.slice(0, 8) + "01");
    const startDates = [today, monday, firstOfMonth, customStart];
    const start = startDates[period];

    const end = period === 3 ? customEnd : today;
    const previous = start - (end - start + 1);
    const list = orders.filter((o) => o.day >= start && o.day <= end);
    const paid = list.filter((o) => o.paid);

    const old = orders.filter((o) => o.paid && o.day >= previous && o.day < start);
    const available = old.length > 0;

    const range =
        formatRange(start, end) +
        (available ? " · Compared with " + formatRange(previous, start - 1) : "");

    const periods = ["Daily", "Weekly", "Monthly", "Custom"];

    const buttons = periods.map((label, index) => {
        const selected = period === index ? "selected" : "";
        const click = index === 3 ? "chooseRange()" : `period = ${index}; render()`;

        return `<button class="${selected}" onclick="${click}">${label}</button>`;
    });

    const controls = `<div class="switch row">${buttons.join("")}</div>`;
    const isSales = page === 0 || page === 4;

    const sub = [
        range,
        "Orders waiting over 15 minutes appear in red",
        "Select dishes on this page to change several at once. " +
            "Changing pages or filters clears your selection.",
        members.length +
            " registered members · Select a member to see purchase history",
        range,
        "Today and upcoming bookings · Select a row for details.",
        "Adjust quantities or select Edit to change an ingredient, its unit or its minimum.",
        "Latest 500 entries · Malaysian local time",
    ][page];

    view.innerHTML = `
        <div class="pair title">
            <div>
                <h1>${pages[page]}</h1>
                <p>${sub}</p>
            </div>

            <div class="row actions">
                ${isSales ? controls : ""}
                ${pageButtons(start, end)}
            </div>
        </div>
    `;

    if (page >= 5) {
        overview();

        return;
    }

    if (!isSales) {
        showSearch();

        return;
    }

    showSales(paid, old, list, start, end);
}

// 4. Add the search box and any filters for this page.
function showSearch() {
    let options = [];

    if (page === 1) {
        options = ["All payments", "Paid", "Pending"];
    }

    if (page === 2) {
        const groups = new Set(dishes.map((dish) => dish.category));

        options = ["All categories", ...groups];
    }

    let dropdown = "";

    if (options.length) {
        const choices = options.map((option) => `<option>${esc(option)}</option>`);

        dropdown = `
            <select
                aria-label="Filter"
                id="category"
                onchange="offset = 0; searchRows()"
            >
                ${choices.join("")}
            </select>
        `;
    }

    view.innerHTML += `
        <div class="row filters">
            <input
                type="search"
                id="query"
                oninput="offset = 0; searchRows()"
                placeholder="Search ${pages[page].toLowerCase()}…"
            >
            ${dropdown}
        </div>

        <section id="data" class="panel table"></section>
    `;

    if (page === 2) {
        const filters = document.querySelector(".filters");

        filters.insertAdjacentHTML(
            "afterbegin",
            `
                <div
                    id="types"
                    class="switch row"
                    role="group"
                    aria-label="Menu type"
                >
                </div>
            `,
        );

        for (const label of ["ALL", "FOOD", "DRINK"]) {
            const button = document.createElement("button");

            button.textContent = label;

            button.onclick = () => {
                document.querySelector("#query").value = "";
                chooseType(label);
            };

            document.querySelector("#types").append(button);
        }

        document.querySelector("#data").insertAdjacentHTML(
            "beforebegin",
            `
                <div class="bulk">
                    <span id="bulkCount" aria-live="polite"></span>
                    <button class="Available" onclick="applyBulk(false)">
                        Mark available
                    </button>

                    <button
                        class="Reserved"
                        style="color:#a82b20;background:#fff0ed;border-color:#efbbb7"
                        onclick="applyBulk(true)"
                    >
                        Mark sold out
                    </button>

                    <button class="text" onclick="selectPage(false)">Clear</button>
                </div>
            `,
        );

        chooseType(type);
    } else {
        searchRows();
    }
}

// 5. Calculate the four totals using paid orders only.
function showSales(paid, old, list, start, end) {
    const available = old.length > 0;
    const revenue = sum(paid);
    const oldAmount = sum(old);
    const visitors = (rows) => new Set(rows.map((o) => o.user)).size;

    const average = (rows) => (rows.length ? sum(rows) / rows.length : 0);

    const stats = [
        [
            "Revenue",
            money(revenue),
            comparison(revenue, oldAmount, available, true),
            "wallet",
        ],
        [
            "Paid orders",
            paid.length,
            comparison(paid.length, old.length, available, false),
            "shopping-bag",
        ],
        [
            "Paying customers",
            visitors(paid),
            comparison(visitors(paid), visitors(old), available, false),
            "users",
        ],
        [
            "Average order",
            paid.length ? money(average(paid)) : "—",
            paid.length
                ? comparison(
                      average(paid),
                      average(old),
                      available && old.length > 0,
                      true,
                  )
                : "No paid orders",
            "receipt",
        ],
    ];

    const cards = stats.map(
        ([label, value, info, symbol]) => `
            <div class="panel">
                <div class="pair muted">
                    ${label}
                    <i>${icon(symbol)}</i>
                </div>

                <div class="value">${value}</div>

                <p>${info}</p>
            </div>
        `,
    );

    view.innerHTML += `<div class="grid">${cards.join("")}</div>`;

    if (page === 0) {
        view.innerHTML += stockAlerts();

        // 6. Count food and drink servings separately.
        function ranking(kind, title) {
            const counts = new Map();

            for (const order of paid) {
                for (const item of order.items) {
                    if (menuType(item) !== kind) {
                        continue;
                    }

                    counts.set(item.name, (counts.get(item.name) || 0) + item.qty);
                }
            }

            const items = [...counts].sort((a, b) => b[1] - a[1]);

            const rows = items.map(([name, quantity]) => {
                const width = (100 * quantity) / items[0][1];

                return `
                    <div class="dish">
                        <div class="pair">
                            ${esc(name)}
                            <b>${quantity}</b>
                        </div>

                        <div class="track">
                            <div style="width:${width}%"></div>
                        </div>
                    </div>
                `;
            });

            return `
                <div class="ranking">
                    <strong>${title}</strong>
                    ${rows.join("") || "<p>No sales in this period.</p>"}
                </div>
            `;
        }

        view.innerHTML += `
            <div class="charts">
                <section class="panel">
                    <div class="pair">
                        <h2>Revenue trend</h2>
                        <span class="badge">Paid only</span>
                    </div>

                    <p>Running total in RM through ${dateLabel(isoDate(end))}</p>

                    <div id="plot"></div>
                </section>

                <section class="panel">
                    <h2>Most popular items</h2>
                    <p>Servings sold</p>
                    ${ranking("FOOD", "Food")} ${ranking("DRINK", "Drinks")}
                </section>
            </div>
            ${dashboardExtras(paid)}
        `;
    }

    // 7. Limit the dashboard to five orders and keep the full list for reports.
    const title = page === 0 ? "Recent orders" : "Transaction report";

    const link =
        page === 0
            ? action("View all orders", "go(1)", "arrow-up-right", "text")
            : list.length + " orders";

    const rows = page === 0 ? list.slice(0, 5) : list;

    view.innerHTML += `
        <section class="panel table">
            <div class="pair pad">
                <h2>${title}</h2>
                ${link}
            </div>
            ${orderTable(rows)}
        </section>
    `;

    if (page === 0) {
        draw(paid, start, end);
    }
}

// 8. Plot the running sales total by hour or by day.
function draw(paid, start, end) {
    const el = document.querySelector("#plot");
    const w = el.clientWidth - 60;
    const single = start === end;

    const ticks = single
        ? [0, 4, 8, 12, 16, 20, 24]
        : Array.from({ length: end - start + 1 }, (_, i) => i + start);

    const step = Math.max(5, Math.ceil(sum(paid) / 40) * 10);
    let content = "";
    let path = "";
    let dots = "";

    for (let i = 0; i <= 4; i++) {
        const y = 14 + 37 * i;

        content += `
            <path
                stroke="#e2ebe6"
                stroke-dasharray="4 4"
                d="M38 ${y}h${w}"
            />

            <text x="0" y="${y + 4}">${(4 - i) * step}</text>
        `;
    }

    ticks.forEach((t, i) => {
        const label = !single ? dateLabel(isoDate(t)).slice(0, -5) : t + ":00";

        const amount = sum(
            paid.filter((o) =>
                !single ? o.day <= t : Number(o.time.replace(":", "")) <= t * 100,
            ),
        );

        const x = 38 + (w * i) / (ticks.length - 1);
        const y = 162 - (amount * 37) / step;

        path += (i ? " L" : "M") + x + " " + y;

        const interval = Math.ceil((ticks.length - 1) / (w < 360 ? 3 : 6));

        if (
            i === ticks.length - 1 ||
            (i % interval === 0 && i <= ticks.length - 1 - interval)
        ) {
            content += `<text text-anchor="middle" x="${x}" y="186">${label}</text>`;
        }

        // The larger invisible circle makes the point easier to hover over.
        dots += `
            <circle
                cx="${x}"
                cy="${y}"
                r="4"
                fill="white"
                stroke="#00865f"
                stroke-width="2"
            />

            <circle
                cx="${x}"
                cy="${y}"
                r="10"
                fill="transparent"
                data-tip="${label} · ${money(amount)}"
            />
        `;
    });

    el.innerHTML = `
        <svg
            class="plot"
            fill="#667973"
            font-size="11"
        >
            <defs>
                <linearGradient
                    id="grad"
                    x2="0"
                    y2="1"
                >
                    <stop stop-color="#18bb86" stop-opacity=".28"/>
                    <stop
                        offset="1"
                        stop-color="#18bb86"
                        stop-opacity=".02"
                    />
                </linearGradient>
            </defs>
            ${content}
            <path d="${path} L${w + 38} 162 H38Z" fill="url(#grad)"/>
            <path
                d="${path}"
                fill="none"
                stroke="#00865f"
                stroke-width="3"
                stroke-linejoin="round"
            />
            ${dots}
        </svg>
    `;

    // 9. Show the amount next to the pointer.
    const tip = document.querySelector("#tip");

    el.onmousemove = (e) => {
        tip.hidden = !e.target.dataset.tip;
        tip.textContent = e.target.dataset.tip || "";
        tip.style.left = Math.min(innerWidth - 180, e.clientX + 8) + "px";
        tip.style.top = e.clientY - 38 + "px";
    };

    el.onmouseleave = () => (tip.hidden = true);
}
