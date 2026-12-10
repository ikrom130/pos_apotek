(() => {
  const page = document.getElementById("suppliers-page");
  if (!page) return;

  const list = document.getElementById("supplier-list");
  const status = document.getElementById("supplier-list-status");
  const searchForm = document.getElementById("supplier-search-form");
  const searchInput = document.getElementById("supplier-search");
  const searchClear = document.getElementById("supplier-search-clear");
  const activeFilter = document.getElementById("supplier-active-filter");
  const prevButton = document.getElementById("supplier-previous");
  const nextButton = document.getElementById("supplier-next");

  const detailDialog = document.getElementById("supplier-detail-dialog");
  const dialog = document.getElementById("supplier-dialog");
  const form = document.getElementById("supplier-form");
  const dialogTitle = document.getElementById("supplier-dialog-title");
  const dialogSubtitle = document.getElementById("supplier-dialog-subtitle");
  const idInput = document.getElementById("supplier-id");
  const nameInput = document.getElementById("supplier-name");
  const phoneInput = document.getElementById("supplier-phone");
  const emailInput = document.getElementById("supplier-email");
  const addressInput = document.getElementById("supplier-address");
  const formError = document.getElementById("supplier-form-error");
  const saveButton = document.getElementById("supplier-save");

  const confirmDialog = document.getElementById("supplier-confirm-dialog");
  const confirmTitle = document.getElementById("supplier-confirm-title");
  const confirmMessage = document.getElementById("supplier-confirm-message");
  const confirmSubmit = document.getElementById("supplier-confirm-submit");

  const limit = 20;
  let currentPage = 1;
  let totalRows = 0;
  let activeSearch = "";
  let activeStatus = activeFilter ? activeFilter.value : "1";
  let onConfirmCallback = null;

  function readCookie(name) {
    const item = document.cookie
      .split("; ")
      .find((part) => part.startsWith(`${name}=`));
    return item ? decodeURIComponent(item.slice(name.length + 1)) : "";
  }

  async function resolveCsrfToken() {
    const fromCookie = readCookie("csrf_token");
    if (fromCookie) return fromCookie;
    if (
      window.apiCsrfToken ||
      document.querySelector('meta[name="csrf-token"]')?.content
    ) {
      return (
        window.apiCsrfToken ||
        document.querySelector('meta[name="csrf-token"]')?.content ||
        ""
      );
    }
    if (typeof window.posAuth?.getCsrfToken === "function") {
      return await window.posAuth.getCsrfToken();
    }
    return "";
  }

  async function request(url, options = {}) {
    const method = (options.method || "GET").toUpperCase();
    const headers = { ...(options.headers || {}) };
    if (options.body) headers["Content-Type"] = "application/json";
    if (["POST", "PUT", "PATCH", "DELETE"].includes(method)) {
      const token = await resolveCsrfToken();
      if (token) headers["X-CSRF-Token"] = token;
    }

    const res = await fetch(url, {
      credentials: "same-origin",
      ...options,
      method,
      headers,
    });
    const data = await res.json().catch(() => null);
    if (!res.ok || data?.status === "error") {
      throw new Error(data?.message || `Gagal (${res.status})`);
    }
    return data;
  }

  function openDialog(el) {
    window.appUi?.hideTooltip?.();
    if (el && !el.open) el.showModal();
  }

  function closeDialog(el) {
    window.appUi?.hideTooltip?.();
    if (el && el.open) el.close();
  }

  function setError(msg = "") {
    if (!formError) return;
    formError.textContent = msg;
    formError.classList.toggle("hidden", !msg);
  }

  function makeBtn(label, action, cls) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.textContent = label;
    btn.dataset.action = action;
    btn.className = `inline-flex cursor-pointer items-center rounded-lg border px-2.5 py-1.5 text-xs font-semibold ${cls}`;
    return btn;
  }

  function makeSwitch(sup) {
    const active = Number(sup.is_active) === 1;
    const wrap = document.createElement("div");
    wrap.className = "inline-flex items-center justify-end gap-2.5";

    const badge = document.createElement("span");
    badge.textContent = active ? "Aktif" : "Nonaktif";
    badge.className = `text-xs font-semibold ${active ? "text-emerald-700" : "text-slate-500"}`;

    const sw = document.createElement("button");
    sw.type = "button";
    sw.setAttribute("role", "switch");
    sw.setAttribute("aria-checked", String(active));
    sw.dataset.action = "toggle";
    sw.dataset.id = sup.supplier_id;
    sw.dataset.name = sup.supplier_name;
    sw.dataset.active = active ? "1" : "0";
    sw.className = `relative inline-flex h-6 w-11 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors ${
      active ? "bg-emerald-600" : "bg-slate-200"
    }`;

    const thumb = document.createElement("span");
    thumb.className = `pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow-xs transition-transform ${
      active ? "translate-x-5" : "translate-x-0"
    }`;

    sw.append(thumb);
    wrap.append(badge, sw);
    return wrap;
  }

  function render(rows) {
    list.innerHTML = "";
    if (!rows.length) {
      list.innerHTML = `<tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada data supplier.</td></tr>`;
      return;
    }

    rows.forEach((sup) => {
      const tr = document.createElement("tr");
      tr.className = "hover:bg-slate-50/80";

      const tdName = document.createElement("td");
      tdName.className = "py-3.5 pl-6 pr-4";
      tdName.innerHTML = `<div class="font-semibold text-slate-900"></div><div class="mt-0.5 font-mono text-xs text-slate-500"></div>`;
      tdName.children[0].textContent = sup.supplier_name || "-";
      tdName.children[1].textContent = sup.supplier_id || "-";

      const tdPhone = document.createElement("td");
      tdPhone.className = "py-3.5 pr-4 text-slate-700";
      tdPhone.textContent = sup.supplier_phone || "-";

      const tdEmail = document.createElement("td");
      tdEmail.className = "py-3.5 pr-4 text-slate-600";
      tdEmail.textContent = sup.supplier_email || "-";

      const tdActions = document.createElement("td");
      tdActions.className = "py-3.5 pr-4";
      const actWrap = document.createElement("div");
      actWrap.className = "flex items-center gap-1.5";

      const detailBtn = makeBtn(
        "Detail",
        "detail",
        "border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100",
      );
      detailBtn.dataset.id = sup.supplier_id;

      const editBtn = makeBtn(
        "Ubah",
        "edit",
        "border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100",
      );
      editBtn.dataset.id = sup.supplier_id;

      actWrap.append(detailBtn, editBtn);
      tdActions.append(actWrap);

      const tdStatus = document.createElement("td");
      tdStatus.className = "py-3.5 pl-4 pr-6 text-right";
      tdStatus.append(makeSwitch(sup));

      tr.append(tdName, tdPhone, tdEmail, tdActions, tdStatus);
      list.append(tr);
    });
  }

  async function load(pageNum = 1) {
    currentPage = Math.max(1, pageNum);
    status.textContent = "Memuat data supplier...";

    const params = new URLSearchParams({
      page: String(currentPage),
      limit: String(limit),
    });
    if (activeSearch) params.set("search", activeSearch);
    if (activeStatus !== "") params.set("active", activeStatus);

    try {
      const res = await request(`api/suppliers/list.php?${params}`);
      const rows = res.data || [];
      totalRows = Number(res.pagination?.total ?? rows.length);
      currentPage = Number(res.pagination?.page ?? currentPage);

      render(rows);
      const totalPages = Math.max(1, Math.ceil(totalRows / limit));
      status.textContent =
        totalRows === 0
          ? "0 supplier"
          : `Halaman ${currentPage} dari ${totalPages} (Total ${totalRows})`;
      prevButton.disabled = currentPage <= 1;
      nextButton.disabled = currentPage >= totalPages || totalRows === 0;
    } catch (err) {
      list.innerHTML = `<tr><td colspan="5" class="px-6 py-10 text-center text-sm text-red-600"></td></tr>`;
      list.querySelector("td").textContent = err.message;
      status.textContent = "Gagal memuat data";
    }
  }

  document.getElementById("supplier-create")?.addEventListener("click", () => {
    idInput.value = "";
    dialogTitle.textContent = "Tambah supplier";
    dialogSubtitle.textContent = "Isi data pemasok.";
    saveButton.textContent = "Simpan";
    form.reset();
    setError();
    openDialog(dialog);
    nameInput?.focus();
  });

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    setError();
    const editingId = idInput.value.trim();
    const isEdit = editingId !== "";

    const payload = {
      supplier_name: nameInput.value.trim(),
      supplier_phone: phoneInput.value.trim(),
      supplier_email: emailInput.value.trim(),
      supplier_address: addressInput.value.trim(),
    };

    saveButton.disabled = true;
    try {
      const url = isEdit
        ? `api/suppliers/update.php?id=${encodeURIComponent(editingId)}`
        : "api/suppliers/create.php";
      await request(url, {
        method: isEdit ? "PUT" : "POST",
        body: JSON.stringify(payload),
      });
      closeDialog(dialog);
      await load(isEdit ? currentPage : 1);
    } catch (err) {
      setError(err.message);
    } finally {
      saveButton.disabled = false;
    }
  });

  list?.addEventListener("click", async (e) => {
    const target = e.target.closest("[data-action]");
    if (!target) return;

    const action = target.dataset.action;
    const id = target.dataset.id;

    if (action === "detail") {
      try {
        const res = await request(
          `api/suppliers/detail.php?id=${encodeURIComponent(id)}`,
        );
        const d = res.data || {};
        document.getElementById("supplier-detail-name").textContent =
          d.supplier_name || "-";
        document.getElementById("supplier-detail-id").textContent =
          d.supplier_id || "-";
        document.getElementById("supplier-detail-status").textContent =
          Number(d.is_active) === 1 ? "Aktif" : "Nonaktif";
        document.getElementById("supplier-detail-phone").textContent =
          d.supplier_phone || "-";
        document.getElementById("supplier-detail-email").textContent =
          d.supplier_email || "-";
        document.getElementById("supplier-detail-tax-id").textContent =
          d.supplier_tax_id || "-";
        document.getElementById("supplier-detail-address").textContent =
          d.supplier_address || "-";
        document.getElementById("supplier-detail-created").textContent =
          d.created_at || "-";
        document.getElementById("supplier-detail-updated").textContent =
          d.updated_at || "-";
        openDialog(detailDialog);
      } catch (err) {
        status.textContent = err.message;
      }
    } else if (action === "edit") {
      try {
        const res = await request(
          `api/suppliers/detail.php?id=${encodeURIComponent(id)}`,
        );
        const d = res.data || {};
        idInput.value = d.supplier_id || id;
        dialogTitle.textContent = "Ubah supplier";
        dialogSubtitle.textContent = "Perbarui data pemasok.";
        saveButton.textContent = "Perbarui";
        nameInput.value = d.supplier_name || "";
        phoneInput.value = d.supplier_phone || "";
        emailInput.value = d.supplier_email || "";
        addressInput.value = d.supplier_address || "";
        setError();
        openDialog(dialog);
        nameInput?.focus();
      } catch (err) {
        status.textContent = err.message;
      }
    } else if (action === "toggle") {
      const nextActive = target.dataset.active !== "1";
      confirmTitle.textContent = nextActive
        ? "Aktifkan supplier"
        : "Nonaktifkan supplier";
      confirmMessage.textContent = `Ubah status "${target.dataset.name || id}" menjadi ${
        nextActive ? "Aktif" : "Nonaktif"
      }?`;
      onConfirmCallback = async () => {
        try {
          await request(
            `api/suppliers/status.php?id=${encodeURIComponent(id)}`,
            {
              method: "PATCH",
              body: JSON.stringify({ is_active: nextActive }),
            },
          );
          await load(currentPage);
        } catch (err) {
          status.textContent = err.message;
        }
      };
      openDialog(confirmDialog);
    }
  });

  confirmSubmit?.addEventListener("click", async () => {
    const fn = onConfirmCallback;
    onConfirmCallback = null;
    closeDialog(confirmDialog);
    if (fn) await fn();
  });

  document
    .getElementById("supplier-confirm-cancel")
    ?.addEventListener("click", () => {
      onConfirmCallback = null;
      closeDialog(confirmDialog);
    });

  document
    .getElementById("supplier-cancel")
    ?.addEventListener("click", () => closeDialog(dialog));
  document
    .getElementById("supplier-dialog-close-icon")
    ?.addEventListener("click", () => closeDialog(dialog));
  document
    .getElementById("supplier-detail-close")
    ?.addEventListener("click", () => closeDialog(detailDialog));
  document
    .getElementById("supplier-detail-close-icon")
    ?.addEventListener("click", () => closeDialog(detailDialog));

  document
    .getElementById("supplier-detail-copy-id")
    ?.addEventListener("click", () => {
      const val = document
        .getElementById("supplier-detail-id")
        ?.textContent?.trim();
      if (val) navigator.clipboard?.writeText(val).catch(() => {});
    });

  searchForm?.addEventListener("submit", (e) => {
    e.preventDefault();
    activeSearch = searchInput.value.trim();
    activeStatus = activeFilter ? activeFilter.value : "";
    load(1);
  });

  searchInput?.addEventListener("input", () => {
    searchClear?.classList.toggle("hidden", !searchInput.value.trim());
    if (!searchInput.value.trim() && activeSearch) {
      activeSearch = "";
      load(1);
    }
  });

  searchClear?.addEventListener("click", () => {
    searchInput.value = "";
    searchClear.classList.add("hidden");
    activeSearch = "";
    load(1);
  });

  activeFilter?.addEventListener("change", () => {
    activeStatus = activeFilter.value;
    load(1);
  });

  prevButton?.addEventListener(
    "click",
    () => currentPage > 1 && load(currentPage - 1),
  );
  nextButton?.addEventListener("click", () => {
    const totalPages = Math.max(1, Math.ceil(totalRows / limit));
    if (currentPage < totalPages) load(currentPage + 1);
  });

  [detailDialog, dialog, confirmDialog].forEach((dlg) => {
    dlg?.addEventListener("click", (e) => {
      if (e.target === dlg) closeDialog(dlg);
    });
  });

  load(1);
})();
