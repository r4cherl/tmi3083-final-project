// Record guest details and update booking status.

function bookingForm(id = -1) {
    // 1. Fill in the details when a booking is being moved.
    const old = bookings[id];
    const date = old?.date || (chosenDay < todayDate ? todayDate : chosenDay);

    const time =
        old?.time ||
        slotFilter ||
        times().find((t) => partOf(t) === part && !closedSlot(date, t));

    const sources = ["Phone", "WhatsApp", "Walk-in", "Website"];

    const choices = sources.map((source) => {
        const selected = source === old?.source ? "selected" : "";

        return `<option ${selected}>${source}</option>`;
    });

    openBox(
        old ? "Reschedule booking" : "Add reservation",
        `
            <form id="request8">
                <label>
                    Customer name
                    <input
                        name="customer"
                        required
                        maxlength="75"
                        value="${esc(old?.name || "")}"
                    >
                </label>

                <div class="fields8">
                    <label>
                        Phone
                        <input
                            name="phone"
                            type="tel"
                            required
                            maxlength="22"
                            value="${esc(old?.phone || "")}"
                        >
                    </label>

                    <label>
                        Source
                        <select name="source">${choices.join("")}</select>
                    </label>
                </div>

                <label>
                    Date
                    <input
                        type="date"
                        name="date"
                        min="${todayDate}"
                        required
                        value="${date}"
                    >
                </label>

                <div class="row quick10">
                    <button
                        type="button"
                        class="text"
                        data-date="${todayDate}"
                    >
                        Today
                    </button>

                    <button
                        type="button"
                        class="text"
                        data-date="${isoDate(today + 1)}"
                    >
                        Tomorrow
                    </button>
                </div>

                <p id="why10"></p>

                <label>
                    Suggested times
                    <select name="suggestions"></select>
                </label>

                <div class="fields8">
                    <label>
                        Exact time
                        <input
                            type="time"
                            name="time"
                            required
                            step="60"
                        >
                    </label>

                    <label>
                        Guests
                        <input
                            type="number"
                            name="guests"
                            min="1"
                            max="${hours.capacity}"
                            required
                            value="${old?.guests || 2}"
                        >
                    </label>
                </div>

                <label>
                    Special request (optional)
                    <input
                        name="note"
                        maxlength="150"
                        value="${esc(old?.note || "")}"
                    >
                </label>

                <p id="notice8" role="status"></p>

                <button class="primary">
                    ${old ? "Save changes" : "Save as pending"}
                </button>
            </form>
        `,
    );

    const form = document.querySelector("#request8");
    const fields = form.elements;

    // 2. Staff can also type a start time between the suggestions.
    function refreshTimes(preferred) {
        const day = fields.date.value;
        const options = times().filter((t) => !closedSlot(day, t));
        const select = fields.suggestions;

        const earliest =
            day === todayDate
                ? Math.max(clock, minutes(hours.open))
                : minutes(hours.open);

        const latest = minutes(hours.close) - hours.duration;
        const usable = !dayOff(day) && earliest <= latest && day >= todayDate;

        fields.time.min = formatTime(earliest);
        fields.time.max = formatTime(latest);

        select.replaceChildren(new Option("Enter an exact time", ""));

        for (const t of options) {
            select.add(
                new Option(t + " · " + remaining(day, t, id) + " seats left", t),
            );
        }

        const initial =
            preferred && !closedSlot(day, preferred)
                ? preferred
                : options[0] || formatTime(earliest);

        fields.time.value = usable ? initial : "";

        select.value = options.includes(initial) ? initial : "";
        select.disabled = fields.time.disabled = !usable;

        document.querySelector("#why10").textContent = usable
            ? (day === todayDate ? "Earlier times have passed. " : "") +
              "Start between " +
              formatTime(earliest) +
              " and " +
              formatTime(latest) +
              ". Choose a suggestion or type any minute."
            : "No visits available on this date.";
    }

    refreshTimes(time);
    fields.date.addEventListener("input", () => refreshTimes(""));

    fields.suggestions.onchange = () => {
        fields.time.value = fields.suggestions.value;

        if (!fields.time.value) {
            fields.time.focus();
        }

        check();
    };

    fields.time.oninput = () => {
        fields.suggestions.value = times().includes(fields.time.value)
            ? fields.time.value
            : "";
    };

    for (const button of form.querySelectorAll("[data-date]")) {
        button.onclick = () => {
            fields.date.value = button.dataset.date;
            refreshTimes("");
            check();
        };
    }

    // 3. Make sure the whole group can stay for the full visit.
    function check() {
        const left = remaining(fields.date.value, fields.time.value, id);
        const closed = closedSlot(fields.date.value, fields.time.value);
        const fits = left >= Number(fields.guests.value);
        const notice = document.querySelector("#notice8");

        if (closed) {
            notice.textContent = "Choose a valid start time or another date.";
        } else if (!fits) {
            notice.textContent = "Only " + left + " seats left. Choose another slot.";
        } else {
            notice.textContent =
                left + " seats available · " + (old?.state || "Pending");
        }

        notice.classList.toggle("decline7", closed || !fits);
        form.querySelector(".primary").disabled = closed || !fits;

        fields.customer.setCustomValidity(
            fields.customer.value.trim() ? "" : "Enter a customer name.",
        );

        fields.phone.setCustomValidity(
            /^[+]?[0-9 ()-]+$/.test(fields.phone.value.trim()) &&
                fields.phone.value.replace(/\D/g, "").length >= 7
                ? ""
                : "Enter a phone number with at least 7 digits.",
        );

        return !closed && fits;
    }

    form.oninput = check;

    check();

    // 4. Save a new request as pending, or keep the existing status.
    form.onsubmit = (e) => {
        e.preventDefault();

        if (!check() || !form.reportValidity()) {
            return;
        }

        const data = Object.fromEntries(new FormData(form));

        const item = {
            duration: hours.duration,
            id: old ? id : bookings.length,
            name: data.customer.trim(),
            phone: data.phone.trim(),
            guests: Number(data.guests),
            date: data.date,
            time: data.time,
            source: data.source,
            note: data.note.trim(),
            state: old?.state || "Pending",
        };

        save(
            "reservation",
            {
                ...item,
                key: old?.key || 0,
                expected: old ? dbStatus(old.state) : "",
            },
            5,
            item.date,
        );
    };
}

// 5. Show the actions staff can take at this stage.
function booking(id) {
    const b = bookings[id];
    const left = remaining(b.date, b.time, b.id);

    const current =
        b.date < todayDate || (b.date === todayDate && minutes(b.time) <= clock);

    const actions = [];

    function add(text, next, css = "primary") {
        actions.push(
            `
                <button class="${css}" onclick="changeBooking(${id},'${next}')">
                    ${text}
                </button>
            `,
        );
    }

    let hint = "";

    if (b.state === "Pending") {
        const fits = allowed(b) && left >= b.guests;

        const advice = fits
            ? "Check seating with staff before approval."
            : "Choose another slot or reject the request.";

        hint = `<p>${left} seats available. ${advice}</p>`;

        if (!allowed(b)) {
            hint =
                "<p>This start time is no longer available. Reschedule before approving.</p>";
        }

        if (fits) {
            add("Approve", "Approved");
        }

        add("Reject", "Rejected", "text decline7");
    }

    if (b.state === "Approved") {
        if (current) {
            add("Check in", "Arrived");
            add("No-show", "No-show", "text decline7");
        } else {
            hint =
                "<p>Check-in and no-show actions become available at the start time.</p>";
        }
    }

    if (["Pending", "Approved"].includes(b.state)) {
        actions.push(
            `<button class="text" onclick="bookingForm(${id})">Reschedule</button>`,
        );

        add("Cancel booking", "Cancelled", "text decline7");
    }

    if (b.state === "Arrived") {
        add("Complete", "Completed");
    }

    const duration = b.state === "Pending" ? hours.duration : b.duration;
    const endTime = formatTime(minutes(b.time) + duration);

    openBox(
        "Reservation #" + String(b.key).padStart(3, "0"),
        line("Customer", esc(b.name)) +
            line("Phone", esc(b.phone)) +
            line("Date", dateLabel(b.date)) +
            line("Time", b.time + " – " + endTime) +
            line("Guests", b.guests) +
            line("Source", esc(b.source)) +
            line("Status", statusText(b.state)) +
            line("Special request", esc(b.note) || "None") +
            hint +
            '<div class="controls7">' +
            actions.join("") +
            "</div>",
    );
}

function changeBooking(id, next) {
    const b = bookings[id];

    save("status", {
        key: b.key,
        expected: dbStatus(b.state),
        next: dbStatus(next),
    });
}
