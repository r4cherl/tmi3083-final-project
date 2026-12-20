// Load the saved records and send changes to PHP.

// 1. Start with the data returned by PHP.
const data = JSON.parse(document.querySelector("#records").textContent);

const {
    categories,
    dishes,
    stock,
    archived,
    members,
    orders,
    bookings,
    hours,
    historyRows,
} = data;

const names = members.map((member) => member.full_name);
const points = members.map((member) => member.loyalty_points);

const dayNumber = (date) => Date.parse(date + "T00:00:00Z") / 86400000;
const isoDate = (day) => new Date(day * 86400000).toISOString().slice(0, 10);
const today = dayNumber(data.today);
const params = new URLSearchParams(location.search);

const orderOpen = (o) => ["received", "preparing", "ready"].includes(o.status);

for (const o of orders) {
    o.day = dayNumber(o.date);
    o.dish = o.items.map((i) => i.name).join(", ");
    o.qty = o.items.reduce((n, i) => n + i.qty, 0);
}

// 2. Reload the saved records only after MySQL confirms the change.
let saving = false;

async function save(action, values, destination = page, day = chosenDay) {
    if (saving) {
        return;
    }

    saving = true;

    const url = new URL("dashboard.php", location.href);

    url.searchParams.set("view", destination);

    if (destination === 5) {
        url.searchParams.set("day", day);
    }

    const keepMenu = destination === 2 && action === "availability";

    if (keepMenu) {
        sessionStorage.setItem(
            "fcMenu",
            JSON.stringify({
                type,
                offset,
                scroll: scrollY,
                query: document.querySelector("#query").value,
                category: document.querySelector("#category").value,
            }),
        );

        url.searchParams.set("keep", 1);
    }

    try {
        const response = await fetch("save.php", {
            method: "POST",
            body: new URLSearchParams({
                csrf: data.csrf,
                data: JSON.stringify({ action, values }),
            }),
        });

        if (response.redirected || response.status === 403) {
            location.assign("login.php");

            return;
        }

        const result = await response.json();

        if (!result.saved) {
            throw new Error(result.error);
        }

        location.replace(url);
    } catch (error) {
        saving = false;

        alert(
            error.message ||
                "Could not confirm the change. Reload before trying again.",
        );
    }
}

// 3. Keep the same dishes in view after changing availability.
function restoreMenu() {
    if (page !== 2 || !params.has("keep")) {
        return;
    }

    const saved = JSON.parse(sessionStorage.getItem("fcMenu") || "null");

    sessionStorage.removeItem("fcMenu");

    if (!saved) {
        return;
    }

    chooseType(saved.type);
    document.querySelector("#query").value = saved.query;
    document.querySelector("#category").value = saved.category;
    offset = saved.offset;

    searchRows();
    window.scrollTo(0, saved.scroll);
}

function dbStatus(label) {
    return label.toLowerCase().replace("-", "_");
}

function payment(o) {
    if (o.status === "cancelled") {
        return "Cancelled";
    }

    if (o.paid) {
        return "Paid";
    }

    return o.payment[0].toUpperCase() + o.payment.slice(1);
}

let customStart = today - 6;

let customEnd = today;

// 4. Check the selected dates before updating the report.
function chooseRange() {
    openBox(
        "Custom dates",
        `
            <form id="range">
                <label>
                    From
                    <input
                        type="date"
                        required
                        name="start"
                        value="${isoDate(customStart)}"
                    >
                </label>

                <label>
                    Through
                    <input
                        type="date"
                        required
                        name="end"
                        value="${isoDate(customEnd)}"
                    >
                </label>

                <button class="primary">Apply dates</button>
            </form>
        `,
    );

    document.querySelector("#range").onsubmit = (e) => {
        e.preventDefault();

        const values = new FormData(e.target);
        const first = dayNumber(values.get("start"));
        const last = dayNumber(values.get("end"));

        if (!Number.isFinite(first + last) || last < first || last - first > 365) {
            alert("Choose a date range of 1 to 366 days.");

            return;
        }

        customStart = first;
        customEnd = last;
        period = 3;

        modal.close();
        render();
    };
}

function formatRange(a, b) {
    return dateLabel(isoDate(a)) + (a === b ? "" : " – " + dateLabel(isoDate(b)));
}
