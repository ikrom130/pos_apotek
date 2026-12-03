(() => {
  const form = document.getElementById("login-form");
  const usernameInput = document.getElementById("username");
  const passwordInput = document.getElementById("password");
  const submitButton = document.getElementById("login-submit");
  const message = document.getElementById("login-message");
  if (
    !form ||
    !usernameInput ||
    !passwordInput ||
    !submitButton ||
    !message ||
    !window.posAuth
  )
    return;

  function showMessage(text) {
    message.textContent = text;
    message.classList.remove(
      "hidden",
      "border-emerald-200",
      "bg-emerald-50",
      "text-emerald-800",
    );
    message.classList.add("border-red-200", "bg-red-50", "text-red-800");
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
    .catch(() => false);

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (await restoreReady) return;
    message.classList.add("hidden");

    const username = usernameInput.value.trim();
    const password = passwordInput.value;
    if (!username || !password) {
      showMessage(
        !username ? "Username wajib diisi." : "Kata sandi wajib diisi.",
      );
      return;
    }
    if (!/^[a-zA-Z0-9._-]{3,50}$/.test(username)) {
      showMessage(
        "Username harus 3–50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.",
      );
      return;
    }

    submitButton.disabled = true;
    submitButton.textContent = "Memeriksa...";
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
      if (!response.ok || data.status !== "success")
        throw new Error(loginError(response, data));
      window.location.replace(window.posAuth.landingPage(data.employee));
    } catch (error) {
      showMessage(
        error instanceof TypeError
          ? "Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi."
          : error instanceof Error
            ? error.message
            : "Login gagal diproses.",
      );
      submitButton.disabled = false;
      submitButton.textContent = "Masuk";
    }
  });
})();
