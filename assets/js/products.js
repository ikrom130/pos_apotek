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
  const dialog = $("product-dialog");
  const form = $("product-form");
  const createOnlyBox = $("product-create-only-fields");
  const extraUnitsBox = $("product-extra-units");
  const formError = $("product-form-error");

  const catalogPanel = $("catalog-inline-panel");
  const catalogError = $("catalog-error");

  const confirmDialog = $("product-confirm-dialog");
  let onConfirm = null;
  let currentPage = 1;
  let totalRows = 0;
  const limit = 20;
  let optionsData = { categories: [], dosage_forms: [], units: [] };

  const csrf =
    window.apiCsrfToken ||
    document.querySelector('meta[name="csrf-token"]')?.content ||
    "";

  const api = async (url, opts = {}) => {
    const headers = { ...(opts.headers || {}) };
    if (opts.body) headers["Content-Type"] = "application/json";
    if (csrf) headers["X-CSRF-Token"] = csrf;
    const res = await fetch(url, {
      credentials: "same-origin",
      ...opts,
      headers,
    });
    const data = await res.json().catch(() => null);
    if (!res.ok || data?.status === "error")
      throw new Error(data?.message || `Gagal (${res.status})`);
    return data;
  };

  const openDlg = (el) => {
    window.appUi?.hideTooltip?.();
    if (el && !el.open) el.showModal();
  };

  const closeDlg = (el) => {
    window.appUi?.hideTooltip?.();
    if (el && el.open) el.close();
  };

  const showErr = (el, msg = "") => {
    if (!el) return;
    el.textContent = msg;
    el.classList.toggle("hidden", !msg);
  };

  const closeCatalogPanel = () => {
    catalogPanel?.classList.add("hidden");
    showErr(catalogError);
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
    if ([...sel.options].some((o) => o.value === prev)) sel.value = prev;
  };

  const refreshUnitSelects = () => {
    fillSelect(
      $("product-stock-unit"),
      optionsData.units,
      "unit_id",
      "unit_name",
    );
    extraUnitsBox.querySelectorAll(".unit-id").forEach((sel) => {
      fillSelect(sel, optionsData.units, "unit_id", "unit_name");
    });
  };

  const loadOptions = async () => {
    const res = await api("api/products/options.php");
    optionsData = res.data || { categories: [], dosage_forms: [], units: [] };
    fillSelect(
      $("product-category"),
      optionsData.categories,
      "category_id",
      "category_name",
      "-- Tanpa kategori --",
    );
    fillSelect(
      $("product-dosage-form"),
      optionsData.dosage_forms,
      "dosage_form_id",
      "form_name",
      "-- Tanpa bentuk sediaan --",
    );
    refreshUnitSelects();
  };

  const addUnitRow = () => {
    const row = document.createElement("div");
    row.className = "flex items-center gap-2";

    const sel = document.createElement("select");
    sel.className =
      "unit-id h-9 flex-1 rounded-xl border border-slate-200 bg-white px-2.5 text-xs text-slate-800";
    optionsData.units.forEach((u) => {
      const opt = document.createElement("option");
      opt.value = String(u.unit_id);
      opt.textContent = u.unit_name;
      sel.append(opt);
    });

    const factor = document.createElement("input");
    factor.type = "number";
    factor.min = "1";
    factor.step = "1";
    factor.placeholder = "Faktor (bil. bulat)";
    factor.className =
      "unit-factor h-9 w-36 rounded-xl border border-slate-200 bg-white px-2.5 text-xs text-slate-800";

    const del = document.createElement("button");
    del.type = "button";
    del.textContent = "Hapus";
    del.className =
      "cursor-pointer rounded-lg border border-slate-200 px-2 py-1.5 text-xs text-slate-600 hover:bg-slate-100";
    del.addEventListener("click", () => row.remove());

    row.append(sel, factor, del);
    extraUnitsBox.append(row);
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
      const rows = res.data || [];
      totalRows = Number(res.pagination?.total ?? rows.length);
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

  $("product-create")?.addEventListener("click", async () => {
    await loadOptions().catch(() => {});
    $("product-id").value = "";
    $("product-dialog-title").textContent = "Tambah produk";
    createOnlyBox.classList.remove("hidden");
    extraUnitsBox.innerHTML = "";
    form.reset();
    closeCatalogPanel();
    showErr(formError);
    openDlg(dialog);
  });

  $("product-add-unit-row")?.addEventListener("click", addUnitRow);

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    showErr(formError);
    const editId = $("product-id").value.trim();
    const isEdit = editId !== "";

    const base = {
      product_code: $("product-code").value.trim(),
      barcode: $("product-barcode").value.trim() || null,
      product_name: $("product-name").value.trim(),
      category_id: $("product-category").value
        ? Number($("product-category").value)
        : null,
      dosage_form_id: $("product-dosage-form").value
        ? Number($("product-dosage-form").value)
        : null,
      storage_location: $("product-storage-location").value.trim() || null,
      allows_fractional_stock: $("product-fractional").checked ? 1 : 0,
    };

    try {
      if (isEdit) {
        await api(`api/products/update.php?id=${encodeURIComponent(editId)}`, {
          method: "PUT",
          body: JSON.stringify(base),
        });
      } else {
        const stockUnitId = Number($("product-stock-unit").value);
        const units = [
          { unit_id: stockUnitId, conversion_factor: 1, is_stock_unit: 1 },
        ];

        for (const row of extraUnitsBox.children) {
          const uId = Number(row.querySelector(".unit-id")?.value);
          const factor = Number(row.querySelector(".unit-factor")?.value);
          if (!Number.isInteger(factor) || factor < 1) {
            showErr(formError, "Faktor konversi harus bilangan bulat positif.");
            return;
          }
          units.push({
            unit_id: uId,
            conversion_factor: factor,
            is_stock_unit: 0,
          });
        }

        const marginRaw = $("product-margin").value.trim();
        await api("api/products/create.php", {
          method: "POST",
          body: JSON.stringify({
            ...base,
            stock_unit_id: stockUnitId,
            target_margin_percent: marginRaw === "" ? null : Number(marginRaw),
            units,
          }),
        });
      }

      closeCatalogPanel();
      closeDlg(dialog);
      await loadList(isEdit ? currentPage : 1);
    } catch (err) {
      showErr(formError, err.message);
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
            .data || {};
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
          tr.innerHTML = `<td class="px-3 py-2"></td><td class="px-3 py-2"></td><td class="px-3 py-2"></td><td class="px-3 py-2"></td>`;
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
            .data || {};
        $("product-id").value = d.product_id || id;
        $("product-dialog-title").textContent = "Ubah produk";
        createOnlyBox.classList.add("hidden");
        $("product-code").value = d.product_code || "";
        $("product-barcode").value = d.barcode || "";
        $("product-name").value = d.product_name || "";
        $("product-category").value = d.category_id
          ? String(d.category_id)
          : "";
        $("product-dosage-form").value = d.dosage_form_id
          ? String(d.dosage_form_id)
          : "";
        $("product-storage-location").value = d.storage_location || "";
        $("product-fractional").checked =
          Number(d.allows_fractional_stock) === 1;
        closeCatalogPanel();
        showErr(formError);
        openDlg(dialog);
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

  // Pintasan Buat Katalog (Panel Mini Inline untuk Kategori, Sediaan, Satuan)
  page.querySelectorAll("[data-catalog-open]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const type = btn.dataset.catalogOpen;
      $("catalog-type").value = type;
      $("catalog-name").value = "";
      $("catalog-name").placeholder =
        type === "categories"
          ? "Nama kategori baru"
          : type === "dosage_forms"
            ? "Nama bentuk sediaan baru"
            : "Nama satuan baru";
      $("catalog-symbol").value = "";
      $("catalog-symbol").classList.toggle("hidden", type !== "units");
      showErr(catalogError);
      catalogPanel?.classList.remove("hidden");
      $("catalog-name")?.focus();
    });
  });

  $("catalog-save")?.addEventListener("click", async () => {
    showErr(catalogError);
    const type = $("catalog-type").value;
    const name = $("catalog-name").value.trim();
    if (!name) {
      showErr(catalogError, "Nama wajib diisi.");
      return;
    }

    const payload = { type };
    if (type === "categories") payload.category_name = name;
    if (type === "dosage_forms") payload.form_name = name;
    if (type === "units") {
      payload.unit_name = name;
      const sym = $("catalog-symbol").value.trim();
      if (sym) payload.unit_symbol = sym;
    }

    try {
      const res = await api("api/catalog/create.php", {
        method: "POST",
        body: JSON.stringify(payload),
      });
      await loadOptions();
      if (type === "categories" && res.id)
        $("product-category").value = String(res.id);
      if (type === "dosage_forms" && res.id)
        $("product-dosage-form").value = String(res.id);
      if (type === "units" && res.id) {
        $("product-stock-unit").value = String(res.id);
        const lastRowSel =
          extraUnitsBox.lastElementChild?.querySelector(".unit-id");
        if (lastRowSel) lastRowSel.value = String(res.id);
      }
      closeCatalogPanel();
    } catch (err) {
      showErr(catalogError, err.message);
    }
  });

  $("catalog-cancel")?.addEventListener("click", closeCatalogPanel);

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
  $("product-cancel")?.addEventListener("click", () => {
    closeCatalogPanel();
    closeDlg(dialog);
  });
  $("product-dialog-close-icon")?.addEventListener("click", () => {
    closeCatalogPanel();
    closeDlg(dialog);
  });
  $("product-detail-close")?.addEventListener("click", () =>
    closeDlg(detailDialog),
  );
  $("product-detail-close-icon")?.addEventListener("click", () =>
    closeDlg(detailDialog),
  );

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

  [detailDialog, dialog, confirmDialog].forEach((d) => {
    d?.addEventListener("click", (e) => {
      if (e.target === d) {
        if (d === dialog) closeCatalogPanel();
        closeDlg(d);
      }
    });
  });

  loadOptions().catch(() => {});
  loadList(1);
})();
