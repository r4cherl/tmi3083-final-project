// Show inventory levels and the activity log.

// 1. Check whether an ingredient needs restocking.
function stockLabel(item) {
    const amount = item[1];
    const minimum = item[2];

    if (amount === 0) {
        return "Out of stock";
    }

    if (amount <= minimum) {
        return "Low stock";
    }

    return "In stock";
}

// 2. Compare a sales figure with the previous period.
function comparison(current, previous, available, currency) {
    if (!available) {
        return "No earlier data";
    }

    const oldValue = currency ? money(previous) : previous;

    if (!previous) {
        return "Previous: " + oldValue;
    }

    const rate = ((current - previous) / previous) * 100;

    const arrow = rate > 0 ? "+" : "";
    const colour = rate < 0 ? "down" : "up";

    return `<b class="${colour}">${arrow}${rate.toFixed(1)}%</b> vs ${oldValue}`;
}

// 3. Search stock and administrator activity.
function overview() {
    const choices = [
        ["All statuses", "Pending", "Approved", "Arrived"],
        ["All stock", "Needs attention", "Low stock", "Out of stock", "In stock"],
        [
            "All actions",
            "Price",
            "Availability",
            "Menu",
            "Login",
            "Stock",
            "Reservation",
        ],
    ][page - 5];

    const headings = [
        ["Today", "Guests today", "Pending today", "Upcoming"],
        ["Ingredients", "In stock", "Low stock", "Out of stock"],
        ["Recorded actions", "Price changes", "Menu edits", "Availability changes"],
    ][page - 5];

    const counts = [
        [],
        [
            stock.length,
            ...["In stock", "Low stock", "Out of stock"].map(
                (s) => stock.filter((item) => stockLabel(item) === s).length,
            ),
        ],
        [
            historyRows.length,
            ...["Price", "Menu", "Availability"].map(
                (type) => historyRows.filter((h) => h[1] === type).length,
            ),
        ],
    ][page - 5];

    const quick =
        page === 6
            ? action("Needs attention", "attention()", "triangle-alert", "text")
            : action("Open menu", "go(2)", "utensils", "text");

    const icons = [symbols[page], "check", "clock", "list"];
    const placeholders = ["Guest or table", "Ingredient", "Search activity"];
    const options = choices.map((choice) => `<option>${esc(choice)}</option>`);

    const cards = headings.map(
        (heading, index) => `
            <div class="panel">
                <div class="pair muted">
                    ${heading}
                    <i>${icon(icons[index])}</i>
                </div>

                <div class="value">${counts[index]}</div>
            </div>
        `,
    );

    view.innerHTML += `
        <div class="grid">${cards.join("")}</div>

        <div class="row filters">
            <input
                id="query"
                type="search"
                placeholder="${placeholders[page - 5]}"
                oninput="refreshList()"
            >
            <select
                aria-label="Filter"
                id="category"
                onchange="refreshList()"
            >
                ${options.join("")}
            </select>
            ${quick}
        </div>

        <section class="panel table" id="data"></section>
    `;

    refreshList();
}

// 4. Show ingredients that are low or out of stock.
function attention() {
    document.querySelector("#category").value = "Needs attention";
    document.querySelector("#query").value = "";
    refreshList();
}

function refreshList() {
    const word = document.querySelector("#query").value.toLowerCase();
    const select = document.querySelector("#category");
    const chosen = select.selectedIndex ? select.value : "";

    const matches = (values) => values.join(" ").toLowerCase().includes(word);

    let html;

    if (page === 6) {
        const rows = stock.map((item, index) => {
            const [name, amount, min, unit] = item;
            const state = stockLabel(item);
            const needsStock = chosen === "Needs attention" && state !== "In stock";
            const matchesStatus = !chosen || chosen === state || needsStock;

            if (!matches(item) || !matchesStatus) {
                return "";
            }

            // 5. Fill the bar up to the minimum stock level.
            let colour = "#009969";

            if (amount === 0) {
                colour = "#c65244";
            } else if (amount <= min) {
                colour = "#d68d1a";
            }

            const width = Math.min(100, (amount / (min || 1)) * 100);

            const bar = `
                <div class="gauge">
                    <div style="background:${colour};width:${width}%"></div>
                </div>
            `;

            return `
                <tr>
                    <td>
                        <b>${esc(name)}</b>
                    </td>
                    <td>${amount} ${esc(unit)}</td>
                    <td>${min} ${esc(unit)}</td>
                    <td>${bar}</td>
                    <td>${statusText(state)}</td>
                    <td>
                        <div class="itemActions">
                            <button class="text" onclick="adjust(${index})">Adjust</button>

                            <button class="text" onclick="ingredient(${index})">
                                Edit
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        html = table(
            [
                "Ingredient",
                "On hand",
                "Minimum",
                "Progress to minimum",
                "Status",
                "Action",
            ],
            rows.join(""),
        );
    }

    // 6. Show matching changes in the activity log.
    if (page === 7) {
        const rows = historyRows.map(([time, type, name, note, actor]) => {
            if (
                !matches([time, type, name, note, actor]) ||
                (chosen && chosen !== type)
            ) {
                return "";
            }

            return `
                <tr>
                    <td>${esc(time)}</td>
                    <td>${person(esc(actor))}</td>
                    <td>
                        <span class="badge">${esc(type)}</span>
                    </td>
                    <td>${esc(name)}</td>
                    <td>${esc(note)}</td>
                </tr>
            `;
        });

        html = table(
            ["Time", "Administrator", "Action", "Item", "Change"],
            rows.join(""),
        );
    }

    document.querySelector("#data").innerHTML = html;
}
