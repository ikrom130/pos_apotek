(() => {
  const form = document.getElementById("login-form");
  const usernameInput = document.getElementById("username");
  const passwordInput = document.getElementById("password");
  const submitButton = document.getElementById("login-submit");
  const message = document.getElementById("login-message");
  if (!form || !usernameInput || !passwordInput || !submitButton || !message)
  {
    return;
  }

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

  async function json(response) {
    try {
      return await response.json();
    } catch {
      throw new Error("Respons server tidak dapat dibaca.");
    }
  }

  async function getCsrf() {
    const response = await fetch("auth/csrf-token.php", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    const data = await json(response);
    if (!response.ok || !data.csrf_token)
      throw new Error(data.message || "Token keamanan gagal diperoleh.");
    return data.csrf_token;
  }

  async function destinationForCurrentEmployee() {
    const response = await fetch("auth/me.php", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });

    const data = await json(response);

    if (!response.ok || data.status !== "success")
      throw new Error(data.message || "Sesi tidak berlaku.");

    return data.employee?.employee_role === "kasir"
      ? "index.php?page=sales"
      : "index.php?page=dashboard";
  }

  async function restoreSession() {
    const csrf = await getCsrf();
    const response = await fetch("auth/refresh.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { Accept: "application/json", "X-CSRF-Token": csrf },
    });

    if (!response.ok) return false;

    const data = await json(response);

    if (data.status !== "success") return false;

    window.location.replace(await destinationForCurrentEmployee());
    return true;
  }

  const restoreReady = restoreSession().catch(() => false);

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    if (await restoreReady) return;

    message.classList.add("hidden");
    const username = usernameInput.value.trim();
    const password = passwordInput.value;

    if (!username || !password) {
      showMessage("Username dan kata sandi wajib diisi.");
      return;
    }

    submitButton.disabled = true;
    submitButton.textContent = "Memeriksa...";
    try {
      const csrf = await getCsrf();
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

      const data = await json(response);

      if (!response.ok || data.status !== "success")
        throw new Error(data.message || "Login gagal.");

      window.location.replace(
        data.employee?.employee_role === "kasir"
          ? "index.php?page=sales"
          : "index.php?page=dashboard",
      );
    } catch (error) {
      showMessage(error instanceof Error ? error.message : "Login gagal.");
      submitButton.disabled = false;
      submitButton.textContent = "Masuk";
    }
  });
})();
