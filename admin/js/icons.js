// Local icon paths. See the licence in vendor.

const icons = {

    store:
        '<path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5"/>' +
        '<path d="M17.774 10.31a1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.451 0 1.12 ' +
        "1.12 0 0 0-1.548 0 2.5 2.5 0 0 1-3.452 0 1.12 1.12 0 0 0-1.549 0 2.5 2.5 " +
        "0 0 1-3.77-3.248l2.889-4.184A2 2 0 0 1 7 2h10a2 2 0 0 1 1.653.873l2.895 " +
        '4.192a2.5 2.5 0 0 1-3.774 3.244"/>' +
        '<path d="M4 10.95V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.05"/>',

    "calendar-days":
        '<path d="M8 2v3"/>' +
        '<path d="M16 2v3"/>' +
        '<rect x="3" y="3" width="18" height="18" rx="2"/>' +
        '<path d="M3 9h18"/>' +
        '<path d="M8 13h.01"/>' +
        '<path d="M12 13h.01"/>' +
        '<path d="M16 13h.01"/>' +
        '<path d="M8 17h.01"/>' +
        '<path d="M12 17h.01"/>' +
        '<path d="M16 17h.01"/>',

    "layout-dashboard":
        '<rect width="7" height="9" x="3" y="3" rx="1"/>' +
        '<rect width="7" height="5" x="14" y="3" rx="1"/>' +
        '<rect width="7" height="9" x="14" y="12" rx="1"/>' +
        '<rect width="7" height="5" x="3" y="16" rx="1"/>',

    "shopping-bag":
        '<path d="M16 10a4 4 0 0 1-8 0"/>' +
        '<path d="M3.103 6.034h17.794"/>' +
        '<path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 ' +
        '2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/>',

    utensils:
        '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/>' +
        '<path d="M7 2v20"/>' +
        '<path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2zm0 0v7"/>',

    users:
        '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>' +
        '<path d="M16 3.128a4 4 0 0 1 0 7.744"/>' +
        '<path d="M22 21v-2a4 4 0 0 0-3-3.87"/>' +
        '<circle cx="9" cy="7" r="4"/>',

    "chart-no-axes-combined":
        '<path d="M12 16v5"/>' +
        '<path d="M16 14.639V21"/>' +
        '<path d="M20 10.656V21"/>' +
        '<path d="m22 3-8.646 8.646a.5.5 0 0 1-.708 0L9.354 8.354a.5.5 0 0 0-.707 ' +
        '0L2 15"/>' +
        '<path d="M4 18.463V21"/>' +
        '<path d="M8 14.656V21"/>',

    "file-text":
        '<path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 ' +
        '1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/>' +
        '<path d="M14 2v5a1 1 0 0 0 1 1h5"/>' +
        '<path d="M10 9H8"/>' +
        '<path d="M16 13H8"/>' +
        '<path d="M16 17H8"/>',

    printer:
        '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 ' +
        '0 1-2 2h-2"/>' +
        '<path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/>' +
        '<rect x="6" y="14" width="12" height="8" rx="1"/>',

    plus: '<path d="M5 12h14"/>' + '<path d="M12 5v14"/>',

    wallet:
        '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 ' +
        '0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>' +
        '<path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',

    receipt:
        '<path d="M12 17V7"/>' +
        '<path d="M16 8h-6a2 2 0 0 0 0 4h4a2 2 0 0 1 0 4H8"/>' +
        '<path d="M4 3a1 1 0 0 1 1-1 1.3 1.3 0 0 1 .7.2l.933.6a1.3 1.3 0 0 0 1.4 ' +
        "0l.934-.6a1.3 1.3 0 0 1 1.4 0l.933.6a1.3 1.3 0 0 0 1.4 0l.933-.6a1.3 1.3 " +
        "0 0 1 1.4 0l.934.6a1.3 1.3 0 0 0 1.4 0l.933-.6A1.3 1.3 0 0 1 19 2a1 1 0 0 " +
        "1 1 1v18a1 1 0 0 1-1 1 1.3 1.3 0 0 1-.7-.2l-.933-.6a1.3 1.3 0 0 0-1.4 " +
        "0l-.934.6a1.3 1.3 0 0 1-1.4 0l-.933-.6a1.3 1.3 0 0 0-1.4 0l-.933.6a1.3 " +
        "1.3 0 0 1-1.4 0l-.934-.6a1.3 1.3 0 0 0-1.4 0l-.933.6a1.3 1.3 0 0 1-.7.2 1 " +
        '1 0 0 1-1-1z"/>',

    "arrow-up-right": '<path d="M7 7h10v10"/>' + '<path d="M7 17 17 7"/>',

    x: '<path d="M18 6 6 18"/>' + '<path d="m6 6 12 12"/>',

    "chevron-left": '<path d="m15 18-6-6 6-6"/>',

    "chevron-right": '<path d="m9 18 6-6-6-6"/>',

    package:
        '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 ' +
        '0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/>' +
        '<path d="M12 22V12"/>' +
        '<polyline points="3.29 7 12 12 20.71 7"/>' +
        '<path d="m7.5 4.27 9 5.15"/>',

    history:
        '<path d="M17 13.5v1.7l1 .625"/>' +
        '<path d="M3 12h5.341"/>' +
        '<path d="M3 19h5.462"/>' +
        '<path d="M3 5h18"/>' +
        '<circle cx="17" cy="15" r="5"/>',

    "triangle-alert":
        '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 ' +
        '0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/>' +
        '<path d="M12 22V12"/>' +
        '<polyline points="3.29 7 12 12 20.71 7"/>' +
        '<path d="m7.5 4.27 9 5.15"/>',

    list:
        '<path d="M3 5h.01"/>' +
        '<path d="M3 12h.01"/>' +
        '<path d="M3 19h.01"/>' +
        '<path d="M8 5h13"/>' +
        '<path d="M8 12h13"/>' +
        '<path d="M8 19h13"/>',

    check: '<path d="M20 6 9 17l-5-5"/>',

    clock: '<circle cx="12" cy="12" r="10"/>' + '<path d="M12 6v6l4 2"/>',
};

// Draw the selected icon with the same line width and colour.
const icon = (name) => `
    <svg
        class="icon"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        ${icons[name]}
    </svg>
`;
