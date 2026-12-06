(() => {
  const gap = 10;
  const edgePadding = 8;

  const globalTooltip = document.createElement("div");
  globalTooltip.className = "app-tooltip";
  globalTooltip.setAttribute("role", "tooltip");
  globalTooltip.dataset.open = "false";
  document.body.append(globalTooltip);

  let activeTarget = null;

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
      }),
      bottom: () => ({
        left: anchorRect.left + anchorRect.width / 2 - boxRect.width / 2,
        top: anchorRect.bottom + gap,
      }),
      right: () => ({
        left: anchorRect.right + gap,
        top: anchorRect.top + anchorRect.height / 2 - boxRect.height / 2,
      }),
      left: () => ({
        left: anchorRect.left - boxRect.width - gap,
        top: anchorRect.top + anchorRect.height / 2 - boxRect.height / 2,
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

  document.addEventListener("pointerover", (event) => {
    const target = event.target.closest("[data-tooltip]");
    if (target && target !== activeTarget) {
      showGlobalTooltip(target);
    }
  });

  document.addEventListener("pointerout", (event) => {
    if (activeTarget && !activeTarget.contains(event.relatedTarget)) {
      hideGlobalTooltip();
    }
  });

  document.addEventListener(
    "focusin",
    (event) => {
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
      if (activeTarget && !activeTarget.contains(event.relatedTarget)) {
        hideGlobalTooltip();
      }
    },
    true,
  );

  document.addEventListener("pointerdown", hideGlobalTooltip);

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      hideGlobalTooltip();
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
    },
    true,
  );
})();
