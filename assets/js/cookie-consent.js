(() => {
    "use strict";

    const banner = document.querySelector("#cookie-consent-panel");
    const preferencesLinks = document.querySelectorAll("[data-cookie-preferences]");
    if (!(banner instanceof HTMLElement) || preferencesLinks.length === 0) {
        return;
    }

    preferencesLinks.forEach((link) => {
        link.addEventListener("click", (event) => {
            event.preventDefault();
            banner.hidden = false;
            const customize = banner.querySelector("[data-cookie-customize]");
            if (customize instanceof HTMLDetailsElement) {
                customize.open = true;
                customize.querySelector("summary")?.focus();
            } else {
                banner.querySelector("button")?.focus();
            }
            banner.scrollIntoView({ block: "nearest", behavior: "smooth" });
        });
    });
})();
