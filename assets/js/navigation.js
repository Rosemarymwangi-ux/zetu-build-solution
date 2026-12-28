(() => {
    "use strict";

    const header = document.querySelector(".site-header");
    const menuToggle = document.querySelector(".site-menu-toggle");
    const navigationPanel = document.querySelector("#primary-navigation");

    if (!header || !menuToggle || !navigationPanel) {
        return;
    }

    document.documentElement.classList.add("has-js");

    const mobileBreakpoint = window.matchMedia("(max-width: 1024px)");

    const setMenuOpen = (isOpen) => {
        header.classList.toggle("is-menu-open", isOpen);
        menuToggle.setAttribute("aria-expanded", String(isOpen));
        menuToggle.setAttribute("aria-label", isOpen ? "Close navigation menu" : "Open navigation menu");
    };

    menuToggle.addEventListener("click", () => {
        setMenuOpen(menuToggle.getAttribute("aria-expanded") !== "true");
    });

    navigationPanel.addEventListener("click", (event) => {
        if (event.target instanceof Element && event.target.closest("a")) {
            setMenuOpen(false);
        }
    });

    header.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && header.classList.contains("is-menu-open")) {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });

    const handleBreakpointChange = (event) => {
        if (!event.matches) {
            setMenuOpen(false);
        }
    };

    if (typeof mobileBreakpoint.addEventListener === "function") {
        mobileBreakpoint.addEventListener("change", handleBreakpointChange);
    } else {
        mobileBreakpoint.addListener(handleBreakpointChange);
    }
})();