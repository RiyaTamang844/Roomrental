function handleContactPopup(params) {
        const contactContainer = document.querySelector(".contact-container");
        const contactCloseBtn = document.querySelector("#closeContact");
        const contactViewBtn = document.querySelectorAll(".view-btn");
        if (!contactContainer) return;

        contactViewBtn.forEach((el) => {
                el.addEventListener("click", (e) => {
                        contactContainer.classList.remove("hidden");
                });
        });
        contactCloseBtn.addEventListener("click", () => {
                contactContainer.classList.add("hidden");
        });

}
handleContactPopup();
