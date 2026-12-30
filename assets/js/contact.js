(() => {
    "use strict";

    const map = document.querySelector("[data-map-embed]");
    const loadButton = map?.querySelector("[data-load-map]");
    if (!(map instanceof HTMLElement) || !(loadButton instanceof HTMLButtonElement)) {
        return;
    }

    loadButton.addEventListener("click", () => {
        let mapUrl;
        try {
            mapUrl = new URL(map.dataset.mapUrl ?? "");
        } catch {
            return;
        }

        if (mapUrl.origin !== "https://www.google.com" || mapUrl.pathname !== "/maps") {
            return;
        }

        const frame = document.createElement("iframe");
        frame.src = mapUrl.toString();
        frame.title = "Map of Gatundu, Kiambu County, Kenya";
        frame.loading = "lazy";
        frame.referrerPolicy = "no-referrer-when-downgrade";
        frame.allowFullscreen = true;
        map.classList.add("has-map");
        map.replaceChildren(frame);
    });
})();
