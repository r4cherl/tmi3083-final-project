// Poll only for changes. Keep open forms and queue scroll positions intact.
let lastRevision = "",
  working = false,
  reading = false,
  generation = 0;
const csrf = document.querySelector("meta[name=token]").content;
function logout() {
  document.querySelector("#signout").submit();
}
async function readLive(force = false) {
  if (
    (reading && !force) ||
    working ||
    modal.open ||
    (!force &&
      document.activeElement.matches(
        'input:not([type="search"]),select,textarea',
      ))
  )
    return;
  const start = generation;
  reading = true;
  try {
    const r = await fetch("api.php?version=" + (force ? "" : lastRevision), {
      cache: "no-store",
    });
    if (r.redirected || r.status === 403) {
      location.replace("login.php");
      return;
    }
    if (!r.ok) throw new Error();
    document.querySelector("#connection").textContent = "Live";
    if (r.status === 204) return;
    const data = await r.json();
    if (
      start !== generation ||
      modal.open ||
      working ||
      (!force &&
        document.activeElement.matches(
          'input:not([type="search"]),select,textarea',
        ))
    )
      return;
    const search = document.activeElement;
    const restore = search.matches('input[type="search"]');
    const caret = restore ? search.selectionStart : 0;
    updateScreen(data);
    if (restore) {
      const field = document.querySelector('input[type="search"]');
      field?.focus({ preventScroll: true });
      field?.setSelectionRange(caret, caret);
    }
    lastRevision = r.headers.get("X-Revision") || "";
  } catch (e) {
    console.error(e);
    document.querySelector("#connection").textContent = "Offline · Retrying";
  } finally {
    reading = false;
  }
}
async function saveAction(action, values, file) {
  if (working) return;
  working = true;
  generation++;
  const body = new FormData();
  body.append("csrf", csrf);
  body.append("action", action);
  body.append("values", JSON.stringify(values));
  if (file?.size) body.append("photo", file);
  try {
    const r = await fetch("api.php", { method: "POST", body });
    if (r.redirected || r.status === 403) {
      location.replace("login.php");
      return;
    }
    const result = await r.json();
    if (!result.ok) throw new Error(result.error || "Could not save.");
    modal.close();
    working = false;
    await readLive(true);
    feedback("Saved");
  } catch (e) {
    const msg =
      e instanceof SyntaxError
        ? "Server error. Refresh before retrying."
        : e.message;
    if (modal.open) modal.querySelector(".error").textContent = msg;
    else feedback(msg);
    lastRevision = "";
  } finally {
    working = false;
  }
}
function connect(ms) {
  readLive(true);
  setInterval(() => readLive(), ms);
  window.addEventListener("focus", () => readLive());
}
