// Open the selected section once the page has loaded.

window.onresize = () => {
    if (!page && !modal.open) {
        render();
    }
};

render();

restoreMenu();

// Refresh saved data when the browser restores an older page.
window.addEventListener("pageshow", (event) => {
    if (event.persisted) {
        location.reload();
    }
});
