// 1. Fill the pop-up with a dish or start with a blank form.
const editor = document.querySelector("#editor");
const fields = editor.querySelector("form").elements;

function openDish(dish) {
    editor.querySelector("h2").textContent = dish ? "Edit dish" : "Add dish";
    editor.querySelector("[role=alert]")?.remove();

    fields.id.value = dish?.item_id ?? 0;
    fields.name.value = dish?.name ?? "";
    fields.price.value = dish?.price ?? "";
    fields.description.value = dish?.description ?? "";
    fields.is_available.checked = !dish || Number(dish.is_available) === 1;
    fields.category_id.selectedIndex = 0;

    if (dish) fields.category_id.value = dish.category_id;

    editor.showModal();
}

document.querySelector("#addDish").onclick = () => openDish();
document.querySelector("#closeDish").onclick = () => editor.close();

for (const button of document.querySelectorAll("[data-dish]")) {
    button.onclick = () => openDish(JSON.parse(button.dataset.dish));
}

// 2. Let the admin correct the form if PHP found a mistake.
if (editor.querySelector("[role=alert]") || Number(fields.id.value)) {
    editor.showModal();
}

// 3. Ask first because deleting an unused dish is permanent.
for (const form of document.querySelectorAll(".remove-dish")) {
    form.onsubmit = () =>
        confirm("Delete this dish and its ingredient links permanently?");
}
