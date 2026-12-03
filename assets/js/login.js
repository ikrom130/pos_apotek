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
  ) {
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

  async function readJson(response) {
    try {
      return await response.json();
    } catch {
      throw new Error("Respons server tidak dapat dibaca.");
    }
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
      showMessage("Username dan kata sandi wajib diisi.");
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
      if (!response.ok || data.status !== "success") {
        throw new Error(data.message || "Login gagal.");
      }
      window.location.replace(window.posAuth.landingPage(data.employee));
    } catch (error) {
      showMessage(error instanceof Error ? error.message : "Login gagal.");
      submitButton.disabled = false;
      submitButton.textContent = "Masuk";
    }
  });
})();
