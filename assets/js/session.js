(() => {
  const button = document.getElementById("logout-button");
  if (!button) return;

  function readCookie(name) {
    const item = document.cookie
      .split("; ")
      .find((part) => part.startsWith(`${name}=`));
    return item ? decodeURIComponent(item.slice(name.length + 1)) : "";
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
        const tokenData = await tokenResponse.json();
        if (!tokenResponse.ok)
          throw new Error(
            tokenData.message || "Token keamanan gagal diperoleh.",
          );
        csrf = tokenData.csrf_token;
      }
      const response = await fetch("auth/logout.php", {
        method: "POST",
        credentials: "same-origin",
        headers: { Accept: "application/json", "X-CSRF-Token": csrf },
      });
      if (!response.ok) throw new Error("Logout gagal. Silakan coba lagi.");
      window.location.replace("login.php");
    } catch (error) {
      button.disabled = false;
      button.textContent = "Keluar";
      window.alert(error instanceof Error ? error.message : "Logout gagal.");
    }
  });
})();
