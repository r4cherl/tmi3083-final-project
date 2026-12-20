// The chart only appears when there are paid orders.
function drawChart() {
    const canvas = document.querySelector('#popular');

    if (!canvas) {
        return;
    }

    const dishes = JSON.parse(canvas.dataset.items);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: dishes.map(dish => dish.item_name),
            datasets: [{
                label: 'Servings',
                data: dishes.map(dish => Number(dish.qty)),
                backgroundColor: '#b04b30',
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { ticks: { precision: 0 } } }
        }
    });
}

drawChart();

const form = document.querySelector('.tools');

// When Apply is clicked, refresh just the figures and the table.
form.onsubmit = async function (event) {
    event.preventDefault();

    const filters = new URLSearchParams(new FormData(form));
    const url = location.pathname + '?' + filters;
    const button = form.querySelector('button');

    button.disabled = true;

    try {
        const response = await fetch(url);
        const html = await response.text();
        const page = new DOMParser().parseFromString(html, 'text/html');
        const newResults = page.querySelector('#results');

        // The server may have sent the login page if the session ended.
        if (!newResults) {
            location.assign(url);
            return;
        }

        const oldChart = document.querySelector('#popular');

        if (oldChart) {
            Chart.getChart(oldChart)?.destroy();
        }

        document.querySelector('#results').replaceWith(newResults);
        history.replaceState(null, '', url);
        drawChart();
    } catch {
        // Try a normal page load if the quick update fails.
        location.assign(url);
    } finally {
        button.disabled = false;
    }
};
