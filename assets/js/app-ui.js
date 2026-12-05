(() => {
  const gap = 10;
  const edgePadding = 8;

  const globalTooltip = document.createElement("div");
  globalTooltip.className = "app-tooltip";
  globalTooltip.setAttribute("role", "tooltip");
  globalTooltip.dataset.open = "false";
  document.body.append(globalTooltip);

  let activeTarget = null;
  let activeSidebarTooltip = null;
  let activeSidebarAnchor = null;

  function clamp(value, min, max) {
    if (max < min) return min;
    return Math.min(Math.max(value, min), max);
  }

  function positionFloatingBox(box, anchorRect, preferredPlacement = "top") {
    const boxRect = box.getBoundingClientRect();
    const vw = window.innerWidth;
    const vh = window.innerHeight;

    const placements = {
      top: () => ({
        left: anchorRect.left + anchorRect.width / 2 - boxRect.width / 2,
        top: anchorRect.top - boxRect.height - gap,
        offsetX: 0,
        offsetY: 4,
      }),
      bottom: () => ({
        left: anchorRect.left + anchorRect.width / 2 - boxRect.width / 2,
        top: anchorRect.bottom + gap,
        offsetX: 0,
        offsetY: -4,
      }),
      right: () => ({
        left: anchorRect.right + gap,
        top: anchorRect.top + anchorRect.height / 2 - boxRect.height / 2,
        offsetX: -4,
        offsetY: 0,
      }),
      left: () => ({
        left: anchorRect.left - boxRect.width - gap,
        top: anchorRect.top + anchorRect.height / 2 - boxRect.height / 2,
        offsetX: 4,
        offsetY: 0,
      }),
    };

    let placement = preferredPlacement;
    let coords = (placements[placement] || placements.top)();

    if (placement === "top" && coords.top < edgePadding) {
      placement = "bottom";
      coords = placements.bottom();
    } else if (
      placement === "bottom" &&
      coords.top + boxRect.height > vh - edgePadding
    ) {
      placement = "top";
      coords = placements.top();
    } else if (
      placement === "right" &&
      coords.left + boxRect.width > vw - edgePadding
    ) {
      placement = "left";
      coords = placements.left();
    } else if (placement === "left" && coords.left < edgePadding) {
      placement = "right";
      coords = placements.right();
    }

    const finalLeft = clamp(
      coords.left,
      edgePadding,
      vw - boxRect.width - edgePadding,
    );
    const finalTop = clamp(
      coords.top,
      edgePadding,
      vh - boxRect.height - edgePadding,
    );

    box.dataset.open = "true";
    box.style.left = `${Math.round(finalLeft)}px`;
    box.style.top = `${Math.round(finalTop)}px`;
    box.style.transform = "translate(0, 0)";
    return { coords, offsetX: coords.offsetX, offsetY: coords.offsetY };
  }

  function hideGlobalTooltip() {
    activeTarget = null;
    globalTooltip.dataset.open = "false";
    globalTooltip.style.transform = "translateY(4px)";
  }

  function showGlobalTooltip(target) {
    const text = (target.dataset.tooltip || "").trim();
    if (!text) return;

    activeTarget = target;
    globalTooltip.textContent = text;
    globalTooltip.style.transform = "translateY(4px)";
    globalTooltip.dataset.open = "false";

    const rect = target.getBoundingClientRect();
    if (rect.width === 0 && rect.height === 0) return;

    const placement = target.dataset.tooltipPlacement || "top";
    requestAnimationFrame(() => {
      if (activeTarget !== target) return;
      positionFloatingBox(globalTooltip, rect, placement);
    });
  }

  function hideSidebarTooltip() {
    if (!activeSidebarTooltip) return;
    activeSidebarTooltip.style.opacity = "0";
    activeSidebarTooltip.style.visibility = "hidden";
    activeSidebarTooltip = null;
    activeSidebarAnchor = null;
  }

  function syncSidebarTooltip(anchor) {
    const sidebar = document.getElementById("sidebar");
    const isDesktop = window.matchMedia("(min-width: 64rem)").matches;
    if (!sidebar || !isDesktop) {
      hideSidebarTooltip();
      return;
    }

    if (anchor.id === "sidebar-brand-toggle") {
      const tip = anchor.querySelector(".sidebar-brand-tooltip");
      if (!tip) return;
      activeSidebarAnchor = anchor;
      activeSidebarTooltip = tip;
      tip.style.opacity = "1";
      tip.style.visibility = "visible";
      requestAnimationFrame(() => {
        if (activeSidebarAnchor !== anchor || activeSidebarTooltip !== tip)
          return;
        positionFloatingBox(tip, anchor.getBoundingClientRect(), "bottom");
      });
      return;
    }

    if (
      anchor.classList.contains("sidebar-link") &&
      sidebar.dataset.collapsed === "true"
    ) {
      const tip = anchor.querySelector(".sidebar-tooltip");
      if (!tip) return;
      activeSidebarAnchor = anchor;
      activeSidebarTooltip = tip;
      tip.style.opacity = "1";
      tip.style.visibility = "visible";
      requestAnimationFrame(() => {
        if (activeSidebarAnchor !== anchor || activeSidebarTooltip !== tip)
          return;
        positionFloatingBox(tip, anchor.getBoundingClientRect(), "right");
      });
    }
  }

  document.addEventListener("pointerover", (event) => {
    const sidebarAnchor = event.target.closest(
      ".sidebar-link, #sidebar-brand-toggle",
    );
    if (sidebarAnchor) {
      syncSidebarTooltip(sidebarAnchor);
    }

    const target = event.target.closest("[data-tooltip]");
    if (target && target !== activeTarget) {
      showGlobalTooltip(target);
    }
  });

  document.addEventListener("pointerout", (event) => {
    if (
      activeSidebarAnchor &&
      !activeSidebarAnchor.contains(event.relatedTarget)
    ) {
      hideSidebarTooltip();
    }
    if (activeTarget && !activeTarget.contains(event.relatedTarget)) {
      hideGlobalTooltip();
    }
  });

  document.addEventListener(
    "focusin",
    (event) => {
      const sidebarAnchor = event.target.closest(
        ".sidebar-link, #sidebar-brand-toggle",
      );
      if (sidebarAnchor) {
        syncSidebarTooltip(sidebarAnchor);
      }

      const target = event.target.closest("[data-tooltip]");
      if (target) {
        showGlobalTooltip(target);
      }
    },
    true,
  );

  document.addEventListener(
    "focusout",
    (event) => {
      if (
        activeSidebarAnchor &&
        !activeSidebarAnchor.contains(event.relatedTarget)
      ) {
        hideSidebarTooltip();
      }
      if (activeTarget && !activeTarget.contains(event.relatedTarget)) {
        hideGlobalTooltip();
      }
    },
    true,
  );

  document.addEventListener("pointerdown", () => {
    hideGlobalTooltip();
    hideSidebarTooltip();
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      hideGlobalTooltip();
      hideSidebarTooltip();
    }
  });

  window.addEventListener(
    "scroll",
    () => {
      if (activeTarget) {
        positionFloatingBox(
          globalTooltip,
          activeTarget.getBoundingClientRect(),
          activeTarget.dataset.tooltipPlacement || "top",
        );
      }
      if (activeSidebarAnchor && activeSidebarTooltip) {
        positionFloatingBox(
          activeSidebarTooltip,
          activeSidebarAnchor.getBoundingClientRect(),
          activeSidebarAnchor.id === "sidebar-brand-toggle"
            ? "bottom"
            : "right",
        );
      }
    },
    true,
  );

  window.appUi = {
    hideTooltip: () => {
      hideGlobalTooltip();
      hideSidebarTooltip();
    },
  };
})();
