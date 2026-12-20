// Order details, member purchases and dashboard summaries.

// 1. Show the order details when a row is clicked.
function orderTable(list) {
    return table(
        ["Order", "Customer", "Date & time", "Method", "Payment", "Amount"],
        list
            .map((o) =>
                row(
                    [
                        "#" + String(o.id).padStart(3, "0"),
                        person(esc(o.customer)),
                        dateLabel(o.date) + ", " + o.time + waiting(o),
                        esc(o.method),
                        statusText(payment(o)),
                        "<b>" + money(o.amount) + "</b>",
                    ],
                    "details(" + o.id + ")",
                ),
            )
            .join(""),
    );
}

function openBox(title, body) {
    modal.innerHTML = `
        <div class="pair">
            <h2>${title}</h2>
            ${action("Close", "modal.close()", "x", "text")}
        </div>
        ${body}
    `;

    if (!modal.open) {
        modal.showModal();
    }
}

const line = (title, value) => `
    <div class="pair detail">
        <span class="muted">${title}</span>
        <b>${value}</b>
    </div>
`;

// 2. Show each dish and its price on the receipt.
function details(id) {
    const o = orders.find((o) => o.id === id);

    openBox(
        "Order #" + id,
        line("Customer", esc(o.customer)) +
            line("Date", dateLabel(o.date) + " " + o.time) +
            line("Order status", esc(o.status)) +
            o.items
                .map((i) => line(i.qty + " × " + esc(i.name), money(i.amount)))
                .join("") +
            line("Total", money(o.amount)) +
            line(esc(o.method), statusText(payment(o))) +
            line("Receipt", esc(o.receipt)),
    );
}

// 3. List the paid orders belonging to this member.
function profile(i) {
    const list = orders.filter((o) => o.user === Number(members[i].user_id) && o.paid);

    openBox(
        esc(names[i]),
        line("Email", esc(members[i].email)) +
            line("Joined", esc(members[i].created_at)) +
            line("Status", esc(members[i].status)) +
            line("Loyalty points", points[i]) +
            line("Total spent", money(sum(list))) +
            `
                <h2>Purchase history</h2>

                <p>Select a paid order to view its receipt.</p>
            ` +
            (list
                .map(
                    (o) =>
                        `
                            <button
                                class="pair paymentRow"
                                onclick="modal.close();details(${o.id})"
                            >
                                <span>
                                    ${dateLabel(o.date)} · ${o.qty} × ${esc(o.dish)}
                                </span>
                                <span>#${o.id}</span>
                                <b>${money(o.amount)}</b>
                            </button>
                        `,
                )
                .join("") || "<p>No paid orders yet.</p>"),
    );
}

// 4. Show today's next bookings and the selected period's payments.
function dashboardExtras(paid) {
    const upcoming = orderedBookings()
        .filter(
            (b) => b.date === todayDate && ["Pending", "Approved"].includes(b.state),
        )
        .map(
            (b) =>
                `
                    <button class="bookingRow" onclick="booking(${b.id})">
                        <b>${b.time}</b>
                        <span>${esc(b.name)}</span>
                        <span class="muted">${b.guests} guests</span>
                        ${statusText(b.state)}
                    </button>
                `,
        );

    const methods = [...new Set(paid.map((order) => order.method))];

    const payments = methods
        .map((method) => {
            const group = paid.filter((order) => order.method === method);

            return { method, amount: sum(group), count: group.length };
        })
        .sort((a, b) => b.amount - a.amount);

    const rows = payments
        .map(
            ({ method, amount, count }) => `
                <div class="paymentRow">
                    <span>${esc(method)}</span>
                    <span class="muted">${count} paid</span>
                    <b>${money(amount)}</b>
                </div>
            `,
        )
        .join("");

    return `
        <div class="charts">
            <section class="panel">
                <div class="pair">
                    <h2>Today's reservations</h2>
                    <button class="text" onclick="go(5)">
                        View all ${icon("arrow-up-right")}
                    </button>
                </div>

                <p>${dateLabel(todayDate)} · ${upcoming.length} bookings remaining</p>
                ${upcoming.join("") || "<p>No more bookings today.</p>"}
            </section>

            <section class="panel">
                <div class="pair">
                    <h2>Payment methods</h2>
                    <b>${money(sum(paid))}</b>
                </div>

                <p>Successful payments in the selected period</p>
                ${rows || "<p>No payments in this period.</p>"}
            </section>
        </div>
    `;
}

// 5. Change availability without opening the edit form.
function toggleDish(index) {
    const dish = dishes[index];

    save("availability", { ids: [dish.id], off: !dish.off });
}
