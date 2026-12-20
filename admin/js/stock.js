// Add, edit, archive or adjust ingredients.

function ingredient(index = -1) {
    // 1. Start with a blank form or fill in the current ingredient.
    const editing = index >= 0;
    const [name, quantity, minimum, unit] = stock[index] || ["", 0, 1, "pcs"];

    const title = editing ? "Edit ingredient" : "Add ingredient";
    const buttonText = editing ? "Save changes" : "Add ingredient";

    // 2. Keep the original unit in the list of choices.
    const units = new Set(["pcs", "kg", "g", "L", "ml", unit]);
    let unitOptions = "";

    for (const choice of units) {
        const selected = choice === unit ? "selected" : "";

        unitOptions += `<option ${selected}>${esc(choice)}</option>`;
    }

    let archiveButton = "";

    if (editing) {
        archiveButton = `
            <button
                type="button"
                class="text decline7"
                onclick="archiveItem(${index})"
            >
                Archive
            </button>
        `;
    }

    // 3. Show the ingredient form.
    openBox(
        title,
        `
            <form id="ingredient">
                <label>
                    Ingredient name
                    <input
                        name="title"
                        required
                        maxlength="60"
                        value="${esc(name)}"
                    >
                </label>

                <label>
                    Unit
                    <select name="unit">${unitOptions}</select>
                </label>

                <div class="fields8">
                    <label>
                        On hand
                        <input
                            name="amount"
                            type="number"
                            min="0"
                            max="9999999"
                            required
                            value="${quantity}"
                        >
                    </label>

                    <label>
                        Minimum stock
                        <input
                            name="minimum"
                            type="number"
                            max="9999999"
                            required
                            value="${minimum}"
                        >
                    </label>
                </div>

                <p id="stockNote" role="status"></p>

                <div class="pair">
                    <button class="primary">${buttonText}</button>
                    ${archiveButton}
                </div>
            </form>
        `,
    );

    const form = document.querySelector("#ingredient");
    const fields = form.elements;

    // 4. Count pieces in whole numbers and allow decimals for other units.
    function validate() {
        const step = fields.unit.value === "pcs" ? "1" : "0.01";

        fields.amount.step = step;
        fields.minimum.step = step;
        fields.minimum.min = step;

        // Check archived ingredients too, so a name cannot be used twice.
        const newName = fields.title.value.trim().toLowerCase();
        const allItems = [...stock, ...archived];

        const duplicate = allItems.some((item, position) => {
            const sameName = item[0].toLowerCase() === newName;

            return position !== index && sameName;
        });

        let error = "";

        if (!newName) {
            error = "Enter an ingredient name.";
        } else if (duplicate) {
            error = "This name already exists. Check active and archived items.";
        }

        fields.title.setCustomValidity(error);

        const note = document.querySelector("#stockNote");

        if (editing && unit !== fields.unit.value) {
            note.textContent =
                "Enter both quantities in the new unit. " +
                "Values are not converted automatically.";
        } else {
            note.textContent =
                "Stock at or below the minimum appears in the restock list.";
        }
    }

    form.oninput = validate;
    validate();

    // 5. Send the details to PHP once the form is valid.
    form.onsubmit = (e) => {
        e.preventDefault();
        validate();

        if (!form.reportValidity()) {
            return;
        }

        save("ingredient", {
            id: stock[index]?.[4] || 0,
            previous: quantity,
            name: fields.title.value.trim(),
            amount: Number(fields.amount.value),
            minimum: Number(fields.minimum.value),
            unit: fields.unit.value,
        });
    };
}

// 6. Ask before hiding an ingredient from the stock list.
function archiveItem(i) {
    openBox(
        "Archive ingredient",
        `
            <p>
                Remove ${esc(stock[i][0])} from stock alerts and shopping lists? You can
                restore it from Archived.
            </p>

            <button class="primary" onclick="moveIngredient(${i},true)">
                Confirm archive
            </button>
        `,
    );
}

function moveIngredient(index, remove) {
    const list = remove ? stock : archived;
    const item = list[index];

    save("archive", {
        id: item[4],
        previous: item[1],
        remove,
    });
}

// 7. Show ingredients that can be restored.
function archiveList() {
    const rows = archived.map(
        ([name], index) => `
            <div class="pair detail">
                <b>${esc(name)}</b>
                <button class="text" onclick="moveIngredient(${index}, false)">
                    Restore
                </button>
            </div>
        `,
    );

    openBox("Archived ingredients", rows.join("") || "<p>No archived ingredients.</p>");
}

// 8. Add or remove stock and show the new amount before saving.
function adjust(index) {
    const [name, amount, min, unit] = stock[index];
    const step = unit === "pcs" ? 1 : 0.01;

    openBox(
        "Adjust " + esc(name),
        `
            ${line("On hand", amount + " " + esc(unit))}
            ${line("Minimum", min + " " + esc(unit))}

            <form id="adjustForm">
                <label>
                    Change
                    <select id="direction">
                        <option value="1">Add stock</option>
                        <option value="-1">Remove stock</option>
                    </select>
                </label>

                <label>
                    Quantity (${esc(unit)})
                    <input
                        id="quantity"
                        type="number"
                        step="${step}"
                        min="${step}"
                        max="99999"
                        required
                    >
                </label>

                <p id="after" aria-live="polite"></p>

                <button class="primary">Save adjustment</button>
            </form>
        `,
    );

    const form = document.querySelector("#adjustForm");

    const quantity = form.querySelector("#quantity");

    function preview() {
        const direction = Number(form.querySelector("#direction").value);
        const change = Number(quantity.value) * direction;
        const next = Math.round((amount + change) * 100) / 100;
        const error = next < 0 ? "You cannot remove more than you have." : "";

        quantity.setCustomValidity(error);

        form.querySelector("#after").textContent =
            error || "New stock level · " + next + " " + esc(unit);

        return next;
    }

    form.oninput = preview;

    form.onsubmit = (event) => {
        event.preventDefault();

        const next = preview();

        if (!form.reportValidity()) {
            return;
        }

        save("adjust", {
            id: stock[index][4],
            previous: amount,
            amount: next,
        });
    };
}
