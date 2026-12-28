function items() {
  return menu
    .map((m, i) => ({ ...m, i }))
    .filter(
      (m) =>
        !m.removed &&
        (!tab || m.type === ["", "Food", "Drinks"][tab]) &&
        quick(m.name, query),
    );
}
function orderList() {
  let r = [];
  orders.forEach((o, i) => {
    if (
      (tab === 1 && !pending(o)) ||
      (tab === 2 && !["Preparing"].includes(o.status)) ||
      !quick("#" + o.id + " " + o.customer, query)
    )
      return;
    r.push([
      "#" + o.id + mini(fmt(o.date)),
      esc(o.customer),
      badge(o.status, pending(o)),
      btn("View", "orderInfo(" + i + ")"),
    ]);
  });
  return (
    title("Preparation is handled by the kitchen.") +
    toolsRow(["All", "Pending", "In progress"]) +
    table(["Order", "Customer", "Status", ""], r)
  );
}
function members() {
  let r = [];
  people.forEach((p, i) => {
    if (quick(p.name + " " + p.email, query))
      r.push([esc(p.name), p.pts, btn("View", "memberInfo(" + i + ")")]);
  });
  return (
    title(
      "View member accounts and manage rewards.",
      tab ? btn("+ Add reward", "reward(-1)", "primary") : "",
    ) +
    toolsRow(["Members", "Loyalty rewards"], !tab) +
    (tab
      ? table(
          ["Reward", "Points", "Status", ""],
          rewards.map(([s, c, a], i) => [
            esc(s),
            c,
            badge(a ? "Active" : "Disabled", !a),
            btn("Edit", "reward(" + i + ")"),
          ]),
        )
      : table(["Name", "Points", ""], r))
  );
}
function memberInfo(i) {
  let p = people[i];
  popup(
    p.name,
    "<p>" +
      esc(p.email) +
      " · " +
      p.pts +
      " pts</p><b>Points activity</b>" +
      historyFor(p),
  );
}
function historyFor(p) {
  return p.history.length
    ? p.history.map((h) => row(esc(h), "")).join("")
    : "<p>No recent activity.</p>";
}
const monthLabel = (m) =>
  dateOf(m + "-01").toLocaleDateString("en-GB", {
    month: "long",
    year: "numeric",
    timeZone: "UTC",
  });
const categories = [
  "Meat & fish",
  "Produce",
  "Dry goods",
  "Dairy",
  "Beverages",
  "Other",
];
const inMonth = (a, m) => a.filter((x) => x.date.startsWith(m)),
  cost = (m) => sum(inMonth(purchases, m)),
  money = (n) =>
    "RM " +
    (n / 100).toLocaleString("en-MY", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
function chooseMonth() {
  return (
    '<div style="position:relative"><span style="position:absolute;pointer-events:none;left:12px;top:10px;z-index:1">' +
    monthLabel(month) +
    '</span><select style="width:190px;color:transparent" aria-label="Month" onchange="month=this.value;index=0;render()">' +
    months
      .slice()
      .reverse()
      .map(
        (m) =>
          '<option value="' +
          m +
          '" ' +
          (m === month ? "selected" : "") +
          ">" +
          monthLabel(m) +
          "</option>",
      )
      .join("") +
    "</select></div>"
  );
}
function menuPage() {
  return (
    title(
      "Set prices, availability and ingredients per serving.",
      btn("+ Add item", "dish(-1)", "primary"),
    ) +
    toolsRow(["All", "Food", "Drinks"]) +
    table(
      ["Item", "Price", "Status", ""],
      items().map((m) => [
        esc(m.name),
        rm(m.price),
        badge(
          m.status === "Available" && !m.effective ? "No stock" : m.status,
          !m.effective,
        ),
        btn("Edit", "dish(" + m.i + ")"),
      ]),
    )
  );
}
function records() {
  let r = [];
  purchases.forEach((p, i) => {
    if (
      p.date.startsWith(month) &&
      quick([p.item, p.supplier, p.category].join(" "), query)
    )
      r.push([
        fmt(p.date),
        "<b>" + esc(p.item) + "</b>" + mini(p.qty + " " + p.unit),
        esc(p.supplier),
        money(p.amount),
        btn("Edit", "purchase(" + i + ")"),
      ]);
  });
  return (
    title(
      "Record spending when you buy supplies.",
      "<div class=links>" +
        btn("New ingredient", "newStock()") +
        btn("+ Add purchase", "purchase(-1)", "primary") +
        "</div>",
    ) +
    '<div class="row tools">' +
    chooseMonth() +
    '<input aria-label="Search purchases" type=search placeholder="Item, supplier or category" value="' +
    esc(query) +
    '" oninput="searchFor(this.value)"></div>' +
    '<div class="row total"><div>' +
    monthLabel(month) +
    " · All purchases<b>" +
    money(cost(month)) +
    "</b></div>" +
    btn("Expense report →", "go(6,1)") +
    "</div><div class=ledger>" +
    table(["Date", "Item", "Supplier", "Total", ""], r) +
    "</div>"
  );
}
// Pass stable database IDs instead of row positions when the table updates.
function submitChange(action, values, file) {
  saveAction(action, values, file);
  return true;
}
function choose(label, name, rows, current) {
  return (
    "<label>" +
    label +
    '<select name="' +
    name +
    '" required>' +
    rows
      .map(
        (r) =>
          '<option value="' +
          r.id +
          '" ' +
          (r.id == current ? "selected" : "") +
          ">" +
          esc(r.name) +
          "</option>",
      )
      .join("") +
    "</select></label>"
  );
}
function orderInfo(i) {
  let o = orders[i];
  popup(
    "Order #" + o.id,
    "<p>" +
      esc(o.customer) +
      " · " +
      o.stamp +
      "<br>" +
      esc(o.kind.replace("_", " ")) +
      " · " +
      esc(o.payment || "unpaid") +
      (o.kind === "pre_order" ? "<br>Reserved for " + o.due.slice(0, 16) : "") +
      "</p>" +
      badge(o.status) +
      o.lines.map((l) => row(esc(l.name), l.qty + " ×")).join("") +
      row("Total", rm(o.amount)) +
      "<p>" +
      esc(o.note || "") +
      "</p>",
    null,
    null,
    o.status === "Received"
      ? btn("Cancel order", "cancelOrder(" + o.id + ")", "danger")
      : "",
  );
}
function cancelOrder(id) {
  popup(
    "Cancel #" + id + "?",
    "<p>Return deducted ingredients and reverse the simulated payment.</p>",
    "Confirm cancellation",
    () => submitChange("cancel", { id }),
  );
}
function reservations() {
  const rows = [];
  bookings.forEach((b, i) => {
    if (
      (tab && b.status !== "pending") ||
      !quick(b.date + " " + b.name + " " + b.phone, query)
    )
      return;
    rows.push([
      fmt(b.date) + mini(b.time),
      esc(b.name) + mini(b.guests + " guests"),
      badge(b.status, b.status === "pending"),
      btn("View", "booking(" + i + ")"),
    ]);
  });
  return (
    title(
      "Review incoming requests and arrivals.",
      "<div class=links>" +
        btn("Operating hours", "settings()") +
        btn("+ Booking", "bookForm(-1)", "primary") +
        "</div>",
    ) +
    toolsRow(["All", "Pending"]) +
    table(["Date", "Guest", "Status", ""], rows)
  );
}
function booking(i) {
  const b = bookings[i],
    choices =
      {
        pending: ["approved", "rejected", "cancelled"],
        approved: ["arrived", "no_show", "cancelled"],
        arrived: ["completed"],
      }[b.status] || [];
  popup(
    b.name,
    "<p>" +
      fmt(b.date) +
      " · " +
      b.time +
      " · " +
      b.guests +
      " guests<br>" +
      esc(b.phone) +
      " · " +
      esc(b.source) +
      "<br>" +
      esc(b.note || "") +
      "</p>" +
      (b.meal
        ? "<p>Pre-order #" +
          b.meal +
          " · Cancelling before prep restores stock and refunds the demo payment.</p>"
        : "") +
      badge(b.status) +
      (choices.length ? sel("New status", "next", choices, choices[0]) : ""),
    choices.length ? "Confirm" : null,
    (f) => submitChange("status", { ...f, key: b.id, expected: b.status }),
    ["approved", "pending"].includes(b.status)
      ? btn("Edit", "bookForm(" + i + ")")
      : "",
  );
}
function bookForm(i) {
  const b = bookings[i] || {
    date: today,
    time: hours.opens.slice(0, 5),
    guests: 2,
    source: "Phone",
  };
  popup(
    "Booking",
    field("Name", "name", b.name) +
      field("Phone", "phone", b.phone, "tel", "minlength=7") +
      sel(
        "Source",
        "source",
        ["Phone", "Website", "Walk-in", "WhatsApp"],
        b.source,
      ) +
      field("Date", "date", b.date, "date", "min=" + today) +
      field("Time", "time", b.time, "time") +
      field(
        "Guests",
        "guests",
        b.guests,
        "number",
        "min=1 max=" + hours.capacity,
      ) +
      field("Notes", "note", b.note || "").replace("required", ""),
    "Save",
    (f) => submitChange("booking", { ...f, key: b.id, expected: b.status }),
  );
}
function settings() {
  popup(
    "Operating hours",
    field("Open", "open", hours.opens.slice(0, 5), "time") +
      field("Close", "close", hours.closes.slice(0, 5), "time") +
      field(
        "Capacity",
        "capacity",
        hours.capacity,
        "number",
        "min=1 max=1000",
      ) +
      field(
        "Visit length (minutes)",
        "duration",
        hours.duration_minutes,
        "number",
        "min=1 max=1439",
      ) +
      sel("Slot interval", "step", [15, 30, 60], +hours.step_minutes) +
      "<p>Closed days</p><div class=links>" +
      ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"]
        .map(
          (d, i) =>
            "<label>" +
            d +
            "<input type=checkbox name=d" +
            i +
            " " +
            (hours.closed_days.split(",").includes(String(i))
              ? "checked"
              : "") +
            "></label>",
        )
        .join("") +
      "</div>",
    "Save",
    (f) =>
      submitChange("settings", {
        ...f,
        step: +f.step,
        closed: [0, 1, 2, 3, 4, 5, 6].filter((i) => f["d" + i]),
      }),
  );
}
function reward(i) {
  let [s, c, a, id] = rewards[i] || ["", 100, true, 0];
  popup(
    i < 0 ? "New reward" : "Edit reward",
    field("Reward name", "name", s) +
      field("Points required", "pts", c, "number", "min=1 max=99999") +
      sel("Status", "state", ["Active", "Disabled"], a ? "Active" : "Disabled"),
    "Save",
    (f) => submitChange("reward", { ...f, id }),
  );
}
function dish(i) {
  const m = menu[i] || { id: 0, price: 0, status: "Available", recipe: {} };
  popup(
    i < 0 ? "New menu item" : "Edit menu item",
    field("Item name", "name", m.name) +
      choose("Category", "category", groups, m.category) +
      field(
        "Price (RM)",
        "price",
        m.price / 100,
        "number",
        "min=.01 step=.01 max=999999",
      ) +
      '<label>Description<input name=description maxlength=500 value="' +
      esc(m.description || "") +
      '"></label><label>Photo (optional, up to 2 MB)<input type=file accept="image/jpeg,image/png,image/webp" name=photo></label>' +
      sel(
        "Availability",
        "status",
        ["Available", "Sold out", "Disabled"],
        m.status,
      ) +
      "<details " +
      (i < 0 ? "open" : "") +
      "><summary>Ingredients per serving</summary><p>Set unused ingredients to zero.</p>" +
      ingredients
        .map(
          (g) =>
            "<label class=recipe>" +
            esc(g.name) +
            " (" +
            esc(g.unit) +
            ")<input name=q" +
            g.id +
            " type=number min=0 step=" +
            (g.unit === "pcs" ? 1 : 0.001) +
            ' value="' +
            (m.recipe[g.id] || 0) +
            '" required></label>',
        )
        .join("") +
      "</details>",
    "Save",
    (f) => {
      const photo = f.photo;
      delete f.photo;
      return submitChange("menu", { ...f, id: m.id }, photo);
    },
    i < 0 ? "" : btn("Delete", "deleteDish(" + i + ")", "danger"),
  );
}
function deleteDish(i) {
  const m = menu[i];
  popup(
    "Remove menu item?",
    "<p>" +
      esc(m.name) +
      " will disappear from the menu. Existing orders stay in reports.</p>",
    "Remove",
    () => submitChange("deleteDish", { id: m.id }),
  );
}
function newStock() {
  popup(
    "New ingredient",
    field("Name", "name") +
      sel("Unit", "unit", ["kg", "g", "L", "ml", "pcs"], "kg") +
      field("Low stock threshold", "min", 1, "number", "min=0 step=.001") +
      "<p>Record a purchase to increase its balance.</p>",
    "Save",
    (f) => submitChange("ingredient", f),
  );
}
function purchase(i) {
  let p = purchases[i] || {
    id: 0,
    date: month === today.slice(0, 7) ? today : month + "-01",
    qty: 1,
    amount: 0,
  };
  popup(
    i < 0 ? "Add purchase" : "Edit purchase",
    field(
      "Purchase date",
      "date",
      p.date,
      "date",
      "max=" + today + " min=2000-01-01",
    ) +
      choose(
        "Ingredient and unit",
        "ingredient",
        ingredients.map((g) => ({ ...g, name: g.name + " (" + g.unit + ")" })),
        p.ingredient,
      ) +
      sel("Category", "category", categories, p.category) +
      field("Supplier", "supplier", p.supplier) +
      field(
        "Quantity in selected units",
        "qty",
        +p.qty,
        "number",
        "min=.001 step=.001",
      ) +
      field(
        "Total paid (RM)",
        "amount",
        p.amount ? p.amount / 100 : "",
        "number",
        "min=.01 step=.01",
      ) +
      "<p>Enter the full cost. Saving updates kitchen stock.</p>",
    "Save purchase",
    (f) => {
      query = "";
      month = f.date.slice(0, 7);
      index = 0;
      return submitChange("purchase", { ...f, id: p.id, revision: p.revision });
    },
    i < 0 ? "" : btn("Delete", "removePurchase(" + i + ")", "danger"),
  );
}
function removePurchase(i) {
  const p = purchases[i];
  popup(
    "Reverse purchase?",
    "<p>" +
      esc(p.item) +
      " · " +
      money(p.amount) +
      "<br>Deduct " +
      p.qty +
      " " +
      esc(p.unit) +
      " from stock.</p>",
    "Delete",
    () => submitChange("deletePurchase", { id: p.id, revision: p.revision }),
  );
}
