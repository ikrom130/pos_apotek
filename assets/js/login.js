(() => {
  const form = document.getElementById("login-form");
  const usernameInput = document.getElementById("username");
  const passwordInput = document.getElementById("password");
  const togglePasswordBtn = document.getElementById("toggle-password");
  const passwordTooltip = document.getElementById("password-tooltip");
  const eyeOpen = document.getElementById("eye-open");
  const eyeClosed = document.getElementById("eye-closed");
  const capsWarning = document.getElementById("caps-warning");
  const submitButton = document.getElementById("login-submit");
  const submitSpinner = document.getElementById("submit-spinner");
  const submitText = document.getElementById("submit-text");
  const messageBox = document.getElementById("login-message");
  const messageText = document.getElementById("login-message-text");
  const sessionLoader = document.getElementById("session-loader");

  if (
    !form ||
    !usernameInput ||
    !passwordInput ||
    !submitButton ||
    !messageBox ||
    !window.posAuth
  ) {
    sessionLoader?.remove();
    return;
  }

  // Toggle Lihat/Sembunyikan Kata Sandi + Tooltip
  togglePasswordBtn?.addEventListener("click", () => {
    const isPassword = passwordInput.type === "password";
    const nextLabel = isPassword
      ? "Sembunyikan kata sandi"
      : "Tampilkan kata sandi";

    passwordInput.type = isPassword ? "text" : "password";
    eyeOpen?.classList.toggle("hidden", isPassword);
    eyeClosed?.classList.toggle("hidden", !isPassword);
    togglePasswordBtn.setAttribute("aria-label", nextLabel);
    togglePasswordBtn.setAttribute("data-tooltip", nextLabel);
    if (passwordTooltip?.firstChild) {
      passwordTooltip.firstChild.textContent = nextLabel;
    }
  });

  // Deteksi Caps Lock saat mengetik password
  passwordInput.addEventListener("keyup", (e) => {
    if (e.getModifierState && capsWarning) {
      capsWarning.classList.toggle("hidden", !e.getModifierState("CapsLock"));
    }
  });

  function showMessage(text, type = "error") {
    if (messageText) {
      messageText.textContent = text;
    } else {
      messageBox.textContent = text;
    }
    messageBox.classList.remove(
      "hidden",
      "border-emerald-200",
      "bg-emerald-50",
      "text-emerald-800",
      "border-red-200",
      "bg-red-50",
      "text-red-800",
    );

    if (type === "success") {
      messageBox.classList.add(
        "border-emerald-200",
        "bg-emerald-50",
        "text-emerald-800",
      );
    } else {
      messageBox.classList.add("border-red-200", "bg-red-50", "text-red-800");
    }
  }

  function setLoading(isLoading) {
    submitButton.disabled = isLoading;
    submitSpinner?.classList.toggle("hidden", !isLoading);
    if (submitText) {
      submitText.textContent = isLoading ? "Memeriksa..." : "Masuk";
    } else {
      submitButton.textContent = isLoading ? "Memeriksa..." : "Masuk";
    }
  }

  async function readJson(response) {
    try {
      return await response.json();
    } catch {
      throw new Error("Server mengirim respons yang tidak dapat dibaca.");
    }
  }

  function loginError(response, data) {
    if (response.status === 401)
      return "Username atau kata sandi tidak cocok. Periksa kembali lalu coba lagi.";
    if (response.status === 403)
      return (
        data?.message ||
        "Token keamanan tidak valid atau kedaluwarsa. Muat ulang halaman lalu coba lagi."
      );
    if (response.status === 422)
      return data?.message || "Format username atau kata sandi tidak valid.";
    if (response.status === 429) {
      const seconds = Number(response.headers.get("Retry-After")) || 900;
      const minutes = Math.max(1, Math.ceil(seconds / 60));
      return `Terlalu banyak percobaan login. Tunggu sekitar ${minutes} menit sebelum mencoba lagi.`;
    }
    if (response.status >= 500)
      return "Layanan login sedang mengalami gangguan. Coba lagi beberapa saat nanti.";
    return (
      data?.message ||
      "Login tidak dapat diproses. Periksa data lalu coba lagi."
    );
  }

  const query = new URLSearchParams(window.location.search);
  if (query.get("reason") === "session") {
    showMessage(
      navigator.locks?.request
        ? "Sesi Anda berakhir atau tidak valid. Silakan masuk kembali."
        : "Sesi berakhir. Browser ini tidak mendukung pemulihan sesi aman; silakan masuk kembali.",
    );
  }

  const restoreReady = window.posAuth
    .restoreSession()
    .then((employee) => {
      if (!employee) return false;
      window.location.replace(window.posAuth.landingPage(employee));
      return true;
    })
    .catch(() => false)
    .finally(() => {
      if (sessionLoader) {
        sessionLoader.classList.add("opacity-0", "pointer-events-none");
        setTimeout(() => sessionLoader.remove(), 300);
      }
    });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (await restoreReady) return;
    messageBox.classList.add("hidden");

    const username = usernameInput.value.trim();
    const password = passwordInput.value;

    if (!username) {
      showMessage("Username wajib diisi.");
      usernameInput.focus();
      return;
    }
    if (!password) {
      showMessage("Kata sandi wajib diisi.");
      passwordInput.focus();
      return;
    }
    if (!/^[a-zA-Z0-9._-]{3,50}$/.test(username)) {
      showMessage(
        "Username harus 3–50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.",
      );
      usernameInput.focus();
      return;
    }

    setLoading(true);
    try {
      const csrf = await window.posAuth.getCsrfToken();
      const response = await fetch("auth/login-process.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          "X-CSRF-Token": csrf,
        },
        body: JSON.stringify({ username, password }),
      });
      const data = await readJson(response);
      if (!response.ok || data.status !== "success") {
        throw new Error(loginError(response, data));
      }

      showMessage("Berhasil masuk! Mengalihkan ke dasbor...", "success");
      window.location.replace(window.posAuth.landingPage(data.employee));
    } catch (error) {
      showMessage(
        error instanceof TypeError
          ? "Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi."
          : error instanceof Error
            ? error.message
            : "Login gagal diproses.",
      );
      setLoading(false);
    }
  });
})();
