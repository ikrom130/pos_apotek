(() => {
  const sidebar = document.getElementById("sidebar");
  const overlay = document.getElementById("sidebar-overlay");
  const brandLink = document.getElementById("sidebar-brand-toggle");
  const collapseButton = document.getElementById("sidebar-collapse-toggle");
  const mobileClose = document.getElementById("sidebar-mobile-close");
  const buttons = [
    document.getElementById("sidebar-toggle"),
    collapseButton,
    mobileClose,
  ].filter(Boolean);

  if (
    !sidebar ||
    !overlay ||
    !brandLink ||
    !collapseButton ||
    !mobileClose ||
    !buttons.length
  ) {
    return;
  }

  const mobile = window.matchMedia("(max-width: 1023px)");
  const labels = sidebar.querySelectorAll("[data-sidebar-label]");
  const links = sidebar.querySelectorAll(".sidebar-link");
  const brand = document.getElementById("sidebar-brand");
  const brandPlus = document.getElementById("brand-plus");
  const brandMenu = document.getElementById("brand-menu");
  const brandTooltip = document.getElementById("brand-tooltip");
  const storageKey = "pos-apotek-sidebar-collapsed";

  function readCollapsed() {
    try {
      return localStorage.getItem(storageKey) === "true";
    } catch {
      return false;
    }
  }

  function writeCollapsed(collapsed) {
    try {
      localStorage.setItem(storageKey, String(collapsed));
    } catch {
      // Abaikan jika localStorage tidak tersedia
    }
  }

  function updateBrand() {
    const collapsed = sidebar.dataset.collapsed === "true" && !mobile.matches;
    const replaceIcon =
      collapsed &&
      (brandLink.matches(":hover") || document.activeElement === brandLink);

    brandPlus?.classList.toggle("hidden", replaceIcon);
    brandMenu?.classList.toggle("hidden", !replaceIcon);

    if (brandTooltip) {
      brandTooltip.textContent = collapsed ? "Buka sidebar" : "index";
    }

    brandLink.setAttribute(
      "aria-label",
      collapsed ? "Buka sidebar" : "Dashboard, index",
    );
  }

  function setOpen(open) {
    buttons.forEach((button) => {
      button.setAttribute("aria-expanded", String(open));
      button.setAttribute(
        "aria-label",
        button.id === "sidebar-mobile-close"
          ? "Tutup sidebar"
          : open
            ? "Ciutkan sidebar"
            : "Buka sidebar",
      );
    });

    if (mobile.matches) {
      sidebar.classList.toggle("-translate-x-full", !open);
      sidebar.classList.toggle("translate-x-0", open);
      overlay.classList.toggle("hidden", !open);
    } else {
      const collapsed = !open;
      sidebar.dataset.collapsed = String(collapsed);
      writeCollapsed(collapsed);
      sidebar.classList.toggle("lg:w-64", open);
      sidebar.classList.toggle("lg:w-20", collapsed);
      labels.forEach((label) => label.classList.toggle("lg:hidden", collapsed));
      links.forEach((link) =>
        link.classList.toggle("lg:justify-center", collapsed),
      );
      brand?.classList.toggle("lg:justify-center", collapsed);
      collapseButton.classList.toggle("lg:hidden", collapsed);
    }

    updateBrand();
  }

  brandLink.removeAttribute("title");
  brandLink.addEventListener("pointerenter", updateBrand);
  brandLink.addEventListener("pointerleave", updateBrand);
  brandLink.addEventListener("focus", updateBrand);
  brandLink.addEventListener("blur", updateBrand);
  brandLink.addEventListener("click", (event) => {
    if (!mobile.matches && sidebar.dataset.collapsed === "true") {
      event.preventDefault();
      setOpen(true);
    }
  });

  buttons.forEach((button) =>
    button.addEventListener("click", () => {
      const open = mobile.matches
        ? sidebar.classList.contains("-translate-x-full")
        : sidebar.dataset.collapsed === "true";
      setOpen(open);
    }),
  );

  overlay.addEventListener("click", () => setOpen(false));
  mobile.addEventListener("change", () => {
    setOpen(mobile.matches ? false : !readCollapsed());
  });

  setOpen(mobile.matches ? false : !readCollapsed());
})();
