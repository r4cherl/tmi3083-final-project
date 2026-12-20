// 1. Draw the running total using the payments sent by PHP.
function drawRevenue() {
    const canvas = document.querySelector("#revenue");

    if (!canvas || !window.Chart) return;

    const points = JSON.parse(canvas.dataset.sales);
    const fill = canvas.getContext("2d").createLinearGradient(0, 0, 0, 190);

    fill.addColorStop(0, "#18bb8647");
    fill.addColorStop(1, "#18bb8605");

    new Chart(canvas, {
        type: "line",
        data: {
            labels: points.map((point) => point.label),
            datasets: [
                {
                    label: "Revenue (RM)",
                    data: points.map((point) => point.total),
                    borderColor: "#00865f",
                    borderWidth: 3,
                    pointRadius: 3,
                    pointBackgroundColor: "white",
                    backgroundColor: fill,
                    fill: true,
                },
            ],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 7 } },
                y: { beginAtZero: true, ticks: { maxTicksLimit: 5 } },
            },
        },
    });
}

// 2. Refresh the figures without reloading the sidebar.
function setupFilters() {
    const form = document.querySelector("#dateForm");
    const selected = form.querySelector(".selected");

    form.elements.date.onchange = () => {
        if (form.checkValidity()) form.requestSubmit(selected);
    };

    form.onsubmit = async function (event) {
        event.preventDefault();

        const view = document.querySelector("#view");
        if (view.hasAttribute("aria-busy")) return;

        const params = new URLSearchParams(new FormData(form));
        params.set("period", (event.submitter || selected).value);

        const url = location.pathname + "?" + params;
        view.setAttribute("aria-busy", "true");

        try {
            const response = await fetch(url);
            const html = await response.text();
            const page = new DOMParser().parseFromString(html, "text/html");
            const updated = page.querySelector("#view");

            if (!updated) {
                location.assign(url);
                return;
            }

            const oldCanvas = document.querySelector("#revenue");
            if (oldCanvas) window.Chart?.getChart(oldCanvas)?.destroy();

            // Only copy the updated page content. Scripts are already loaded.
            updated
                .querySelectorAll("script")
                .forEach((script) => script.remove());
            view.replaceChildren(...updated.childNodes);
            history.replaceState(null, "", url);

            setupFilters();
            drawRevenue();
        } catch {
            location.assign(url);
        } finally {
            view.removeAttribute("aria-busy");
        }
    };
}

setupFilters();
drawRevenue();
