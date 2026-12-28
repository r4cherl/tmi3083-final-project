const reportTabs = () =>
  '<div class="controls tools">' +
  tabs(["Sales", "Stock expenses", "Financial overview"]) +
  "</div>";
const canvasBox = "<div class=chart><canvas id=plotCanvas></canvas></div>";
function metric(name, value) {
  return "<div>" + name + "<b>" + value + "</b></div>";
}
function expenseReport() {
  const list = inMonth(purchases, month),
    spent = sum(list),
    salesTotal = sum(inMonth(sales(), month));
  const top =
    title(
      (tab === 1 ? "Stock expenses" : "Financial overview") +
        " · " +
        monthLabel(month),
      btn("Print / Save PDF", "printReport()"),
    ) +
    reportTabs() +
    '<div class="row controls">' +
    chooseMonth() +
    (tab === 1 ? btn("Purchase records", "go(4)") : "") +
    "</div>";
  if (tab === 1) {
    let groups = categories
      .map((s) => [s, sum(list.filter((p) => p.category === s))])
      .filter((a) => a[1])
      .sort((a, b) => b[1] - a[1]);
    graph = {
      labels: groups.map((a) => a[0]),
      values: groups.map((a) => a[1] / 100),
    };
    return (
      top +
      card(
        "<div class=summary>" +
          metric("Stock purchases", money(spent)) +
          metric("Records", list.length) +
          metric("Largest category", groups[0]?.[0] || "—") +
          "</div><h2>Spending by category</h2>" +
          (spent ? canvasBox : "<p>No purchases this month.</p>"),
      ) +
      card(
        "<h2>Highest individual purchases</h2>" +
          list
            .sort((a, b) => b.amount - a.amount)
            .slice(0, 3)
            .map((p) =>
              row(
                esc(p.item) + mini(esc(p.supplier) + " · " + fmt(p.date)),
                money(p.amount),
              ),
            )
            .join(""),
      ) +
      (printing
        ? table(
            ["Date", "Item", "Supplier", "Total"],
            list.map((p) => [
              fmt(p.date),
              esc(p.item),
              esc(p.supplier),
              money(p.amount),
            ]),
          )
        : "")
    );
  }
  let range = months.filter((m) => m <= month).slice(-6),
    salesByMonth = range.map((m) => sum(inMonth(sales(), m)) / 100);
  graph = {
    labels: range.map((m) => monthLabel(m).slice(0, 3) + " " + m.slice(2, 4)),
    values: salesByMonth,
    expenses: range.map((m) => cost(m) / 100),
  };
  return (
    top +
    card(
      "<div class=summary>" +
        metric("Sales revenue", money(salesTotal)) +
        metric("Stock purchases", money(spent)) +
        metric("Sales less purchases", money(salesTotal - spent)) +
        "</div><p>" +
        (salesTotal
          ? "Purchases account for " +
            ((100 * spent) / salesTotal).toFixed(1) +
            "% of sales. "
          : "") +
        "The difference excludes wages, rent, other costs and changes in stock value.</p>",
    ) +
    card(
      "<h2>Monthly sales and purchases</h2>" +
        canvasBox +
        "<p>Up to six recorded months, through the selected month.</p>",
    )
  );
}

let graph;
function reports() {
  if (tab) return expenseReport();
  let start =
      period === 0
        ? day
        : period === 1
          ? shift(day, -((dateOf(day).getUTCDay() + 6) % 7))
          : day.slice(0, 8) + "01",
    end =
      period === 0
        ? day
        : period === 1
          ? shift(start, 6)
          : shift(shift(start, 32).slice(0, 8) + "01", -1);
  if (end > today) end = today;
  let list = sales().filter((o) => o.date >= start && o.date <= end),
    count = new Map();
  list.forEach((o) =>
    o.lines.forEach((l) => count.set(l.name, (count.get(l.name) || 0) + l.qty)),
  );
  let labels = [],
    values = [];
  if (!period) {
    for (let h = 0; h < 24; h++) {
      labels.push(h + ":00");
      values.push(sum(list.filter((o) => parseInt(o.time) === h)) / 100);
    }
  } else
    for (let x = start; x <= end; x = shift(x, 1)) {
      labels.push(
        period === 1
          ? dateOf(x).toLocaleDateString("en-GB", {
              weekday: "short",
              timeZone: "UTC",
            })
          : +x.slice(-2),
      );
      values.push(sum(list.filter((o) => o.date === x)) / 100);
    }
  graph = { labels, values };
  let controls =
    '<div class="row controls"><div class=links>' +
    ["Daily", "Weekly", "Monthly"]
      .map((s, i) =>
        btn(s, "period=" + i + ";index=0;render()", i === period ? "on" : ""),
      )
      .join("") +
    "</div><div class=links>" +
    ["Date", "Week containing", "Month"][period] +
    ' <input aria-label="Report date" type="' +
    (period === 2 ? "month" : "date") +
    '" min="' +
    (period === 2 ? "2000-01" : "2000-01-01") +
    '" max="' +
    today.slice(0, period === 2 ? 7 : 10) +
    '" value="' +
    day.slice(0, period === 2 ? 7 : 10) +
    "\" onchange=\"if(this.value&&this.validity.valid){day=this.value+(period===2?'-01':'');index=0;render()}\"></div></div>";
  let details = table(
    ["Order", "Date", "Time", "Qty", "Paid"],
    list.map((o) => [
      "#" + o.id,
      fmt(o.date),
      o.time,
      o.lines.reduce((s, l) => s + l.qty, 0),
      rm(o.amount),
    ]),
  );
  return (
    title(
      "Sales · " + fmt(start) + (end === start ? "" : " – " + fmt(end)),
      btn("Print / Save PDF", "printReport()"),
    ) +
    reportTabs() +
    controls +
    card(
      "<div class=summary>" +
        metric("Sales", money(sum(list))) +
        metric("Completed orders", list.length) +
        metric(
          "Average order",
          money(list.length ? Math.round(sum(list) / list.length) : 0),
        ) +
        "</div><h2>Revenue by " +
        (period ? "day" : "hour") +
        "</h2>" +
        canvasBox,
    ) +
    card(
      "<h2>Best sellers · Servings sold</h2>" +
        [...count]
          .sort((a, b) => b[1] - a[1])
          .slice(0, 5)
          .map(([s, n]) => row(esc(s), n))
          .join(""),
    ) +
    (printing
      ? details
      : "<details id=tx><summary>Transaction records (" +
        list.length +
        ")</summary>" +
        details +
        "</details>")
  );
}
function printReport() {
  printing = true;
  render();
  window.print();
  printing = false;
  render();
}
function plot() {
  if (!document.getElementById("plotCanvas")) return;
  let { labels, values, expenses } = graph;
  const series = (label, data, color) => ({
    label,
    data,
    backgroundColor: color,
    borderRadius: 4,
    maxBarThickness: 52,
  });
  let datasets = [
    series(
      tab === 1 ? "Purchases" : "Sales",
      values,
      tab === 1 ? "#bf7629" : "#20826a",
    ),
  ];
  if (expenses) datasets.push(series("Stock purchases", expenses, "#ce8636"));
  chart = new Chart(document.getElementById("plotCanvas"), {
    type: "bar",
    data: { labels, datasets },
    options: {
      animation: false,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: !!expenses, position: "bottom" },
        tooltip: {
          callbacks: {
            label: (t) =>
              t.dataset.label + " · " + money(Math.round(t.raw * 100)),
          },
        },
      },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { callback: (v) => "RM " + v } },
      },
    },
  });
}
