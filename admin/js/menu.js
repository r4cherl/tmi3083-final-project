// 1. Read the search box and show the matching rows.

function searchRows() {
    const term = document.querySelector("#query").value.toLowerCase();
    const filter = document.querySelector("#category")?.value;
    const results = document.querySelector("#data");

    if (page === 1) {
        results.innerHTML = matchingOrders(term, filter);
    }

    if (page === 2) {
        results.innerHTML = matchingDishes(term, filter);
        updateSelection();
    }

    if (page === 3) {
        results.innerHTML = matchingMembers(term);
    }
}

// 2. Find orders by customer, dish or order number.
function matchingOrders(term, paymentFilter) {
    const matches = orders.filter((order) => {
        const number = String(order.id).padStart(3, "0");
        const text = `${order.customer} ${order.dish} #${number}`;

        if (!text.toLowerCase().includes(term)) {
            return false;
        }

        if (paymentFilter === "All payments") {
            return true;
        }

        if (paymentFilter === "Paid") {
            return order.paid;
        }

        return ["unpaid", "pending"].includes(order.payment);
    });

    return orderTable(matches);
}

// 3. Count only paid orders when showing a member's spending.
function matchingMembers(term) {
    const rows = members.map((member, index) => {
        const text = names[index] + " " + member.email;

        if (!text.toLowerCase().includes(term)) {
            return "";
        }

        const purchases = orders.filter((order) => {
            return order.user === Number(member.user_id) && order.paid;
        });

        const cells = [
            person(esc(names[index])),
            points[index],
            purchases.length,
            money(sum(purchases)),
        ];

        return row(cells, `profile(${index})`);
    });

    const headings = ["Member", "Points", "Paid orders", "Total spent"];

    return table(headings, rows.join(""));
}

// 4. Keep each dish's original position so Edit opens the right dish.
function matchingDishes(term, category) {
    const matches = [];

    dishes.forEach((dish, index) => {
        const nameMatches = dish.name.toLowerCase().includes(term);

        const categoryMatches =
            category === "All categories" || category === dish.category;

        if (matchesType(dish) && nameMatches && categoryMatches) {
            matches.push(index);
        }
    });

    const selectAll = `
        <input
            id="selectPage"
            type="checkbox"
            aria-label="Select this page"
            onchange="selectPage(this.checked)"
        >
    `;
    const headings = [selectAll, "Dish", "Category", "Price", "Availability", "Action"];

    const visible = matches.slice(offset, offset + 10);
    const rows = visible.map(dishRow);

    return table(headings, rows.join("")) + menuPages(matches.length);
}

// 5. Keep the checkbox and availability button separate from Edit.
function dishRow(index) {
    const dish = dishes[index];

    const checkbox = `
        <input
            type="checkbox"
            class="pick"
            value="${index}"
            aria-label="Select ${esc(dish.name)}"
            onclick="event.stopPropagation()"
            onkeydown="event.stopPropagation()"
            onchange="updateSelection()"
        >
    `;

    const availability = `
        <button
            type="button"
            class="availability"
            aria-pressed="${!dish.off}"
            aria-label="Availability of ${esc(dish.name)}"
            onclick="event.stopPropagation(); toggleDish(${index}, this)"
            onkeydown="event.stopPropagation()"
        >
            ${dish.off ? "Sold out" : "Available"}
        </button>
    `;

    const cells = [
        checkbox,
        esc(dish.name),
        esc(dish.category),
        money(dish.price),
        availability,
        "Edit",
    ];

    return row(cells, `edit(${index})`);
}

// 6. Show ten dishes per page.
function menuPages(total) {
    const first = total ? offset + 1 : 0;
    const last = Math.min(total, offset + 10);
    let buttons = "";

    if (offset > 0) {
        buttons += action(
            "Previous",
            "offset -= 10; searchRows()",
            "chevron-left",
            "text",
        );
    }

    if (last < total) {
        buttons += action(
            "Next",
            "offset += 10; searchRows()",
            "chevron-right",
            "text",
        );
    }

    return `
        <div class="pair pad">
            ${first}–${last} of ${total}
            <div class="row">${buttons}</div>
        </div>
    `;
}

// 7. Use the same form to add a dish or edit one.
function edit(index) {
    const dish = dishes[index] || {
        name: "",
        price: 0,
        category: dishes.find(matchesType)?.category,
    };

    const choices = categories.map((category) => {
        const selected = category === dish.category ? "selected" : "";

        return `<option ${selected}>${esc(category)}</option>`;
    });

    let deleteButton = "";

    if (index >= 0) {
        deleteButton = `
            <button class="text decline7" onclick="deleteDish(${index})">
                Delete dish
            </button>
        `;
    }

    const title = index < 0 ? "Add dish" : "Edit dish";

    openBox(
        title,
        `
            <p>Existing orders keep their original prices.</p>

            <form id="editor">
                <label>
                    Dish name
                    <input
                        required
                        pattern=".*\\S.*"
                        maxlength="120"
                        name="dish"
                        value="${esc(dish.name)}"
                    >
                </label>

                <label>
                    Category
                    <select name="group">${choices.join("")}</select>
                </label>

                <label>
                    Price (RM)
                    <input
                        type="number"
                        name="price"
                        value="${dish.price}"
                        step=".01"
                        min="0"
                        max="999999"
                        required
                    >
                </label>

                <label>
                    Availability
                    <select name="status">
                        <option>Available</option>
                        <option ${dish.off ? "selected" : ""}>Sold out</option>
                    </select>
                </label>

                <label>
                    Description
                    <input name="description" maxlength="5000">
                </label>

                <button class="primary">Save dish</button>
            </form>
            ${deleteButton}
        `,
    );

    const form = document.querySelector("#editor");

    form.elements.description.value = dish.description || "";

    // 8. Send the new details to PHP.
    form.onsubmit = (event) => {
        event.preventDefault();

        const fields = new FormData(form);

        save("dish", {
            id: dish.id || 0,
            name: fields.get("dish").trim(),
            price: Number(fields.get("price")),
            category: fields.get("group"),
            off: fields.get("status") === "Sold out",
            description: fields.get("description"),
        });
    };
}

// 9. Ask before deleting a dish.
function deleteDish(index) {
    const dish = dishes[index];

    if (confirm("Delete " + dish.name + "?")) {
        save("delete", { id: dish.id });
    }
}
