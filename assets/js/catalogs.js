(() => {
  const page = document.getElementById("catalogs-page");
  if (!page) return;

  // Konfigurasi metadata per tipe master katalog sesuai skema database & endpoint
  const CATALOG_META = {
    categories: {
      queryType: "categories",
      singular: "kategori",
      plural: "kategori",
      idField: "category_id",
      nameField: "category_name",
      extraField: "description",
      hasSymbol: false,
      nameMaxLength: 100,
      nameLabel: "Nama kategori",
      namePlaceholder: "contoh: Analgesik",
      extraLabel: "Deskripsi",
      colName: "Nama Kategori & ID",
      colExtra: "Deskripsi",
      searchPlaceholder: "Cari nama kategori atau deskripsi...",
      createLabel: "Tambah kategori",
    },
    dosage_forms: {
      queryType: "dosage_forms",
      singular: "bentuk sediaan",
      plural: "bentuk sediaan",
      idField: "dosage_form_id",
      nameField: "form_name",
      extraField: "description",
      hasSymbol: false,
      nameMaxLength: 100,
      nameLabel: "Nama bentuk sediaan",
      namePlaceholder: "contoh: Tablet, Sirup, Salep",
      extraLabel: "Deskripsi",
      colName: "Bentuk Sediaan & ID",
      colExtra: "Deskripsi",
      searchPlaceholder: "Cari bentuk sediaan atau deskripsi...",
      createLabel: "Tambah bentuk sediaan",
    },
    units: {
      queryType: "units",
      singular: "satuan",
      plural: "satuan",
      idField: "unit_id",
      nameField: "unit_name",
      extraField: "unit_symbol",
      hasSymbol: true,
      nameMaxLength: 50,
      nameLabel: "Nama satuan",
      namePlaceholder: "contoh: tablet, botol, strip",
      extraLabel: "Simbol Satuan",
      colName: "Nama Satuan & ID",
      colExtra: "Simbol",
      searchPlaceholder: "Cari nama satuan atau simbol...",
      createLabel: "Tambah satuan",
    },
  };

  // DOM References
  const tabButtons = document.querySelectorAll(".catalog-tab-btn");
  const createBtn = document.getElementById("catalog-create");
  const createLabel = document.getElementById("catalog-create-label");
  const colName = document.getElementById("catalog-col-name");
  const colExtra = document.getElementById("catalog-col-extra");

  const list = document.getElementById("catalog-list");
  const status = document.getElementById("catalog-list-status");
  const searchForm = document.getElementById("catalog-search-form");
  const searchInput = document.getElementById("catalog-search");
  const searchClear = document.getElementById("catalog-search-clear");
  const activeFilter = document.getElementById("catalog-active-filter");
  const prevButton = document.getElementById("catalog-previous");
  const nextButton = document.getElementById("catalog-next");

  const detailDialog = document.getElementById("catalog-detail-dialog");
  const dialog = document.getElementById("catalog-dialog");
  const form = document.getElementById("catalog-form");
  const dialogTitle = document.getElementById("catalog-dialog-title");
  const dialogSubtitle = document.getElementById("catalog-dialog-subtitle");
  const idInput = document.getElementById("catalog-id");
  const nameLabel = document.getElementById("catalog-name-label");
  const nameInput = document.getElementById("catalog-name");
  const nameHint = document.getElementById("catalog-name-hint");
  const descGroup = document.getElementById("catalog-description-group");
  const descInput = document.getElementById("catalog-description");
  const symbolGroup = document.getElementById("catalog-symbol-group");
  const symbolInput = document.getElementById("catalog-symbol");
  const formError = document.getElementById("catalog-form-error");
  const saveButton = document.getElementById("catalog-save");

  const confirmDialog = document.getElementById("catalog-confirm-dialog");
  const confirmTitle = document.getElementById("catalog-confirm-title");
  const confirmMessage = document.getElementById("catalog-confirm-message");
  const confirmSubmit = document.getElementById("catalog-confirm-submit");

  // State
  const limit = 20;
  let activeCatalog = "categories";
  let currentPage = 1;
  let totalRows = 0;
  let activeSearch = "";
  let activeStatus = activeFilter ? activeFilter.value : "1";
  let onConfirmCallback = null;

  function getMeta() {
    return CATALOG_META[activeCatalog] || CATALOG_META.categories;
  }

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

  function syncTabUI() {
    const meta = getMeta();

    tabButtons.forEach((btn) => {
      const isSelected = btn.dataset.catalogTab === activeCatalog;
      btn.setAttribute("aria-selected", String(isSelected));
      btn.className = isSelected
        ? "catalog-tab-btn cursor-pointer border-b-2 border-emerald-600 py-3 text-sm font-semibold whitespace-nowrap text-emerald-700 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
        : "catalog-tab-btn cursor-pointer border-b-2 border-transparent py-3 text-sm font-medium whitespace-nowrap text-slate-500 transition-colors hover:border-slate-300 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600";
    });

    createLabel.textContent = meta.createLabel;
    searchInput.placeholder = meta.searchPlaceholder;
    colName.textContent = meta.colName;
    colExtra.textContent = meta.colExtra;

    // Penyesuaian field modal form sesuai tipe katalog
    nameLabel.textContent = meta.nameLabel;
    nameInput.maxLength = meta.nameMaxLength;
    nameInput.placeholder = meta.namePlaceholder;
    nameHint.textContent = `Wajib diisi dan harus unik (maksimal ${meta.nameMaxLength} karakter).`;

    descGroup.classList.toggle("hidden", meta.hasSymbol);
    symbolGroup.classList.toggle("hidden", !meta.hasSymbol);
  }

  function makeBtn(label, action, cls) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.textContent = label;
    btn.dataset.action = action;
    btn.className = `inline-flex cursor-pointer items-center rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition-colors ${cls}`;
    return btn;
  }

  function makeSwitch(row, idVal, nameVal) {
    const active = Number(row.is_active) === 1;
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
    sw.dataset.id = String(idVal);
    sw.dataset.name = nameVal;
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
    const meta = getMeta();
    list.innerHTML = "";

    if (!rows.length) {
      list.innerHTML = `<tr><td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada data ${meta.plural}.</td></tr>`;
      return;
    }

    rows.forEach((row) => {
      const idVal = row[meta.idField];
      const nameVal = row[meta.nameField] || "-";
      const extraVal = row[meta.extraField];

      const tr = document.createElement("tr");
      tr.className = "hover:bg-slate-50/80";

      // Kolom Nama & ID
      const tdName = document.createElement("td");
      tdName.className = "py-3.5 pl-6 pr-4";
      tdName.innerHTML = `<div class="font-semibold text-slate-900"></div><div class="mt-0.5 font-mono text-xs text-slate-500"></div>`;
      tdName.children[0].textContent = nameVal;
      tdName.children[1].textContent = `ID #${idVal}`;

      // Kolom Deskripsi atau Simbol Satuan
      const tdExtra = document.createElement("td");
      tdExtra.className = "py-3.5 pr-4 text-slate-600";
      if (meta.hasSymbol) {
        if (extraVal) {
          const pill = document.createElement("span");
          pill.className =
            "inline-flex items-center rounded-md bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700 ring-1 ring-slate-200/80 ring-inset";
          pill.textContent = extraVal;
          tdExtra.append(pill);
        } else {
          tdExtra.textContent = "-";
        }
      } else {
        tdExtra.textContent = extraVal || "-";
      }

      // Kolom Aksi
      const tdActions = document.createElement("td");
      tdActions.className = "py-3.5 pr-4";
      const actWrap = document.createElement("div");
      actWrap.className = "flex items-center gap-1.5";

      const detailBtn = makeBtn(
        "Detail",
        "detail",
        "border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100",
      );
      detailBtn.dataset.id = String(idVal);

      const editBtn = makeBtn(
        "Ubah",
        "edit",
        "border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100",
      );
      editBtn.dataset.id = String(idVal);

      actWrap.append(detailBtn, editBtn);
      tdActions.append(actWrap);

      // Kolom Status Switch
      const tdStatus = document.createElement("td");
      tdStatus.className = "py-3.5 pl-4 pr-6 text-right";
      tdStatus.append(makeSwitch(row, idVal, nameVal));

      tr.append(tdName, tdExtra, tdActions, tdStatus);
      list.append(tr);
    });
  }

  async function load(pageNum = 1) {
    const meta = getMeta();
    currentPage = Math.max(1, pageNum);
    status.textContent = `Memuat data ${meta.plural}...`;

    const params = new URLSearchParams({
      type: meta.queryType,
      page: String(currentPage),
      limit: String(limit),
    });
    if (activeSearch) params.set("search", activeSearch);
    if (activeStatus !== "") params.set("active", activeStatus);

    try {
      const res = await request(`api/catalogs/list.php?${params}`);
      const rows = res.data || [];
      totalRows = Number(res.pagination?.total ?? rows.length);
      currentPage = Number(res.pagination?.page ?? currentPage);

      render(rows);
      const totalPages = Math.max(1, Math.ceil(totalRows / limit));
      status.textContent =
        totalRows === 0
          ? `0 ${meta.plural}`
          : `Halaman ${currentPage} dari ${totalPages} (Total ${totalRows})`;
      prevButton.disabled = currentPage <= 1;
      nextButton.disabled = currentPage >= totalPages || totalRows === 0;
    } catch (err) {
      list.innerHTML = `<tr><td colspan="4" class="px-6 py-10 text-center text-sm text-red-600"></td></tr>`;
      list.querySelector("td").textContent = err.message;
      status.textContent = "Gagal memuat data";
    }
  }

  // Event ganti tab katalog
  tabButtons.forEach((btn) => {
    btn.addEventListener("click", () => {
      const nextTab = btn.dataset.catalogTab;
      if (!nextTab || nextTab === activeCatalog) return;

      activeCatalog = nextTab;
      activeSearch = "";
      searchInput.value = "";
      searchClear?.classList.add("hidden");
      syncTabUI();
      load(1);
    });
  });

  // Tombol Tambah Katalog
  createBtn?.addEventListener("click", () => {
    const meta = getMeta();
    idInput.value = "";
    dialogTitle.textContent = `Tambah ${meta.singular}`;
    dialogSubtitle.textContent = `Tambahkan data ${meta.singular} baru ke sistem.`;
    saveButton.textContent = "Simpan";
    form.reset();
    setError();
    openDialog(dialog);
    nameInput?.focus();
  });

  // Submit Form Create / Update
  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    setError();
    const meta = getMeta();
    const editingId = idInput.value.trim();
    const isEdit = editingId !== "";

    const payload = {
      [meta.nameField]: nameInput.value.trim(),
    };

    if (meta.hasSymbol) {
      const sym = symbolInput.value.trim();
      payload.unit_symbol = sym === "" ? null : sym;
    } else {
      const desc = descInput.value.trim();
      payload.description = desc === "" ? null : desc;
    }

    saveButton.disabled = true;
    try {
      const params = new URLSearchParams({ type: meta.queryType });
      if (isEdit) params.set("id", editingId);

      const url = isEdit
        ? `api/catalogs/update.php?${params}`
        : `api/catalogs/create.php?${params}`;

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

  // Delegasi klik pada baris tabel (Detail, Ubah, Toggle Active)
  list?.addEventListener("click", async (e) => {
    const target = e.target.closest("[data-action]");
    if (!target) return;

    const meta = getMeta();
    const action = target.dataset.action;
    const id = target.dataset.id;

    if (action === "detail") {
      try {
        const params = new URLSearchParams({ type: meta.queryType, id });
        const res = await request(`api/catalogs/detail.php?${params}`);
        const d = res.data || {};

        document.getElementById("catalog-detail-title").textContent =
          `Detail ${meta.singular}`;
        document.getElementById("catalog-detail-name-label").textContent =
          meta.nameLabel;
        document.getElementById("catalog-detail-name").textContent =
          d[meta.nameField] || "-";
        document.getElementById("catalog-detail-id").textContent = String(
          d[meta.idField] ?? id,
        );
        document.getElementById("catalog-detail-status").textContent =
          Number(d.is_active) === 1 ? "Aktif" : "Nonaktif";
        document.getElementById("catalog-detail-extra-label").textContent =
          meta.extraLabel;
        document.getElementById("catalog-detail-extra").textContent =
          d[meta.extraField] || "-";
        document.getElementById("catalog-detail-created").textContent =
          d.created_at || "-";
        document.getElementById("catalog-detail-updated").textContent =
          d.updated_at || "-";

        openDialog(detailDialog);
      } catch (err) {
        status.textContent = err.message;
      }
    } else if (action === "edit") {
      try {
        const params = new URLSearchParams({ type: meta.queryType, id });
        const res = await request(`api/catalogs/detail.php?${params}`);
        const d = res.data || {};

        idInput.value = String(d[meta.idField] ?? id);
        dialogTitle.textContent = `Ubah ${meta.singular}`;
        dialogSubtitle.textContent = `Perbarui informasi ${meta.singular}.`;
        saveButton.textContent = "Perbarui";

        nameInput.value = d[meta.nameField] || "";
        if (meta.hasSymbol) {
          symbolInput.value = d.unit_symbol || "";
        } else {
          descInput.value = d.description || "";
        }

        setError();
        openDialog(dialog);
        nameInput?.focus();
      } catch (err) {
        status.textContent = err.message;
      }
    } else if (action === "toggle") {
      const nextActive = target.dataset.active !== "1";
      confirmTitle.textContent = nextActive
        ? `Aktifkan ${meta.singular}`
        : `Nonaktifkan ${meta.singular}`;
      confirmMessage.textContent = `Ubah status "${target.dataset.name || id}" menjadi ${
        nextActive ? "Aktif" : "Nonaktif"
      }?`;

      onConfirmCallback = async () => {
        try {
          const params = new URLSearchParams({ type: meta.queryType, id });
          await request(`api/catalogs/status.php?${params}`, {
            method: "PATCH",
            body: JSON.stringify({ is_active: nextActive }),
          });
          await load(currentPage);
        } catch (err) {
          status.textContent = err.message;
        }
      };
      openDialog(confirmDialog);
    }
  });

  // Konfirmasi aktivasi / penonaktifan
  confirmSubmit?.addEventListener("click", async () => {
    const fn = onConfirmCallback;
    onConfirmCallback = null;
    closeDialog(confirmDialog);
    if (fn) await fn();
  });

  document
    .getElementById("catalog-confirm-cancel")
    ?.addEventListener("click", () => {
      onConfirmCallback = null;
      closeDialog(confirmDialog);
    });

  // Penutupan dialog & salin ID
  document
    .getElementById("catalog-cancel")
    ?.addEventListener("click", () => closeDialog(dialog));
  document
    .getElementById("catalog-dialog-close-icon")
    ?.addEventListener("click", () => closeDialog(dialog));
  document
    .getElementById("catalog-detail-close")
    ?.addEventListener("click", () => closeDialog(detailDialog));
  document
    .getElementById("catalog-detail-close-icon")
    ?.addEventListener("click", () => closeDialog(detailDialog));

  document
    .getElementById("catalog-detail-copy-id")
    ?.addEventListener("click", () => {
      const val = document
        .getElementById("catalog-detail-id")
        ?.textContent?.trim();
      if (val) navigator.clipboard?.writeText(val).catch(() => {});
    });

  // Pencarian & Filter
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

  // Paginasi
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

  // Inisialisasi awal
  syncTabUI();
  load(1);
})();
