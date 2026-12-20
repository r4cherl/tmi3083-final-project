// Select dishes on the current page and apply a change.

// 1. Count the dishes ticked on this page.
function updateSelection() {
    const boxes = [...document.querySelectorAll(".pick")];
    const count = boxes.filter((box) => box.checked).length;
    const all = document.querySelector("#selectPage");

    all.checked = count > 0 && count === boxes.length;

    all.indeterminate = count > 0 && count < boxes.length;
    document.querySelector("#bulkCount").textContent = count + " selected";
    document.querySelectorAll(".bulk button").forEach((btn) => (btn.disabled = !count));
}

function selectPage(checked) {
    document.querySelectorAll(".pick").forEach((box) => (box.checked = checked));
    updateSelection();
}

// 2. Save the same availability for all ticked dishes.
function applyBulk(off) {
    const chosen = [...document.querySelectorAll(".pick:checked")];

    save("availability", {
        ids: chosen.map((box) => dishes[Number(box.value)].id),
        off,
    });
}

// 3. Buy enough to bring each low item up to twice its minimum.
function shoppingList() {
    const rows = stock
        .map((item) => {
            const [name, amount, min, unit] = item;

            if (amount > min) {
                return "";
            }

            const buy = Number(((min || 1) * 2 - amount).toFixed(2));

            return `
                <tr>
                    <td>
                        <input type="checkbox" aria-label="Picked up ${esc(name)}">
                    </td>
                    <td>
                        <b>${esc(name)}</b>
                    </td>
                    <td>${amount} ${esc(unit)}</td>
                    <td>${min} ${esc(unit)}</td>
                    <td>${statusText(stockLabel(item))}</td>
                    <td>
                        <b>${buy} ${esc(unit)}</b>
                    </td>
                </tr>
            `;
        })
        .join("");

    const headings = ["Got it", "Ingredient", "On hand", "Minimum", "Status", "Buy"];

    const list = rows
        ? table(headings, rows)
        : '<p class="pad">All ingredients are above their minimum.</p>';

    view.innerHTML = `
        <div class="pair title">
            <div>
                <h1>Restock shopping list</h1>
                <p>Wazzaabi · Bintulu · ${dateLabel(todayDate)}</p>
            </div>

            <div class="row">
                <button class="text" onclick="go(6)">Back to inventory</button>
                ${action("Print / Save PDF", "window.print()", "printer")}
            </div>
        </div>

        <section class="panel table">
            <div class="pad">
                <h2>Ingredients to buy</h2>
                <p>
                    Suggested amounts bring stock to twice the minimum. Tick items as you
                    shop, then adjust inventory when supplies arrive.
                </p>
            </div>
            ${list}
        </section>
    `;
}
