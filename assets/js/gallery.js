(() => {
    "use strict";

    const dialog = document.querySelector("#gallery-lightbox");
    const imageLinks = Array.from(document.querySelectorAll("[data-gallery-item]"));
    if (!(dialog instanceof HTMLDialogElement) || imageLinks.length === 0) {
        return;
    }

    const image = dialog.querySelector(".gallery-lightbox__image");
    const caption = dialog.querySelector(".gallery-lightbox__caption");
    const count = dialog.querySelector(".gallery-lightbox__count");
    const closeButton = dialog.querySelector(".gallery-lightbox__close");
    const previousButton = dialog.querySelector(".gallery-lightbox__previous");
    const nextButton = dialog.querySelector(".gallery-lightbox__next");
    if (
        !(image instanceof HTMLImageElement)
        || !(caption instanceof HTMLElement)
        || !(count instanceof HTMLElement)
        || !(closeButton instanceof HTMLButtonElement)
        || !(previousButton instanceof HTMLButtonElement)
        || !(nextButton instanceof HTMLButtonElement)
    ) {
        return;
    }

    let activeIndex = 0;
    let activeLink = null;

    const displayImage = (index) => {
        activeIndex = (index + imageLinks.length) % imageLinks.length;
        const link = imageLinks[activeIndex];
        const thumbnail = link.querySelector("img");
        image.src = link.href;
        image.alt = link.dataset.galleryAlt || thumbnail?.alt || "";
        caption.textContent = link.dataset.galleryCaption || image.alt;
        count.textContent = `${activeIndex + 1} of ${imageLinks.length}`;
    };

    imageLinks.forEach((link, index) => {
        link.addEventListener("click", (event) => {
            event.preventDefault();
            activeLink = link;
            displayImage(index);
            dialog.showModal();
            closeButton.focus();
        });
    });

    closeButton.addEventListener("click", () => dialog.close());
    previousButton.addEventListener("click", () => displayImage(activeIndex - 1));
    nextButton.addEventListener("click", () => displayImage(activeIndex + 1));

    dialog.addEventListener("click", (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    dialog.addEventListener("close", () => {
        if (activeLink instanceof HTMLElement) {
            activeLink.focus();
        }
        image.removeAttribute("src");
    });

    dialog.addEventListener("keydown", (event) => {
        if (event.key === "ArrowLeft") {
            event.preventDefault();
            displayImage(activeIndex - 1);
        } else if (event.key === "ArrowRight") {
            event.preventDefault();
            displayImage(activeIndex + 1);
        }
    });
})();
