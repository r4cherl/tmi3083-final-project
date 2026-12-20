// Choose dates and check room capacity for the whole visit.

// 1. Use the selected date, or show today when no date is set.
const todayDate = data.today;

const states = [
    "Pending",
    "Approved",
    "Arrived",
    "Completed",
    "Rejected",
    "Cancelled",
    "No-show",
];

let chosenDay =
    /^\d{4}-\d{2}-\d{2}$/.test(params.get("day")) &&
    Number.isFinite(dayNumber(params.get("day")))
        ? params.get("day")
        : todayDate;

let calendarOpen = false;

let guestQuery = "";
let statusFilter = "";
let slotFilter = "";

function dateLabel(date) {
    return new Date(date + "T12:00:00").toLocaleDateString("en-GB", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}

function orderedBookings() {
    return [...bookings].sort((a, b) =>
        (a.date + a.time).localeCompare(b.date + b.time),
    );
}

// 2. Suggest times that leave room for a full visit before closing.
const weekdays = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
const periods = ["Morning", "Afternoon", "Evening"];
let part = 2;

// Match the restaurant clock even when the browser uses another time zone.
let clock = minutes(data.clock);

setInterval(() => {
    clock++;

    if (clock >= 1440 && !modal.open) {
        location.reload();
    }
}, 60000);

function minutes(time) {
    const [h, m] = time.split(":").map(Number);

    return h * 60 + m;
}

function formatTime(n) {
    return [Math.floor(n / 60), n % 60]
        .map((v) => String(v).padStart(2, "0"))
        .join(":");
}

function partOf(time) {
    if (time < "12:00") {
        return 0;
    }

    if (time < "18:00") {
        return 1;
    }

    return 2;
}

function dayOff(date) {
    return !date || hours.closed.includes(new Date(date + "T12:00:00").getDay());
}

function times() {
    const list = [];

    for (
        let t = minutes(hours.open);
        t + hours.duration <= minutes(hours.close);
        t += hours.step
    ) {
        list.push(formatTime(t));
    }

    return list;
}

function closedSlot(date, time) {
    return (
        !time ||
        time < hours.open ||
        minutes(time) + hours.duration > minutes(hours.close) ||
        dayOff(date) ||
        date < todayDate ||
        (date === todayDate && minutes(time) < clock)
    );
}

// 3. Check the busiest moment of the requested visit.
// Seats become free as soon as an earlier visit ends.
function peak(date, start, end, skip = -1) {
    const groups = bookings.filter(
        (b) =>
            b.id !== skip &&
            b.date === date &&
            ["Approved", "Arrived", "Completed"].includes(b.state),
    );

    const checks = [
        start,
        ...groups.map((b) => minutes(b.time)).filter((t) => t > start && t < end),
    ];

    return Math.max(
        ...checks.map((t) => {
            let used = 0;

            for (const b of groups) {
                const from = minutes(b.time);

                if (from <= t && t < from + b.duration) {
                    used += b.guests;
                }
            }

            return used;
        }),
    );
}

function remaining(date, time, skip = -1, duration = hours.duration) {
    if (!time) {
        return 0;
    }

    const start = minutes(time);

    return hours.capacity - peak(date, start, start + duration, skip);
}

function allowed(b) {
    return !closedSlot(b.date, b.time);
}

// 4. Settings affect new bookings. Keep existing confirmed visits intact.
function settings() {
    const intervals = [15, 30, 60].map((minutes) => {
        const selected = hours.step === minutes ? "selected" : "";

        return `<option value="${minutes}" ${selected}>Every ${minutes} min</option>`;
    });

    const days = [1, 2, 3, 4, 5, 6, 0].map((day) => {
        const checked = hours.closed.includes(day) ? "checked" : "";

        return `
            <label>
                <input
                    type="checkbox"
                    name="closed"
                    value="${day}"
                    ${checked}
                >
                ${weekdays[day]}
            </label>
        `;
    });

    openBox(
        "Booking settings",
        `
            <form id="hours9">
                <div class="fields8">
                    <label>
                        Opening time
                        <input
                            type="time"
                            required
                            name="opening"
                            value="${hours.open}"
                        >
                    </label>

                    <label>
                        Closing time
                        <input
                            type="time"
                            required
                            name="closing"
                            value="${hours.close}"
                        >
                    </label>
                </div>

                <div class="fields8">
                    <label>
                        Suggestions
                        <select name="step">${intervals.join("")}</select>
                    </label>

                    <label>
                        Dining time (min)
                        <input
                            name="duration"
                            required
                            type="number"
                            min="1"
                            max="1439"
                            value="${hours.duration}"
                        >
                    </label>
                </div>

                <label>
                    Maximum guests at once
                    <input
                        name="capacity"
                        required
                        type="number"
                        min="1"
                        value="${hours.capacity}"
                    >
                </label>

                <fieldset>
                    <legend>Closed days</legend>
                    <div class="week9">${days.join("")}</div>
                </fieldset>

                <p>
                    Existing confirmed bookings keep their times and duration. Reschedule any
                    that fall outside the new hours.
                </p>

                <p
                    class="decline7"
                    role="alert"
                    id="error9"
                >
                </p>

                <button class="primary">Save settings</button>
            </form>
        `,
    );

    document.querySelector("#hours9").onsubmit = (e) => {
        e.preventDefault();

        const data = new FormData(e.target);

        const next = {
            open: data.get("opening"),
            close: data.get("closing"),
            step: +data.get("step"),
            duration: +data.get("duration"),
            capacity: +data.get("capacity"),
            closed: data.getAll("closed").map(Number),
        };

        const error = document.querySelector("#error9");

        if (minutes(next.close) - minutes(next.open) < next.duration) {
            error.textContent =
                "Allow at least one full visit between opening and closing on the same day.";

            return;
        }

        const days = [...new Set(bookings.map((b) => b.date))];

        const conflict = days.find(
            (date) => peak(date, date === todayDate ? clock : 0, 1440) > next.capacity,
        );

        if (conflict) {
            error.textContent =
                "Existing visits on " +
                dateLabel(conflict) +
                " exceed that limit. Move them first or increase capacity.";

            return;
        }

        save("settings", next);
    };
}

// 5. Switch between morning, afternoon and evening.
function choosePart(i) {
    part = i;
    slotFilter = "";
    reservations();
}

function schedule() {
    const groups = periods.map((_, i) => times().filter((t) => partOf(t) === i));

    if (!groups[part].length) {
        part = groups.findIndex((group) => group.length);
    }

    const tabs = groups.map((group, index) => {
        const range = group.length ? group[0] + " – " + group.at(-1) : "No starts";

        return `
            <button
                aria-pressed="${part === index}"
                onclick="choosePart(${index})"
                ${group.length ? "" : "disabled"}
            >
                <b>${periods[index]}</b>
                <span>${range}</span>
            </button>
        `;
    });

    let content;

    if (dayOff(chosenDay)) {
        const day = new Date(chosenDay + "T12:00:00").getDay();

        content = `
            <p>Closed on ${weekdays[day]}. Select another day or edit booking settings.</p>
        `;
    } else {
        const slots = groups[part].map(slotCard);

        content = `
            <div class="period9">${tabs.join("")}</div>

            <div class="slots8">${slots.join("")}</div>

            <p>
                Select a start time to filter the list. Seats are checked for the full visit.
                Pending requests do not hold seats.
            </p>
        `;
    }

    return `
        <section class="panel room7">
            <div class="pair top9">
                <h2>Dining slots · ${dateLabel(chosenDay)}</h2>
                <span class="muted">
                    ${hours.open} – ${hours.close} · Suggestions every ${hours.step} min ·
                    ${hours.duration} min per visit · ${hours.capacity} seats
                </span>
            </div>
            ${content}
        </section>
    `;
}

// 6. Clear old searches when staff choose another date.
function resetFilters(day) {
    chosenDay = day;
    guestQuery = statusFilter = slotFilter = "";
}

function pickDay(day) {
    if (!day) {
        return reservations();
    }

    resetFilters(day);
    reservations();
}

function shiftMonth(change) {
    const date = new Date(chosenDay + "T12:00:00Z");

    date.setUTCDate(1);
    date.setUTCMonth(date.getUTCMonth() + change);
    pickDay(date.toISOString().slice(0, 10));
}

// 7. Count bookings for each day in the calendar.
function calendarView() {
    const prefix = chosenDay.slice(0, 7);
    const start = new Date(prefix + "-01T12:00:00Z");

    const month = start.toLocaleDateString("en-GB", {
        month: "long",
        year: "numeric",
        timeZone: "UTC",
    });

    const blanks = (start.getUTCDay() + 6) % 7;

    const cells = [];

    while (start.toISOString().startsWith(prefix)) {
        const date = start.toISOString().slice(0, 10);

        const count = bookings.filter(
            (b) =>
                b.date === date &&
                !["Rejected", "Cancelled", "No-show"].includes(b.state),
        ).length;

        cells.push(`
            <button
                aria-pressed="${chosenDay === date}"
                aria-label="${dateLabel(date)}, ${count} bookings"
                onclick="pickDay('${date}')"
            >
                <b>${start.getUTCDate()}</b>
                <span>${count ? count + " total" : ""}</span>
            </button>
        `);

        start.setUTCDate(start.getUTCDate() + 1);
    }

    const headings = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];
    const labels = headings.map((day) => `<b>${day}</b>`);

    return `
        <section class="panel month7">
            <div class="pair">
                <h2>${month}</h2>
                <div class="row">
                    <button
                        class="text"
                        aria-label="Previous month"
                        onclick="shiftMonth(-1)"
                    >
                        ${icon("chevron-left")}
                    </button>

                    <button
                        class="text"
                        aria-label="Next month"
                        onclick="shiftMonth(1)"
                    >
                        ${icon("chevron-right")}
                    </button>
                </div>
            </div>

            <div class="days7">
                ${labels.join("")} ${"<div></div>".repeat(blanks)}${cells.join("")}
            </div>
        </section>
    `;
}

function filterSlot(time) {
    slotFilter = slotFilter === time ? "" : time;
    reservations();
}

function slotCard(time) {
    const left = remaining(chosenDay, time);
    const capacity = hours.capacity;
    const used = capacity - left;
    const closed = closedSlot(chosenDay, time);

    const label = closed ? "Past" : left === 0 ? "Full" : left + " seats left";

    return `
        <button
            class="slot8"
            aria-pressed="${time === slotFilter}"
            onclick="filterSlot('${time}')"
        >
            <span class="pair">
                <b>${time}</b>
                <span class="${closed ? "muted" : left ? "" : "decline7"}">${label}</span>
            </span>
            <span class="track">
                <div style="width:${(used * 100) / capacity}%"></div>
            </span>
            <span class="muted">Until ${formatTime(minutes(time) + hours.duration)}</span>
        </button>
    `;
}

// 8. Show totals and filters for the selected day.
function reservations() {
    const dayBookings = bookings.filter((b) => b.date === chosenDay);

    const active = dayBookings.filter(
        (b) => !["Cancelled", "Rejected", "No-show"].includes(b.state),
    );

    const guests = active
        .filter((b) => b.state !== "Pending")
        .reduce((sum, b) => sum + b.guests, 0);

    const stats = [
        ["Bookings", active.length, "calendar-days"],
        ["Confirmed guests", guests, "users"],
        [
            "Pending requests",
            active.filter((b) => b.state === "Pending").length,
            "clock",
        ],
        ["Checked in", active.filter((b) => b.state === "Arrived").length, "check"],
    ];

    const tabs = ["List", "Calendar"].map((label, index) => {
        const showCalendar = Boolean(index);
        const selected = showCalendar === calendarOpen ? "selected" : "";

        return `
            <button
                class="${selected}"
                onclick="calendarOpen = ${showCalendar}; reservations()"
            >
                ${label}
            </button>
        `;
    });

    const cards = stats.map(
        ([label, count, symbol]) => `
            <div class="panel">
                <div class="pair muted">
                    ${label}
                    <i>${icon(symbol)}</i>
                </div>

                <div class="value">${count}</div>
            </div>
        `,
    );

    const statusOptions = states.map((state) => `<option>${esc(state)}</option>`);

    view.innerHTML = `
        <div class="pair title">
            <div>
                <h1>Reservations</h1>
                <p>
                    ${dateLabel(todayDate)} · ${data.clock} MYT · Refresh for new bookings
                </p>
            </div>

            <div class="row top9">
                <button class="settings9" onclick="settings()">Booking settings</button>

                <button class="primary" onclick="bookingForm()">
                    ${icon("plus")} Add reservation
                </button>
            </div>
        </div>

        <div class="row bar8">
            <div class="switch row">${tabs.join("")}</div>

            <input
                type="date"
                aria-label="Reservation date"
                value="${chosenDay}"
                onchange="pickDay(this.value)"
            >
            <button class="text" onclick="pickDay(todayDate)">Today</button>
        </div>
        ${calendarOpen ? calendarView() : ""}

        <div class="grid">${cards.join("")}</div>
        ${schedule()}

        <div class="row filters">
            <input
                type="search"
                aria-label="Find guest"
                placeholder="Name or phone"
                value="${esc(guestQuery)}"
                oninput="guestQuery=this.value;listBookings()"
            >
            <select
                id="status8"
                aria-label="Booking status"
                onchange="statusFilter=this.value;listBookings()"
            >
                <option value="">All statuses</option>
                ${statusOptions.join("")}
            </select>
            <button class="text" onclick="pickDay(chosenDay)">Clear filters</button>
        </div>

        <section class="panel table" id="list7"></section>
    `;

    document.querySelector("#status8").value = statusFilter;
    listBookings();
}

// 9. Match the guest, status and time against the search filters.
function listBookings() {
    const rows = orderedBookings().filter(
        (b) =>
            b.date === chosenDay &&
            (!statusFilter || b.state === statusFilter) &&
            (!slotFilter || b.time === slotFilter) &&
            (b.name + " " + b.phone)
                .toLowerCase()
                .includes(guestQuery.trim().toLowerCase()),
    );

    document.querySelector("#list7").innerHTML = table(
        ["Time", "Customer", "Guests", "Source", "Status", "Action"],
        rows
            .map((b) =>
                row(
                    [
                        b.time,
                        person(esc(b.name)),
                        b.guests,
                        esc(b.source),
                        statusText(b.state),
                        `
                            <button
                                class="text"
                                onclick="event.stopPropagation();booking(${b.id})"
                            >
                                ${b.state === "Pending" ? "Review" : "Details"}
                            </button>
                        `,
                    ],
                    "booking(" + b.id + ")",
                ),
            )
            .join(""),
    );
}
