(() => {
  const button = document.getElementById("logout-button");
  if (!button) return;

  function readCookie(name) {
    const item = document.cookie
      .split("; ")
      .find((part) => part.startsWith(`${name}=`));
    return item ? decodeURIComponent(item.slice(name.length + 1)) : "";
  }

  async function readJson(response) {
    try {
      return await response.json();
    } catch {
      return null;
    }
  }

  button.addEventListener("click", async () => {
    button.disabled = true;
    button.textContent = "Keluar...";
    try {
      let csrf = readCookie("csrf_token");
      if (!csrf) {
        const tokenResponse = await fetch("auth/csrf-token.php", {
          credentials: "same-origin",
        });
        const tokenData = await readJson(tokenResponse);
        if (!tokenResponse.ok || !tokenData?.csrf_token) {
          throw new Error(
            tokenData?.message ||
              "Server gagal menyiapkan token keamanan. Coba lagi.",
          );
        }
        csrf = tokenData.csrf_token;
      }

      const response = await fetch("auth/logout.php", {
        method: "POST",
        credentials: "same-origin",
        headers: { Accept: "application/json", "X-CSRF-Token": csrf },
      });
      const data = await readJson(response);
      if (response.status === 403) {
        throw new Error(
          data?.message ||
            "Token keamanan tidak valid atau kedaluwarsa. Muat ulang halaman lalu coba lagi.",
        );
      }
      if (response.status >= 500) {
        throw new Error(
          "Server tidak dapat menyelesaikan logout. Coba lagi beberapa saat.",
        );
      }
      if (!response.ok) {
        throw new Error(
          data?.message || "Logout ditolak. Muat ulang halaman lalu coba lagi.",
        );
      }
      window.location.replace("login.php");
    } catch (error) {
      button.disabled = false;
      button.textContent = "Keluar";
      window.alert(
        error instanceof TypeError
          ? "Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi."
          : error instanceof Error
            ? error.message
            : "Logout gagal diproses.",
      );
    }
  });
})();
