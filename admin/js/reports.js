// Show elapsed time and export filtered orders.

// 1. Update the waiting time every minute.
function waiting(order) {
    if (!orderOpen(order)) {
        return "";
    }

    const wait = Math.max(0, Math.floor((Date.now() / 1000 - order.placed) / 60));

    return `
        <small class="wait ${wait > 15 ? "late" : ""}" data-wait="${order.id}">
            ${wait} min waiting
        </small>
    `;
}

setInterval(() => {
    document.querySelectorAll("[data-wait]").forEach((label) => {
        label.outerHTML = waiting(
            orders.find((order) => order.id === Number(label.dataset.wait)),
        );
    });
}, 60000);

// 2. Download only the transactions in the selected dates.
function exportCSV(start, end) {
    const rows = [
        [
            "Order",
            "Date",
            "Time",
            "Member",
            "Item",
            "Quantity",
            "Method",
            "Payment",
            "Amount (RM)",
        ],
    ];

    for (const o of orders) {
        if (o.day < start || o.day > end) {
            continue;
        }

        rows.push([
            o.id,
            o.date,
            o.time,
            o.customer,
            o.dish,
            o.qty,
            o.method,
            payment(o),
            o.amount.toFixed(2),
        ]);
    }

    const csv = rows
        .map((row) =>
            row
                .map(
                    (value) =>
                        '"' +
                        String(value)
                            .replace(/^[=+@\-\t\r]/, "'$&")
                            .replaceAll('"', '""') +
                        '"',
                )
                .join(","),
        )
        .join("\r\n");

    const link = document.createElement("a");

    link.href = URL.createObjectURL(
        new Blob(["\uFEFF", csv], { type: "text/csv;charset=utf-8" }),
    );

    link.download = `FusionConnect-${isoDate(start)}-to-${isoDate(end)}.csv`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}

// 3. Redraw the chart when the sidebar changes width.
function collapse() {
    document.body.classList.toggle("closed");

    const button = document.querySelector("#collapse");

    button.setAttribute("aria-expanded", !document.body.classList.contains("closed"));

    if (!page) {
        render();
    }
}
