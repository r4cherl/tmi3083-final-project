const icons = {
  Utensils: [
    ["path", { d: "M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" }],
    ["path", { d: "M7 2v20" }],
    ["path", { d: "M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" }],
  ],
  ReceiptText: [
    ["path", { d: "M13 16H8" }],
    ["path", { d: "M14 8H8" }],
    ["path", { d: "M16 12H8" }],
    [
      "path",
      {
        d: "M4 3a1 1 0 0 1 1-1 1.3 1.3 0 0 1 .7.2l.933.6a1.3 1.3 0 0 0 1.4 0l.934-.6a1.3 1.3 0 0 1 1.4 0l.933.6a1.3 1.3 0 0 0 1.4 0l.933-.6a1.3 1.3 0 0 1 1.4 0l.934.6a1.3 1.3 0 0 0 1.4 0l.933-.6A1.3 1.3 0 0 1 19 2a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1 1.3 1.3 0 0 1-.7-.2l-.933-.6a1.3 1.3 0 0 0-1.4 0l-.934.6a1.3 1.3 0 0 1-1.4 0l-.933-.6a1.3 1.3 0 0 0-1.4 0l-.933.6a1.3 1.3 0 0 1-1.4 0l-.934-.6a1.3 1.3 0 0 0-1.4 0l-.933.6a1.3 1.3 0 0 1-.7.2 1 1 0 0 1-1-1z",
      },
    ],
  ],
  Package: [
    [
      "path",
      {
        d: "M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z",
      },
    ],
    ["path", { d: "M12 22V12" }],
    ["polyline", { points: "3.29 7 12 12 20.71 7" }],
    ["path", { d: "m7.5 4.27 9 5.15" }],
  ],
  LogOut: [
    ["path", { d: "m16 17 5-5-5-5" }],
    ["path", { d: "M21 12H9" }],
    ["path", { d: "M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" }],
  ],
  Clock: [
    ["circle", { cx: "12", cy: "12", r: "10" }],
    ["path", { d: "M12 6v6l4 2" }],
  ],
  ArrowRight: [
    ["path", { d: "M5 12h14" }],
    ["path", { d: "m12 5 7 7-7 7" }],
  ],
  Check: [["path", { d: "M20 6 9 17l-5-5" }]],
  ChefHat: [
    [
      "path",
      {
        d: "M17 21a1 1 0 0 0 1-1v-5.35c0-.457.316-.844.727-1.041a4 4 0 0 0-2.134-7.589 5 5 0 0 0-9.186 0 4 4 0 0 0-2.134 7.588c.411.198.727.585.727 1.041V20a1 1 0 0 0 1 1Z",
      },
    ],
    ["path", { d: "M6 17h12" }],
  ],
  RotateCcw: [
    ["path", { d: "M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" }],
    ["path", { d: "M3 3v5h5" }],
  ],
  Plus: [
    ["path", { d: "M5 12h14" }],
    ["path", { d: "M12 5v14" }],
  ],
  Search: [
    ["path", { d: "m21 21-4.34-4.34" }],
    ["circle", { cx: "11", cy: "11", r: "8" }],
  ],
  Play: [
    [
      "path",
      {
        d: "M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z",
      },
    ],
  ],
  Settings2: [
    ["path", { d: "M14 17H5" }],
    ["path", { d: "M19 7h-9" }],
    ["circle", { cx: "17", cy: "17", r: "3" }],
    ["circle", { cx: "7", cy: "7", r: "3" }],
  ],
  CircleCheck: [
    ["circle", { cx: "12", cy: "12", r: "10" }],
    ["path", { d: "m9 12 2 2 4-4" }],
  ],
  ClipboardList: [
    ["rect", { width: "8", height: "4", x: "8", y: "2", rx: "1", ry: "1" }],
    [
      "path",
      {
        d: "M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2",
      },
    ],
    ["path", { d: "M12 11h4" }],
    ["path", { d: "M12 16h4" }],
    ["path", { d: "M8 11h.01" }],
    ["path", { d: "M8 16h.01" }],
  ],
};
function icon(k) {
  return (
    '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' +
    icons[k]
      .map(
        ([tag, a]) =>
          "<" +
          tag +
          " " +
          Object.entries(a)
            .map(([k, v]) => k + '="' + v + '"')
            .join(" ") +
          "/>",
      )
      .join("") +
    "</svg>"
  );
}
let mobile = 0,
  focusTicket = 0;
const countState = (n) => orders.filter((o) => o.state === n).length;
let page = 0,
  filter = 0,
  query = "",
  timer,
  activity = [],
  scrolls = [0, 0];
const el = (id) => document.getElementById(id),
  btn = (s, a, c = "") =>
    '<button type=button class="' +
    c +
    '" onclick="' +
    a +
    '">' +
    s +
    "</button>",
  flag = (s, c = "") => '<span class="flag ' + c + '">' + s + "</span>",
  esc = (x) =>
    String(x)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll('"', "&quot;");
function message(t) {
  toast.textContent = t;
  clearTimeout(timer);
  timer = setTimeout(() => (toast.textContent = ""), 3000);
}
function change(p) {
  page = p;
  query = "";
  filter = 0;
  render();
  scrollTo(0, 0);
}
function progress(q, i) {
  scrolls[i] = q.scrollTop;
  let a = [...q.querySelectorAll(".ticket")],
    bounds = q.getBoundingClientRect(),
    visible = a.filter(
      (t) =>
        t.getBoundingClientRect().bottom > bounds.top + 4 &&
        t.getBoundingClientRect().top < bounds.bottom - 4,
    );
  if (!visible.length) return;
  el("progress" + i).textContent =
    a.indexOf(visible[0]) +
    1 +
    "–" +
    (a.indexOf(visible.at(-1)) + 1) +
    " of " +
    a.length +
    (q.scrollHeight - q.scrollTop > q.clientHeight + 3 ? " · Scroll ↓" : "");
}
function sync() {
  document.querySelectorAll(".queue").forEach((q, i) => {
    if (q.clientHeight) progress(q, i);
  });
}
window.addEventListener("resize", sync);
function render() {
  bar.innerHTML =
    "<div class=wrap><div class=brand><i>" +
    icon("Utensils") +
    "</i>FusionConnect <small>Kitchen</small></div><nav>" +
    btn(
      icon("ReceiptText") + "Incoming orders",
      "change(0)",
      page ? "" : "active",
    ) +
    btn(icon("Package") + "Inventory", "change(1)", page ? "active" : "") +
    "</nav>" +
    btn(icon("LogOut") + "Log out", "logout()") +
    "</div>";
  screenView.innerHTML = page ? inventory() : board();
  document.querySelectorAll(".queue").forEach((q, i) => {
    if (q.clientHeight) {
      q.scrollTop = scrolls[i];
      q.onscroll = () => progress(q, i);
    }
  });
  let t = el("ticket" + focusTicket);
  if (t && t.offsetHeight) {
    let q = t.closest(".queue");
    q.scrollTop +=
      t.getBoundingClientRect().top - q.getBoundingClientRect().top;
    t.classList.add("flash");
    setTimeout(() => t.classList.remove("flash"), 1800);
  }
  focusTicket = 0;
  sync();
}
function board() {
  return (
    "<div class=top><div><h1>Incoming orders</h1><p>Earliest due first · Default target 20 min</p></div><div class=actions>" +
    btn(
      icon("CircleCheck") +
        "Ready (" +
        orders.filter((o) => o.state === 2).length +
        ")",
      "readyList()",
    ) +
    "</div></div><div class=mobileTabs>" +
    [0, 1]
      .map((i) =>
        btn(
          (i ? "Preparing" : "Received") + " (" + countState(i) + ")",
          "mobile=" + i + ";render()",
          mobile === i ? "main" : "",
        ),
      )
      .join("") +
    "</div><div class=board>" +
    lane(0) +
    lane(1) +
    "</div>"
  );
}
function lane(s) {
  let group = orders
    .filter((o) => o.state === s)
    .sort((a, b) => a.deadline.localeCompare(b.deadline) || a.id - b.id);
  return (
    '<section class="lane ' +
    (s ? "working " : "") +
    (mobile === s ? "" : "hiddenMobile") +
    '"><h2><i class=dot></i>' +
    (s ? "Preparing" : "Received") +
    ' <span class="count ' +
    (s ? "" : "amber") +
    '">' +
    group.length +
    "</span><span class=progress id=progress" +
    s +
    '></span></h2><div class=queue tabindex=0 aria-label="' +
    (s ? "Preparing" : "Received") +
    ' orders">' +
    (group.length
      ? group
          .map(
            (o) =>
              "<div class=ticket id=ticket" +
              o.id +
              "><div class=head><div class=flex><b>#" +
              o.id +
              "</b>" +
              flag(o.kind, o.kind === "Takeaway" ? "amber" : "") +
              "</div><div class=times><small>In " +
              o.time +
              "</small><small>" +
              icon("Clock") +
              "<strong>Due " +
              o.due +
              "</strong></small></div></div><div class=body><div>" +
              lines(o) +
              "</div>" +
              btn(
                s
                  ? icon("Check") + "Mark ready"
                  : "Start prep" + icon("ArrowRight"),
                "advance(" + o.id + "," + s + ")",
                s ? "" : "main",
              ) +
              (o.note ? "<div class=note>" + o.note + "</div>" : "") +
              "</div></div>",
          )
          .join("")
      : "<div class=empty>" +
        (s ? "Start an order to see it here." : "No orders waiting.") +
        "</div>") +
    "</div></section>"
  );
}

function lines(o) {
  return o.lines
    .map(
      (l) =>
        "<div class=food><b>" +
        l.qty +
        "×</b>" +
        esc(l.name) +
        (l.custom ? " · " + esc(l.custom) : "") +
        "</div>",
    )
    .join("");
}
function advance(id, state) {
  if (!state) {
    focusTicket = id;
    if (countState(0) === 1) mobile = 1;
  }
  saveAction("advance", { id, expected: state ? "preparing" : "received" });
}
function popup(title, body, submit, fn) {
  modal.innerHTML =
    "<form><h2>" +
    title +
    "</h2>" +
    body +
    "<p role=alert class=error></p><div class=row>" +
    btn(submit ? "Cancel" : "Close", "modal.close()") +
    (submit ? "<button class=main>" + submit + "</button>" : "") +
    "</div></form>";
  modal.querySelector("form").onsubmit = (e) => {
    e.preventDefault();
    if (!fn) return;
    const result = fn(Object.fromEntries(new FormData(e.target)));
    if (result === true) return;
    if (result) {
      modal.querySelector(".error").textContent = result;
      return;
    }
    modal.close();
    render();
  };
  if (!modal.open) modal.showModal();
}

function readyList() {
  let r = orders.filter((o) => o.state === 2);
  popup(
    "Ready today",
    r.length
      ? r
          .map(
            (o) =>
              "<div class=readyline><b>#" +
              o.id +
              " · " +
              o.kind +
              "</b>" +
              lines(o) +
              "</div>",
          )
          .join("")
      : "<p>No orders ready yet.</p>",
  );
}
function inventory() {
  return (
    "<div class=top><div><h1>Ingredient inventory</h1><p>Stock changes when orders are confirmed or supplies arrive.</p></div>" +
    btn(icon("ClipboardList") + "Stock history", "historyView()") +
    "</div><div class=tools><div class=actions>" +
    ["All ingredients", "Low stock", "Out of stock"]
      .map((t, i) =>
        btn(t, "filter=" + i + ";render()", filter === i ? "selected" : ""),
      )
      .join("") +
    '</div><input type=search placeholder="Search ingredients" aria-label="Search ingredients" value="' +
    esc(query) +
    '" oninput="query=this.value;showRows()"></div><div class=box><div class="record labels"><span>Ingredient</span><span>On hand</span><span>Minimum</span><span>Status</span></div><div id=rows>' +
    records() +
    "</div></div><div class=notice><b>Sold out automatically</b> · " +
    (out.map(esc).join(", ") || "All recipes have enough stock.") +
    "</div>"
  );
}
function showRows() {
  el("rows").innerHTML = records();
}
function records() {
  return (
    stock
      .map(([name, u, n, min], i) => {
        if (
          !name.toLowerCase().includes(query.trim().toLowerCase()) ||
          (filter === 1 && (!n || n > min)) ||
          (filter === 2 && n)
        )
          return "";
        return (
          "<div class=record><b>" +
          name +
          '</b><span class=amount data-title="On hand">' +
          n +
          " " +
          u +
          '</span><span class=amount data-title="Minimum">' +
          min +
          " " +
          u +
          "</span><div class=flagbox>" +
          flag(
            n === 0 ? "Out of stock" : n <= min ? "Low stock" : "In stock",
            n === 0 ? "red" : n <= min ? "amber" : "",
          ) +
          "</div>" +
          btn("Adjust", "adjust(" + i + ")") +
          "</div>"
        );
      })
      .join("") || "<p class=empty>No matching ingredients.</p>"
  );
}

function adjust(i) {
  const [name, u, n, min, id] = stock[i];
  popup(
    "Adjust " + name,
    "<p>On hand: " +
      n +
      " " +
      u +
      "</p><label>Reason<select name=reason><option>Physical count</option><option>Wastage</option><option>Spoilage</option></select></label><label>New remaining quantity (" +
      u +
      ')<input type=number required name=qty step="' +
      (u === "pcs" ? 1 : 0.001) +
      '" min=0 max=99999999 value=' +
      n +
      "></label>",
    "Save adjustment",
    (f) => {
      saveAction("adjust", { ...f, id, expected: n });
      return true;
    },
  );
}
function historyView() {
  popup(
    "Recent stock movements",
    activity.map((a) => "<div class=readyline>" + esc(a) + "</div>").join("") ||
      "No recent changes.",
  );
}
let orders = [],
  stock = [],
  out = [];
function feedback(text) {
  message(text);
}
function updateScreen(data) {
  stock = data.ingredients.map((a) => [
    esc(a.name),
    esc(a.unit),
    +a.qty,
    +a.minimum,
    a.id,
  ]);
  activity = data.activity;
  out = data.out;
  orders = data.orders.map((o) => ({
    ...o,
    state: ["received", "preparing", "ready"].indexOf(o.status),
    kind:
      o.kind === "dine_in"
        ? o.label
          ? "Table " + esc(o.label)
          : "Dine-in"
        : o.kind === "pre_order"
          ? "Pre-order"
          : "Takeaway",
    time: o.stamp.slice(11, 16),
    deadline: o.due,
    due:
      (o.due.slice(0, 10) === data.today ? "" : o.due.slice(5, 10) + " ") +
      o.due.slice(11, 16),
    note: esc(o.note || ""),
  }));
  render();
}
