// 1. Filter the rows before splitting them into pages of ten.
function setupTable() {
    const search = document.querySelector("#search");
    const filter = document.querySelector("#filter");
    const pages = document.querySelector("#pages");
    const rows = Array.from(
        document.querySelectorAll("tbody tr[data-id], tbody tr[data-filter]"),
    );
    const size = 10;

    function display(start = 0) {
        const term = search.value.trim().toLowerCase();

        const matches = rows.filter((row) => {
            const textMatches = row.textContent.toLowerCase().includes(term);
            const categoryMatches =
                !filter?.value || filter.value === row.dataset.filter;
            return textMatches && categoryMatches;
        });

        rows.forEach((row) => (row.hidden = true));
        matches
            .slice(start, start + size)
            .forEach((row) => (row.hidden = false));

        const end = Math.min(start + size, matches.length);
        pages.textContent = matches.length
            ? start + 1 + "–" + end + " of " + matches.length
            : "No results";

        const buttons = document.createElement("div");
        buttons.className = "row";

        function addButton(label, position) {
            const button = document.createElement("button");
            button.textContent = label;
            button.onclick = () => display(position);
            buttons.append(button);
        }

        if (start > 0) addButton("Previous", start - size);
        if (end < matches.length) addButton("Next", end);

        pages.append(buttons);
    }

    search.oninput = () => display();
    if (filter) filter.onchange = () => display();

    display();
}

if (document.querySelector("#pages")) setupTable();

// 2. Load details only when someone selects an order or member.
const details = document.querySelector("#details");

async function openDetails(row) {
    if (details.open) return;

    details.innerHTML =
        '<form method="dialog"><button class="text">Close</button></form><div>Loading…</div>';
    const content = details.querySelector("div");
    details.showModal();

    try {
        const response = await fetch("details.php?" + row.dataset.id);

        if (response.redirected) {
            location.assign("login.php");
            return;
        }

        if (!response.ok) throw new Error();
        content.innerHTML = await response.text();
    } catch {
        content.textContent = "Unable to load details. Please try again.";
    }
}

document.addEventListener("click", (event) => {
    const row = event.target.closest("tr[data-id]");
    if (row) openDetails(row);
});

document.addEventListener("keydown", (event) => {
    if (event.key === "Enter" && event.target.matches("tr[data-id]")) {
        openDetails(event.target);
    }
});
