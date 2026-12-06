(() => {
  const root = document.getElementById("employees-page");
  if (!root) return;

  const currentId = root.dataset.currentEmployeeId;
  const list = document.getElementById("employee-list");
  const listStatus = document.getElementById("employee-list-status");
  const searchForm = document.getElementById("employee-search-form");
  const searchInput = document.getElementById("employee-search");
  const searchClearButton = document.getElementById("employee-search-clear");
  const activeFilter = document.getElementById("employee-active-filter");
  const previousButton = document.getElementById("employee-previous");
  const nextButton = document.getElementById("employee-next");
  const toastContainer = document.getElementById("employee-toast-container");

  const employeeDialog = document.getElementById("employee-dialog");
  const detailDialog = document.getElementById("employee-detail-dialog");
  const detailCopyIdButton = document.getElementById("employee-detail-copy-id");
  const employeeForm = document.getElementById("employee-form");
  const employeeDialogTitle = document.getElementById("employee-dialog-title");
  const employeeDialogSubtitle = document.getElementById(
    "employee-dialog-subtitle",
  );
  const employeeIdInput = document.getElementById("employee-id");
  const nameInput = document.getElementById("employee-name");
  const usernameInput = document.getElementById("employee-username");
  const roleInput = document.getElementById("employee-role");
  const roleNote = document.getElementById("employee-role-note");
  const phoneInput = document.getElementById("employee-phone");
  const createPasswordField = document.getElementById(
    "employee-create-password-field",
  );
  const createPasswordInput = document.getElementById("employee-password");
  const formError = document.getElementById("employee-form-error");
  const saveButton = document.getElementById("employee-save");

  const passwordDialog = document.getElementById("employee-password-dialog");
  const passwordForm = document.getElementById("employee-password-form");
  const passwordTarget = document.getElementById("employee-password-target");
  const passwordTargetId = document.getElementById(
    "employee-password-target-id",
  );
  const newPasswordInput = document.getElementById("employee-new-password");
  const passwordError = document.getElementById("employee-password-error");
  const passwordSaveButton = document.getElementById("employee-password-save");

  const confirmDialog = document.getElementById("employee-confirm-dialog");
  const confirmTitle = document.getElementById("employee-confirm-title");
  const confirmMessage = document.getElementById("employee-confirm-message");
  const confirmCancelButton = document.getElementById(
    "employee-confirm-cancel",
  );
  const confirmSubmitButton = document.getElementById(
    "employee-confirm-submit",
  );

  const dialogs = [employeeDialog, detailDialog, passwordDialog, confirmDialog];

  let page = 1;
  let pageCount = 1;
  let editingId = null;
  let searchTimer = null;
  let activeRequestId = 0;
  let pendingConfirmResolve = null;

  function syncBodyScrollLock() {
    const anyOpen = dialogs.some((dlg) => dlg && dlg.open);
    document.documentElement.classList.toggle("overflow-hidden", anyOpen);
    document.body.classList.toggle("overflow-hidden", anyOpen);
  }

  function openModal(dialog) {
    if (!dialog) return;
    if (!dialog.open) {
      dialog.showModal();
    }
    const scrollArea = dialog.querySelector(".overflow-y-auto");
    if (scrollArea) {
      scrollArea.scrollTop = 0;
    }
    syncBodyScrollLock();
  }

  function closeModal(dialog) {
    if (dialog && dialog.open) {
      dialog.close();
    }
    syncBodyScrollLock();
  }

  for (const dlg of dialogs) {
    dlg?.addEventListener("close", syncBodyScrollLock);
    dlg?.addEventListener("click", (event) => {
      if (event.target === dlg) {
        if (dlg === confirmDialog) {
          settleConfirm(false);
        } else {
          closeModal(dlg);
        }
      }
    });
  }

  function byteLength(value) {
    return new TextEncoder().encode(value).length;
  }

  function formatShortId(rawId) {
    const value = String(rawId ?? "").trim();
    if (!value) return "—";
    if (value.length <= 14) return value;
    return `${value.slice(0, 8)}…${value.slice(-4)}`;
  }

  function formatUsername(rawUsername) {
    const clean = String(rawUsername ?? "")
      .trim()
      .replace(/^@+/, "");
    return clean ? `@${clean}` : "—";
  }

  function notify(message, tone = "success") {
    if (!toastContainer) return;
    const item = document.createElement("div");
    const tones = {
      success:
        "border-emerald-200 bg-emerald-50/95 text-emerald-900 shadow-lg shadow-emerald-950/5",
      error:
        "border-red-200 bg-red-50/95 text-red-900 shadow-lg shadow-red-950/5",
      info: "border-slate-200 bg-white/95 text-slate-800 shadow-lg shadow-slate-950/5",
    };
    item.className = `emp-toast-enter pointer-events-auto flex items-center gap-2.5 rounded-xl border px-4 py-3 text-sm font-medium backdrop-blur-xs ${tones[tone] || tones.info}`;

    const dot = document.createElement("span");
    const dotColors = {
      success: "bg-emerald-500",
      error: "bg-red-500",
      info: "bg-slate-500",
    };
    dot.className = `h-2 w-2 shrink-0 rounded-full ${dotColors[tone] || dotColors.info}`;

    const text = document.createElement("span");
    text.textContent = message;

    item.append(dot, text);
    toastContainer.append(item);

    window.setTimeout(() => {
      item.style.opacity = "0";
      item.style.transform = "translateY(6px)";
      item.style.transition = "opacity 160ms ease, transform 160ms ease";
      window.setTimeout(() => item.remove(), 170);
    }, 3200);
  }

  function askConfirm({ title, message, confirmLabel, tone = "amber" }) {
    return new Promise((resolve) => {
      pendingConfirmResolve = resolve;
      confirmTitle.textContent = title;
      confirmMessage.textContent = message;
      confirmSubmitButton.textContent = confirmLabel;
      confirmSubmitButton.className =
        tone === "emerald"
          ? "inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-sm transition-all duration-150 hover:bg-emerald-700 active:scale-[0.98]"
          : "inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-amber-600 px-4 text-sm font-semibold text-white shadow-sm transition-all duration-150 hover:bg-amber-700 active:scale-[0.98]";
      openModal(confirmDialog);
    });
  }

  function settleConfirm(value) {
    if (!pendingConfirmResolve) return;
    const resolve = pendingConfirmResolve;
    pendingConfirmResolve = null;
    closeModal(confirmDialog);
    resolve(value);
  }

  async function readJson(response) {
    try {
      return await response.json();
    } catch {
      return null;
    }
  }

  async function api(url, options = {}) {
    const response = await fetch(url, {
      credentials: "same-origin",
      headers: {
        Accept: "application/json",
        ...(options.body ? { "Content-Type": "application/json" } : {}),
      },
      ...options,
    });
    const data = await readJson(response);
    if (!response.ok || data?.status === "error") {
      throw new Error(
        data?.message || `Permintaan gagal (HTTP ${response.status}).`,
      );
    }
    return data;
  }

  function showError(element, text) {
    element.textContent = text;
    element.classList.remove("hidden");
  }

  function syncSearchClearButton() {
    searchClearButton.classList.toggle("hidden", !searchInput.value.trim());
  }

  function validateProfile() {
    const username = usernameInput.value
      .trim()
      .replace(/^@+/, "")
      .toLowerCase();
    if (!/^[a-zA-Z0-9._-]{3,50}$/.test(username)) {
      throw new Error(
        "Username harus 3–50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.",
      );
    }
    const phone = phoneInput.value.trim();
    if (phone && !/^[0-9+(). -]{7,25}$/.test(phone)) {
      throw new Error(
        "Nomor telepon harus berisi 7–25 karakter angka atau tanda telepon yang diizinkan.",
      );
    }
    const name = nameInput.value.trim();
    if (
      Array.from(name).length < 2 ||
      Array.from(name).length > 100 ||
      /\p{C}/u.test(name)
    ) {
      throw new Error(
        "Nama wajib 2–100 karakter dan tidak boleh berisi karakter kontrol.",
      );
    }
    return {
      employee_name: name,
      employee_role: roleInput.value,
      employee_phone: phone,
      employee_username: username,
    };
  }

  function makeButton(label, action, className = "", disabled = false) {
    const button = document.createElement("button");
    button.type = "button";
    button.dataset.action = action;
    button.disabled = disabled;
    button.className = `inline-flex items-center rounded-lg border px-2.5 py-1.5 text-xs font-semibold shadow-2xs transition-all duration-150 ${
      disabled
        ? "cursor-not-allowed border-slate-200 bg-slate-100/70 text-slate-400 opacity-55"
        : `cursor-pointer active:scale-[0.97] ${className || "border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50"}`
    }`;
    button.textContent = label;
    return button;
  }

  function createRoleBadge(role) {
    const normalized = String(role ?? "").toLowerCase();
    const styles = {
      admin: "bg-indigo-50 text-indigo-700 ring-indigo-600/20",
      apoteker: "bg-sky-50 text-sky-700 ring-sky-600/20",
      kasir: "bg-slate-100 text-slate-700 ring-slate-600/15",
    };
    const labels = {
      admin: "Admin",
      apoteker: "Apoteker",
      kasir: "Kasir",
    };
    const badge = document.createElement("span");
    badge.className = `inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${styles[normalized] || styles.kasir}`;
    badge.textContent = labels[normalized] || String(role ?? "—");
    return badge;
  }

  function createStatusSwitch(employee, isSelf) {
    const isActive = Number(employee.is_active) === 1;
    const wrapper = document.createElement("div");
    wrapper.className = "inline-flex items-center justify-end gap-2.5";

    const labelText = document.createElement("span");
    labelText.className = isActive
      ? "text-xs font-semibold text-emerald-700"
      : "text-xs font-medium text-slate-500";
    labelText.textContent = isActive ? "Aktif" : "Nonaktif";

    const toggleButton = document.createElement("button");
    toggleButton.type = "button";
    toggleButton.role = "switch";
    toggleButton.dataset.action = "toggle";
    toggleButton.dataset.id = employee.employee_id;
    toggleButton.dataset.name = employee.employee_name || employee.employee_id;
    toggleButton.dataset.active = String(isActive ? 0 : 1);
    toggleButton.setAttribute("aria-checked", String(isActive));
    toggleButton.setAttribute(
      "aria-label",
      isSelf
        ? `Status akun ${employee.employee_name || "Anda"} tidak dapat diubah`
        : `${isActive ? "Nonaktifkan" : "Aktifkan"} akun ${employee.employee_name || employee.employee_id}`,
    );
    toggleButton.disabled = isSelf;

    if (isSelf) {
      toggleButton.title =
        "Akun admin yang sedang digunakan tidak dapat dinonaktifkan";
    }

    toggleButton.className = `relative inline-flex h-6 w-11 shrink-0 items-center rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 ${
      isSelf
        ? "cursor-not-allowed opacity-45 bg-emerald-600"
        : isActive
          ? "cursor-pointer bg-emerald-600 hover:bg-emerald-700"
          : "cursor-pointer bg-slate-200 hover:bg-slate-300"
    }`;

    const thumb = document.createElement("span");
    thumb.setAttribute("aria-hidden", "true");
    thumb.className = `pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow-sm ring-0 transition-transform duration-200 ease-in-out ${
      isActive ? "translate-x-5" : "translate-x-0"
    }`;

    toggleButton.append(thumb);
    wrapper.append(labelText, toggleButton);
    return wrapper;
  }

  function renderSkeletonRows(count = 4) {
    list.replaceChildren();
    for (let i = 0; i < count; i += 1) {
      const row = document.createElement("tr");
      row.className = "animate-pulse";

      const cell1 = document.createElement("td");
      cell1.className = "py-4 pl-6 pr-4";
      cell1.innerHTML =
        '<div class="h-4 w-36 rounded bg-slate-200/80"></div><div class="mt-1.5 h-3 w-24 rounded bg-slate-100"></div>';

      const cell2 = document.createElement("td");
      cell2.className = "py-4 pr-4";
      cell2.innerHTML = '<div class="h-4 w-24 rounded bg-slate-200/70"></div>';

      const cell3 = document.createElement("td");
      cell3.className = "py-4 pr-4";
      cell3.innerHTML =
        '<div class="h-5 w-16 rounded-md bg-slate-200/70"></div>';

      const cell4 = document.createElement("td");
      cell4.className = "py-4 pr-4";
      cell4.innerHTML = '<div class="h-7 w-44 rounded-lg bg-slate-100"></div>';

      const cell5 = document.createElement("td");
      cell5.className = "py-4 pl-4 pr-6 text-right";
      cell5.innerHTML =
        '<div class="ml-auto h-6 w-20 rounded-full bg-slate-200/70"></div>';

      row.append(cell1, cell2, cell3, cell4, cell5);
      list.append(row);
    }
  }

  function formatStatusSummary(total, currentPage, totalPages, filterValue) {
    const scopeLabel =
      filterValue === "1"
        ? "pegawai aktif"
        : filterValue === "0"
          ? "pegawai nonaktif"
          : "pegawai";
    if (total === 0) {
      return `Tidak ada ${scopeLabel} yang cocok dengan filter atau pencarian.`;
    }
    return `${total} ${scopeLabel} · halaman ${currentPage} dari ${totalPages}.`;
  }

  function renderEmployees(rows) {
    list.replaceChildren();
    for (const employee of rows) {
      const isSelf = employee.employee_id === currentId;
      const row = document.createElement("tr");
      row.className = "transition-colors duration-150 hover:bg-slate-50/90";

      const identityCell = document.createElement("td");
      identityCell.className = "whitespace-nowrap py-3.5 pl-6 pr-4";

      const nameLine = document.createElement("div");
      nameLine.className = "flex items-center gap-2";

      const nameText = document.createElement("span");
      nameText.className = "text-sm font-semibold text-slate-900";
      nameText.textContent = String(employee.employee_name ?? "—");
      nameLine.append(nameText);

      if (isSelf) {
        const selfTag = document.createElement("span");
        selfTag.className =
          "rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20";
        selfTag.textContent = "Anda";
        nameLine.append(selfTag);
      }

      const idSub = document.createElement("div");
      idSub.className = "mt-0.5 font-mono text-[11px] text-slate-400";
      idSub.title = String(employee.employee_id ?? "");
      idSub.textContent = `ID: ${formatShortId(employee.employee_id)}`;

      identityCell.append(nameLine, idSub);

      const usernameCell = document.createElement("td");
      usernameCell.className = "whitespace-nowrap py-3.5 pr-4";
      const usernameSpan = document.createElement("span");
      usernameSpan.className =
        "inline-flex items-center rounded-md bg-slate-100/80 px-2 py-0.5 font-mono text-xs font-medium text-slate-700";
      usernameSpan.textContent = formatUsername(employee.employee_username);
      usernameCell.append(usernameSpan);

      const roleCell = document.createElement("td");
      roleCell.className = "whitespace-nowrap py-3.5 pr-4";
      roleCell.append(createRoleBadge(employee.employee_role));

      const actionsCell = document.createElement("td");
      actionsCell.className = "whitespace-nowrap py-3.5 pr-4";
      const group = document.createElement("div");
      group.className = "inline-flex items-center gap-1.5";

      const detail = makeButton(
        "Detail",
        "detail",
        "border-slate-200 bg-slate-50/90 text-slate-700 hover:border-slate-300 hover:bg-slate-100",
      );
      detail.dataset.id = employee.employee_id;
      detail.dataset.tooltip = "Lihat detail pegawai";
      detail.dataset.tooltipPlacement = "top";

      const edit = makeButton(
        "Ubah",
        "edit",
        "border-sky-200/90 bg-sky-50/80 text-sky-800 hover:border-sky-300 hover:bg-sky-100/80",
      );
      edit.dataset.id = employee.employee_id;
      edit.dataset.tooltip = "Ubah profil pegawai";
      edit.dataset.tooltipPlacement = "top";

      const reset = makeButton(
        "Reset sandi",
        "password",
        "border-amber-200/90 bg-amber-50/80 text-amber-800 hover:border-amber-300 hover:bg-amber-100/80",
        isSelf,
      );
      reset.dataset.id = employee.employee_id;
      reset.dataset.name = employee.employee_name;
      reset.dataset.tooltip = isSelf
        ? "Reset sandi dinonaktifkan untuk akun yang sedang digunakan"
        : "Reset sandi dan cabut sesi aktif";
      reset.dataset.tooltipPlacement = "top";

      group.append(detail, edit, reset);
      actionsCell.append(group);

      const statusCell = document.createElement("td");
      statusCell.className = "whitespace-nowrap py-3.5 pl-4 pr-6 text-right";
      statusCell.append(createStatusSwitch(employee, isSelf));

      row.append(identityCell, usernameCell, roleCell, actionsCell, statusCell);
      list.append(row);
    }
  }

  async function loadEmployees(nextPage = 1) {
    const requestId = ++activeRequestId;
    page = nextPage;
    listStatus.textContent = "Memuat data pegawai...";
    renderSkeletonRows(4);

    const url = new URL("api/employees/list.php", window.location.href);
    url.searchParams.set("page", String(page));
    url.searchParams.set("limit", "20");
    if (activeFilter.value !== "") {
      url.searchParams.set("active", activeFilter.value);
    }
    const query = searchInput.value.trim();
    if (query) {
      url.searchParams.set("search", query);
    }

    try {
      const result = await api(url);
      if (requestId !== activeRequestId) return;

      renderEmployees(result.data);
      pageCount = Math.max(
        1,
        Math.ceil(result.pagination.total / result.pagination.limit),
      );
      previousButton.disabled = page <= 1;
      nextButton.disabled = page >= pageCount;
      listStatus.textContent = formatStatusSummary(
        result.pagination.total,
        page,
        pageCount,
        activeFilter.value,
      );
    } catch (error) {
      if (requestId !== activeRequestId) return;
      list.replaceChildren();
      listStatus.textContent =
        error instanceof TypeError
          ? "Tidak dapat terhubung ke server. Periksa koneksi lalu muat ulang halaman."
          : error instanceof Error
            ? error.message
            : "Daftar pegawai gagal dimuat.";
    }
  }

  function openCreate() {
    editingId = null;
    employeeForm.reset();
    employeeIdInput.value = "";
    roleInput.disabled = false;
    roleNote.classList.add("hidden");
    createPasswordField.classList.remove("hidden");
    createPasswordInput.required = true;
    employeeDialogTitle.textContent = "Tambah pegawai";
    employeeDialogSubtitle.textContent = "Isi profil sesuai data pegawai.";
    saveButton.textContent = "Buat akun";
    formError.classList.add("hidden");
    openModal(employeeDialog);
    nameInput.focus();
  }

  async function openEdit(id) {
    try {
      const result = await api(
        `api/employees/detail.php?id=${encodeURIComponent(id)}`,
      );
      const employee = result.data;
      editingId = employee.employee_id;
      employeeIdInput.value = employee.employee_id;
      nameInput.value = employee.employee_name;
      usernameInput.value = employee.employee_username;
      roleInput.value = employee.employee_role;
      phoneInput.value = employee.employee_phone || "";
      roleInput.disabled = editingId === currentId;
      roleNote.classList.toggle("hidden", editingId !== currentId);
      createPasswordField.classList.add("hidden");
      createPasswordInput.required = false;
      createPasswordInput.value = "";
      employeeDialogTitle.textContent = "Ubah pegawai";
      employeeDialogSubtitle.textContent = `${employee.employee_name} (${formatUsername(employee.employee_username)})`;
      saveButton.textContent = "Simpan perubahan";
      formError.classList.add("hidden");
      openModal(employeeDialog);
      nameInput.focus();
    } catch (error) {
      notify(
        error instanceof Error ? error.message : "Detail pegawai gagal dimuat.",
        "error",
      );
    }
  }

  async function openDetail(id) {
    try {
      const result = await api(
        `api/employees/detail.php?id=${encodeURIComponent(id)}`,
      );
      const employee = result.data;
      const fullId = String(employee.employee_id || "—");
      document.getElementById("employee-detail-id").textContent = fullId;
      detailCopyIdButton.dataset.copyValue = fullId;
      document.getElementById("employee-detail-username").textContent =
        formatUsername(employee.employee_username);
      document.getElementById("employee-detail-name").textContent =
        employee.employee_name || "—";
      document.getElementById("employee-detail-role").textContent =
        employee.employee_role || "—";
      document.getElementById("employee-detail-phone").textContent =
        employee.employee_phone || "—";
      document.getElementById("employee-detail-status").textContent =
        Number(employee.is_active) === 1 ? "Aktif" : "Nonaktif";
      document.getElementById("employee-detail-created").textContent =
        employee.created_at || "—";
      document.getElementById("employee-detail-updated").textContent =
        employee.updated_at || "—";
      openModal(detailDialog);
    } catch (error) {
      notify(
        error instanceof Error ? error.message : "Detail pegawai gagal dimuat.",
        "error",
      );
    }
  }

  async function submitProfile(event) {
    event.preventDefault();
    formError.classList.add("hidden");
    saveButton.disabled = true;
    try {
      const profile = validateProfile();
      if (!editingId) {
        const password = createPasswordInput.value;
        if (byteLength(password) < 12 || byteLength(password) > 72) {
          throw new Error("Sandi awal harus 12–72 byte.");
        }
        profile.employee_password = password;
        await api("api/employees/create.php", {
          method: "POST",
          body: JSON.stringify(profile),
        });
        notify("Akun pegawai baru berhasil dibuat.", "success");
      } else {
        if (editingId === currentId && profile.employee_role !== "admin") {
          throw new Error("Anda tidak dapat menurunkan role admin sendiri.");
        }
        await api(
          `api/employees/update.php?id=${encodeURIComponent(editingId)}`,
          {
            method: "PUT",
            body: JSON.stringify(profile),
          },
        );
        notify("Perubahan profil pegawai berhasil disimpan.", "success");
      }
      closeModal(employeeDialog);
      await loadEmployees(page);
    } catch (error) {
      showError(
        formError,
        error instanceof Error ? error.message : "Data pegawai gagal disimpan.",
      );
    } finally {
      saveButton.disabled = false;
    }
  }

  async function toggleStatus(button) {
    if (button.disabled || button.dataset.id === currentId) return;
    const active = button.dataset.active === "1";
    const targetName = button.dataset.name || button.dataset.id;
    const confirmed = await askConfirm({
      title: active ? "Aktifkan akun pegawai" : "Nonaktifkan akun pegawai",
      message: active
        ? `Akun ${targetName} akan diaktifkan kembali dan dapat masuk ke sistem.`
        : `Akun ${targetName} akan dinonaktifkan dan tidak dapat masuk ke sistem.`,
      confirmLabel: active ? "Aktifkan" : "Nonaktifkan",
      tone: active ? "emerald" : "amber",
    });
    if (!confirmed) return;

    button.disabled = true;
    try {
      await api(
        `api/employees/status.php?id=${encodeURIComponent(button.dataset.id)}`,
        {
          method: "PATCH",
          body: JSON.stringify({ is_active: active }),
        },
      );
      notify(
        active
          ? `Akun ${targetName} berhasil diaktifkan.`
          : `Akun ${targetName} berhasil dinonaktifkan.`,
        "success",
      );
      await loadEmployees(page);
    } catch (error) {
      notify(
        error instanceof Error ? error.message : "Status akun gagal diubah.",
        "error",
      );
      button.disabled = false;
    }
  }

  function openPassword(button) {
    if (button.disabled || button.dataset.id === currentId) return;
    passwordForm.reset();
    passwordTargetId.value = button.dataset.id;
    passwordTarget.textContent = `Pegawai: ${button.dataset.name} (${formatShortId(button.dataset.id)})`;
    passwordError.classList.add("hidden");
    openModal(passwordDialog);
    newPasswordInput.focus();
  }

  async function submitPassword(event) {
    event.preventDefault();
    passwordError.classList.add("hidden");
    passwordSaveButton.disabled = true;
    try {
      const password = newPasswordInput.value;
      if (byteLength(password) < 12 || byteLength(password) > 72) {
        throw new Error("Sandi baru harus 12–72 byte.");
      }
      await api(
        `api/employees/password.php?id=${encodeURIComponent(passwordTargetId.value)}`,
        {
          method: "POST",
          body: JSON.stringify({ new_password: password }),
        },
      );
      closeModal(passwordDialog);
      notify(
        "Sandi diperbarui dan sesi aktif pegawai telah dicabut.",
        "success",
      );
    } catch (error) {
      showError(
        passwordError,
        error instanceof Error ? error.message : "Sandi gagal diperbarui.",
      );
    } finally {
      passwordSaveButton.disabled = false;
    }
  }

  detailCopyIdButton.addEventListener("click", async () => {
    const value = detailCopyIdButton.dataset.copyValue || "";
    if (!value || value === "—") return;
    try {
      await navigator.clipboard.writeText(value);
      notify("ID pegawai disalin ke clipboard.", "info");
    } catch {
      notify("Gagal menyalin ID pegawai.", "error");
    }
  });

  searchInput.addEventListener("input", () => {
    syncSearchClearButton();
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => loadEmployees(1), 260);
  });

  searchClearButton.addEventListener("click", () => {
    searchInput.value = "";
    syncSearchClearButton();
    loadEmployees(1);
    searchInput.focus();
  });

  confirmCancelButton.addEventListener("click", () => settleConfirm(false));
  confirmSubmitButton.addEventListener("click", () => settleConfirm(true));
  confirmDialog.addEventListener("cancel", (event) => {
    event.preventDefault();
    settleConfirm(false);
  });

  document
    .getElementById("employee-create")
    .addEventListener("click", openCreate);
  document
    .getElementById("employee-dialog-close-icon")
    ?.addEventListener("click", () => closeModal(employeeDialog));
  document
    .getElementById("employee-password-close-icon")
    ?.addEventListener("click", () => closeModal(passwordDialog));
  document
    .getElementById("employee-detail-close")
    .addEventListener("click", () => closeModal(detailDialog));
  document
    .getElementById("employee-detail-close-icon")
    .addEventListener("click", () => closeModal(detailDialog));
  document
    .getElementById("employee-cancel")
    .addEventListener("click", () => closeModal(employeeDialog));
  document
    .getElementById("employee-password-cancel")
    .addEventListener("click", () => closeModal(passwordDialog));
  employeeForm.addEventListener("submit", submitProfile);
  passwordForm.addEventListener("submit", submitPassword);
  searchForm.addEventListener("submit", (event) => {
    event.preventDefault();
    window.clearTimeout(searchTimer);
    loadEmployees(1);
  });
  activeFilter.addEventListener("change", () => loadEmployees(1));
  previousButton.addEventListener("click", () => loadEmployees(page - 1));
  nextButton.addEventListener("click", () => loadEmployees(page + 1));
  list.addEventListener("click", (event) => {
    const button = event.target.closest("button[data-action]");
    if (!button || button.disabled) return;
    if (button.dataset.action === "detail") openDetail(button.dataset.id);
    if (button.dataset.action === "edit") openEdit(button.dataset.id);
    if (button.dataset.action === "toggle") toggleStatus(button);
    if (button.dataset.action === "password") openPassword(button);
  });

  loadEmployees();
})();
