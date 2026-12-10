(() => {
  const page = document.getElementById("products-page");
  if (!page) return;

  const $ = (id) => document.getElementById(id);
  const list = $("product-list");
  const status = $("product-list-status");
  const searchForm = $("product-search-form");
  const searchInput = $("product-search");
  const activeFilter = $("product-active-filter");
  const prevBtn = $("product-previous");
  const nextBtn = $("product-next");

  const detailDialog = $("product-detail-dialog");
  const createDialog = $("create-product-dialog");
  const setDialog = $("set-product-dialog");
  const confirmDialog = $("product-confirm-dialog");

  let onConfirm = null;
  let currentPage = 1;
  let totalRows = 0;
  const limit = 20;
  let optionsData = { categories: [], dosage_forms: [], units: [] };

  const CATALOG_META = {
    categories: {
      badge: "Kategori",
      nameField: "category_name",
      idField: "category_id",
      namePlaceholder: "Nama kategori baru",
      extraField: "description",
      extraPlaceholder: "Deskripsi (opsional)",
      extraMaxLength: 255,
      selectSelector: "[data-select-categories]",
      emptyLabel: "-- Tanpa kategori --",
    },
    dosage_forms: {
      badge: "Sediaan",
      nameField: "form_name",
      idField: "dosage_form_id",
      namePlaceholder: "Nama bentuk sediaan baru",
      extraField: "description",
      extraPlaceholder: "Deskripsi (opsional)",
      extraMaxLength: 255,
      selectSelector: "[data-select-dosage-forms]",
      emptyLabel: "-- Tanpa bentuk sediaan --",
    },
    units: {
      badge: "Satuan",
      nameField: "unit_name",
      idField: "unit_id",
      namePlaceholder: "Nama satuan baru",
      extraField: "unit_symbol",
      extraPlaceholder: "Simbol (opsional)",
      extraMaxLength: 20,
      selectSelector: "[data-select-units]",
      emptyLabel: null,
    },
  };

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

  const api = async (url, opts = {}) => {
    const method = (opts.method || "GET").toUpperCase();
    const headers = { ...(opts.headers || {}) };
    if (opts.body) headers["Content-Type"] = "application/json";
    if (["POST", "PUT", "PATCH", "DELETE"].includes(method)) {
      const token = await resolveCsrfToken();
      if (token) headers["X-CSRF-Token"] = token;
    }

    const res = await fetch(url, {
      credentials: "same-origin",
      ...opts,
      method,
      headers,
    });
    const data = await res.json().catch(() => null);
    if (!res.ok || data?.status === "error") {
      throw new Error(data?.message || `Gagal (${res.status})`);
    }
    return data;
  };

  const openDlg = (el) => {
    window.appUi?.hideTooltip?.();
    if (el && !el.open) el.showModal();
  };

  const closeDlg = (el) => {
    window.appUi?.hideTooltip?.();
    if (!el) return;
    el.querySelectorAll("[data-catalog-rows]").forEach((box) => {
      box.innerHTML = "";
    });
    if (el.open) el.close();
  };

  const showErr = (el, msg = "") => {
    if (!el) return;
    el.textContent = msg;
    el.classList.toggle("hidden", !msg);
  };

  const syncBaseUnitLabel = () => {
    const labelEl = $("create-base-unit-label");
    const stockSel = $("create-stock-unit");
    if (!labelEl || !stockSel) return;
    const selectedText =
      stockSel.options[stockSel.selectedIndex]?.textContent?.trim() || "-";
    labelEl.textContent = selectedText;
  };

  const fillSelect = (sel, items, valKey, labelKey, placeholder = null) => {
    if (!sel) return;
    const prev = sel.value;
    sel.innerHTML = "";
    if (placeholder !== null) {
      const opt = document.createElement("option");
      opt.value = "";
      opt.textContent = placeholder;
      sel.append(opt);
    }
    items.forEach((item) => {
      const opt = document.createElement("option");
      opt.value = String(item[valKey]);
      opt.textContent = item[labelKey];
      sel.append(opt);
    });
    if (prev && [...sel.options].some((o) => o.value === prev)) {
      sel.value = prev;
    }
  };

  const refreshDropdowns = () => {
    document.querySelectorAll("[data-select-categories]").forEach((sel) => {
      fillSelect(
        sel,
        optionsData.categories,
        "category_id",
        "category_name",
        "-- Tanpa kategori --",
      );
    });
    document.querySelectorAll("[data-select-dosage-forms]").forEach((sel) => {
      fillSelect(
        sel,
        optionsData.dosage_forms,
        "dosage_form_id",
        "form_name",
        "-- Tanpa bentuk sediaan --",
      );
    });
    document
      .querySelectorAll("[data-select-units], [data-extra-units] .unit-id")
      .forEach((sel) => {
        fillSelect(sel, optionsData.units, "unit_id", "unit_name");
      });
    syncBaseUnitLabel();
  };

  const loadOptions = async () => {
    const res = await api("api/products/options.php");
    optionsData = res?.data || { categories: [], dosage_forms: [], units: [] };
    refreshDropdowns();
  };

  const extractCreatedId = (res, type) => {
    const meta = CATALOG_META[type];
    const candidates = [
      meta ? res?.data?.[meta.idField] : null,
      res?.data?.id,
      res?.id,
    ];
    for (const val of candidates) {
      if (val !== undefined && val !== null && String(val).trim() !== "") {
        return String(val);
      }
    }
    return "";
  };

  const addCatalogRow = (dlg, type) => {
    const container = dlg?.querySelector("[data-catalog-rows]");
    const meta = CATALOG_META[type];
    if (!container || !meta) return;

    const wrap = document.createElement("div");
    wrap.className = "space-y-1.5";

    const row = document.createElement("div");
    row.className = "flex flex-wrap items-center gap-2 sm:flex-nowrap";

    const badge = document.createElement("span");
    badge.className =
      "inline-flex h-10 shrink-0 items-center rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-sm font-semibold text-emerald-800";
    badge.textContent = meta.badge;

    const nameInput = document.createElement("input");
    nameInput.type = "text";
    nameInput.placeholder = meta.namePlaceholder;
    nameInput.className =
      "h-10 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 outline-none focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15";

    const extraInput = document.createElement("input");
    extraInput.type = "text";
    extraInput.maxLength = meta.extraMaxLength;
    extraInput.placeholder = meta.extraPlaceholder;
    extraInput.className =
      type === "units"
        ? "h-10 w-full rounded-xl border border-slate-200 bg-white px-3 font-mono text-sm text-slate-800 outline-none placeholder:font-sans focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15 sm:w-36"
        : "h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 outline-none focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15 sm:w-44";

    const addBtn = document.createElement("button");
    addBtn.type = "button";
    addBtn.textContent = "Tambah";
    addBtn.className =
      "h-10 shrink-0 cursor-pointer rounded-lg bg-emerald-600 px-3.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 disabled:opacity-50";

    const delBtn = document.createElement("button");
    delBtn.type = "button";
    delBtn.textContent = "Hapus";
    delBtn.className =
      "h-10 shrink-0 cursor-pointer rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-100";
    delBtn.addEventListener("click", () => wrap.remove());

    row.append(badge, nameInput, extraInput, addBtn, delBtn);

    const errText = document.createElement("p");
    errText.className = "hidden text-sm font-medium text-red-700";
    errText.setAttribute("role", "alert");

    addBtn.addEventListener("click", async () => {
      showErr(errText);
      const name = nameInput.value.trim();
      if (!name) {
        showErr(errText, `${meta.badge} wajib diisi.`);
        nameInput.focus();
        return;
      }

      const extraVal = extraInput.value.trim();
      const payload = {
        [meta.nameField]: name,
        [meta.extraField]: extraVal === "" ? null : extraVal,
      };

      addBtn.disabled = true;
      try {
        const qs = new URLSearchParams({ resource: type });
        const res = await api(`api/catalogs/create.php?${qs}`, {
          method: "POST",
          body: JSON.stringify(payload),
        });
        await loadOptions();

        const newId = extractCreatedId(res, type);
        if (newId) {
          if (type === "categories" || type === "dosage_forms") {
            const sel = dlg.querySelector(meta.selectSelector);
            if (sel) sel.value = newId;
          } else if (type === "units") {
            const stockSel = dlg.querySelector("[data-select-units]");
            if (stockSel) stockSel.value = newId;
            const lastUnitSel = dlg.querySelector(
              "[data-extra-units] > div:last-child .unit-id",
            );
            if (lastUnitSel) lastUnitSel.value = newId;
            syncBaseUnitLabel();
          }
        }
        wrap.remove();
      } catch (err) {
        showErr(errText, err.message);
      } finally {
        addBtn.disabled = false;
      }
    });

    const handleEnter = (ev) => {
      if (ev.key === "Enter") {
        ev.preventDefault();
        addBtn.click();
      }
    };
    nameInput.addEventListener("keydown", handleEnter);
    extraInput.addEventListener("keydown", handleEnter);

    wrap.append(row, errText);
    container.append(wrap);
    nameInput.focus();
  };

  const addUnitRow = (dlg, preset = null) => {
    const container = dlg?.querySelector("[data-extra-units]");
    if (!container) return;

    const row = document.createElement("div");
    row.className = "flex items-center gap-2";

    const sel = document.createElement("select");
    sel.className =
      "unit-id h-10 flex-1 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 outline-none focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15";
    optionsData.units.forEach((u) => {
      const opt = document.createElement("option");
      opt.value = String(u.unit_id);
      opt.textContent = u.unit_name;
      sel.append(opt);
    });
    if (preset?.unit_id) sel.value = String(preset.unit_id);

    const factor = document.createElement("input");
    factor.type = "number";
    factor.min = "2";
    factor.step = "1";
    factor.placeholder = "Faktor (min. 2)";
    if (preset?.conversion_factor != null) {
      factor.value = String(preset.conversion_factor);
    }
    factor.className =
      "unit-factor h-10 w-40 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 outline-none focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15";

    const del = document.createElement("button");
    del.type = "button";
    del.textContent = "Hapus";
    del.className =
      "h-10 cursor-pointer rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-600 hover:bg-slate-100";
    del.addEventListener("click", () => row.remove());

    row.append(sel, factor, del);
    container.append(row);
    if (!preset) factor.focus();
  };

  const readExtraUnits = (dlg, errEl) => {
    const units = [];
    const rows = dlg?.querySelector("[data-extra-units]")?.children || [];
    for (const row of rows) {
      const uId = Number(row.querySelector(".unit-id")?.value);
      const factor = Number(row.querySelector(".unit-factor")?.value);
      if (!Number.isInteger(factor) || factor < 2) {
        showErr(
          errEl,
          "Faktor konversi satuan turunan harus bilangan bulat minimal 2.",
        );
        return null;
      }
      units.push({
        unit_id: uId,
        conversion_factor: factor,
        is_stock_unit: 0,
      });
    }
    return units;
  };

  const renderRows = (rows) => {
    list.innerHTML = "";
    if (!rows.length) {
      list.innerHTML = `<tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada data produk.</td></tr>`;
      return;
    }

    rows.forEach((p) => {
      const active = Number(p.is_active ?? 1) === 1;
      const tr = document.createElement("tr");
      tr.className = "hover:bg-slate-50/80";

      tr.innerHTML = `
        <td class="py-3.5 pr-4 pl-6">
          <div class="font-semibold text-slate-900"></div>
          <div class="mt-0.5 font-mono text-xs text-slate-500"></div>
        </td>
        <td class="py-3.5 pr-4 text-xs text-slate-600"></td>
        <td class="py-3.5 pr-4 text-xs text-slate-700"></td>
        <td class="py-3.5 pr-4">
          <div class="flex items-center gap-1.5">
            <button type="button" data-act="detail" data-id="${p.product_id}" class="cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Detail</button>
            <button type="button" data-act="edit" data-id="${p.product_id}" class="cursor-pointer rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-800 hover:bg-sky-100">Ubah</button>
          </div>
        </td>
        <td class="py-3.5 pr-6 pl-4 text-right">
          <button type="button" role="switch" aria-checked="${active}" data-act="toggle" data-id="${p.product_id}" data-name="${p.product_name}" data-active="${active ? 1 : 0}" class="relative inline-flex h-6 w-11 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors ${active ? "bg-emerald-600" : "bg-slate-200"}">
            <span class="pointer-events-none inline-block size-5 rounded-full bg-white shadow-xs transition-transform ${active ? "translate-x-5" : "translate-x-0"}"></span>
          </button>
        </td>
      `;

      const tds = tr.children;
      tds[0].children[0].textContent = p.product_name || "-";
      tds[0].children[1].textContent = `${p.product_id || "-"} · ${p.product_code || "-"}`;
      tds[1].textContent = `${p.category_name || "Tanpa kategori"} · ${p.form_name || "Tanpa sediaan"}`;
      tds[2].textContent = `${p.product_stock ?? "0.000"} ${p.stock_unit_name || ""}`;
      list.append(tr);
    });
  };

  const loadList = async (p = 1) => {
    currentPage = Math.max(1, p);
    status.textContent = "Memuat data produk...";
    const qs = new URLSearchParams({
      page: String(currentPage),
      limit: String(limit),
    });
    if (searchInput?.value.trim()) qs.set("search", searchInput.value.trim());
    if (activeFilter?.value !== "") qs.set("active", activeFilter.value);

    try {
      const res = await api(`api/products/list.php?${qs}`);
      const rows = res?.data || [];
      totalRows = Number(res?.pagination?.total ?? rows.length);
      renderRows(rows);
      const totalPages = Math.max(1, Math.ceil(totalRows / limit));
      status.textContent =
        totalRows === 0
          ? "0 produk"
          : `Halaman ${currentPage} dari ${totalPages} (Total ${totalRows})`;
      prevBtn.disabled = currentPage <= 1;
      nextBtn.disabled = currentPage >= totalPages || totalRows === 0;
    } catch (err) {
      status.textContent = err.message;
    }
  };

  $("create-stock-unit")?.addEventListener("change", syncBaseUnitLabel);

  $("product-create")?.addEventListener("click", async () => {
    $("create-product-form")?.reset();
    $("create-category").value = "";
    $("create-dosage-form").value = "";
    createDialog.querySelector("[data-extra-units]").innerHTML = "";
    createDialog.querySelector("[data-catalog-rows]").innerHTML = "";
    showErr($("create-form-error"));
    await loadOptions().catch(() => {});
    if ($("create-stock-unit")?.options.length) {
      $("create-stock-unit").selectedIndex = 0;
    }
    syncBaseUnitLabel();
    openDlg(createDialog);
  });

  $("create-product-form")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const errEl = $("create-form-error");
    showErr(errEl);

    const extraUnits = readExtraUnits(createDialog, errEl);
    if (!extraUnits) return;

    const stockUnitId = Number($("create-stock-unit").value);
    const marginRaw = $("create-margin").value.trim();

    try {
      await api("api/products/create.php", {
        method: "POST",
        body: JSON.stringify({
          product_code: $("create-code").value.trim(),
          barcode: $("create-barcode").value.trim() || null,
          product_name: $("create-name").value.trim(),
          category_id: $("create-category").value
            ? Number($("create-category").value)
            : null,
          dosage_form_id: $("create-dosage-form").value
            ? Number($("create-dosage-form").value)
            : null,
          stock_unit_id: stockUnitId,
          target_margin_percent: marginRaw === "" ? null : Number(marginRaw),
          storage_location: $("create-storage-location").value.trim() || null,
          allows_fractional_stock: $("create-fractional").checked ? 1 : 0,
          units: [
            { unit_id: stockUnitId, conversion_factor: 1, is_stock_unit: 1 },
            ...extraUnits,
          ],
        }),
      });
      closeDlg(createDialog);
      await loadList(1);
    } catch (err) {
      showErr(errEl, err.message);
    }
  });

  $("set-product-form")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const errEl = $("set-form-error");
    showErr(errEl);

    const extraUnits = readExtraUnits(setDialog, errEl);
    if (!extraUnits) return;

    const id = $("set-id").value.trim();
    try {
      await api(`api/products/update.php?id=${encodeURIComponent(id)}`, {
        method: "PUT",
        body: JSON.stringify({
          product_code: $("set-code").value.trim(),
          barcode: $("set-barcode").value.trim() || null,
          product_name: $("set-name").value.trim(),
          category_id: $("set-category").value
            ? Number($("set-category").value)
            : null,
          dosage_form_id: $("set-dosage-form").value
            ? Number($("set-dosage-form").value)
            : null,
          storage_location: $("set-storage-location").value.trim() || null,
          allows_fractional_stock: $("set-fractional").checked ? 1 : 0,
          units: extraUnits,
        }),
      });
      closeDlg(setDialog);
      await loadList(currentPage);
    } catch (err) {
      showErr(errEl, err.message);
    }
  });

  list?.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-act]");
    if (!btn) return;
    const { act, id, name, active } = btn.dataset;

    if (act === "detail") {
      try {
        const d =
          (await api(`api/products/detail.php?id=${encodeURIComponent(id)}`))
            ?.data || {};
        $("prd-d-name").textContent = d.product_name || "-";
        $("prd-d-id").textContent = d.product_id || "-";
        $("prd-d-code-barcode").textContent =
          `${d.product_code || "-"} / ${d.barcode || "-"}`;
        $("prd-d-stock").textContent =
          `${d.product_stock ?? "0.000"} ${d.stock_unit_name || ""}`;
        $("prd-d-category").textContent = d.category_name || "Tidak ada";
        $("prd-d-dosage").textContent = d.form_name || "Tidak ada";
        $("prd-d-location").textContent = d.storage_location || "-";
        $("prd-d-margin").textContent =
          d.target_margin_percent != null ? `${d.target_margin_percent}%` : "-";

        const unitsBody = $("prd-d-units");
        unitsBody.innerHTML = "";
        (d.units || []).forEach((u) => {
          const tr = document.createElement("tr");
          tr.innerHTML = `<td class="px-3.5 py-2.5"></td><td class="px-3.5 py-2.5"></td><td class="px-3.5 py-2.5"></td><td class="px-3.5 py-2.5"></td>`;
          tr.children[0].textContent = u.unit_name;
          tr.children[1].textContent = String(u.conversion_factor);
          tr.children[2].textContent = String(u.selling_price ?? "0.00");
          tr.children[3].textContent =
            Number(u.is_stock_unit) === 1 ? "Satuan dasar" : "Konversi";
          unitsBody.append(tr);
        });
        openDlg(detailDialog);
      } catch (err) {
        status.textContent = err.message;
      }
    } else if (act === "edit") {
      try {
        await loadOptions().catch(() => {});
        const d =
          (await api(`api/products/detail.php?id=${encodeURIComponent(id)}`))
            ?.data || {};
        $("set-id").value = d.product_id || id;
        $("set-code").value = d.product_code || "";
        $("set-barcode").value = d.barcode || "";
        $("set-name").value = d.product_name || "";
        $("set-category").value = d.category_id ? String(d.category_id) : "";
        $("set-dosage-form").value = d.dosage_form_id
          ? String(d.dosage_form_id)
          : "";
        $("set-storage-location").value = d.storage_location || "";
        $("set-fractional").checked = Number(d.allows_fractional_stock) === 1;

        const extraBox = setDialog.querySelector("[data-extra-units]");
        extraBox.innerHTML = "";
        (d.units || [])
          .filter((u) => Number(u.is_stock_unit) !== 1)
          .forEach((u) => addUnitRow(setDialog, u));

        setDialog.querySelector("[data-catalog-rows]").innerHTML = "";
        showErr($("set-form-error"));
        openDlg(setDialog);
      } catch (err) {
        status.textContent = err.message;
      }
    } else if (act === "toggle") {
      const next = active !== "1";
      $("product-confirm-title").textContent = next
        ? "Aktifkan produk"
        : "Nonaktifkan produk";
      $("product-confirm-message").textContent =
        `${next ? "Aktifkan" : "Nonaktifkan"} produk "${name || id}"? (Produk bertransaksi dinonaktifkan, bukan dihapus.)`;
      onConfirm = async () => {
        await api(`api/products/status.php?id=${encodeURIComponent(id)}`, {
          method: "PATCH",
          body: JSON.stringify({ is_active: next }),
        });
        await loadList(currentPage);
      };
      openDlg(confirmDialog);
    }
  });

  [createDialog, setDialog, detailDialog, confirmDialog].forEach((dlg) => {
    dlg?.addEventListener("click", (e) => {
      if (e.target === dlg) {
        closeDlg(dlg);
        return;
      }
      const closeBtn = e.target.closest("[data-close-dialog]");
      if (closeBtn) {
        closeDlg($(closeBtn.dataset.closeDialog));
        return;
      }
      const catBtn = e.target.closest("[data-catalog-add]");
      if (catBtn) {
        addCatalogRow(dlg, catBtn.dataset.catalogAdd);
        return;
      }
      if (e.target.closest("[data-add-unit-row]")) {
        addUnitRow(dlg);
      }
    });
  });

  $("product-confirm-submit")?.addEventListener("click", async () => {
    const fn = onConfirm;
    onConfirm = null;
    closeDlg(confirmDialog);
    if (fn)
      await fn().catch((err) => {
        status.textContent = err.message;
      });
  });

  $("product-confirm-cancel")?.addEventListener("click", () => {
    onConfirm = null;
    closeDlg(confirmDialog);
  });

  searchForm?.addEventListener("submit", (e) => {
    e.preventDefault();
    loadList(1);
  });
  activeFilter?.addEventListener("change", () => loadList(1));
  prevBtn?.addEventListener(
    "click",
    () => currentPage > 1 && loadList(currentPage - 1),
  );
  nextBtn?.addEventListener(
    "click",
    () =>
      currentPage < Math.max(1, Math.ceil(totalRows / limit)) &&
      loadList(currentPage + 1),
  );

  loadOptions().catch(() => {});
  loadList(1);
})();
