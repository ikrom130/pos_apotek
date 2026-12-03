(() => {
  const rawFetch = window.fetch.bind(window);
  const lockName = "pos-apotek-refresh";

  async function readJson(response) {
    try {
      return await response.json();
    } catch {
      return null;
    }
  }

  function readCookie(name) {
    const item = document.cookie
      .split("; ")
      .find((part) => part.startsWith(`${name}=`));
    return item ? decodeURIComponent(item.slice(name.length + 1)) : "";
  }

  async function getCsrfToken() {
    const response = await rawFetch("auth/csrf-token.php", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    const data = await readJson(response);
    if (!response.ok || !data?.csrf_token)
      throw new Error(data?.message || "Token keamanan gagal diperoleh.");
    return data.csrf_token;
  }

  async function currentEmployee() {
    const response = await rawFetch("auth/me.php", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    const data = await readJson(response);
    return response.ok && data?.status === "success" ? data.employee : null;
  }

  async function refreshSession() {
    const employee = await currentEmployee();
    if (employee) return employee;

    // Tanpa Web Locks, jangan rotasi refresh token: tab lain bisa memakai token lama.
    if (!navigator.locks?.request) return null;

    return navigator.locks.request(
      lockName,
      { mode: "exclusive" },
      async () => {
        // Tab lain mungkin sudah memperbarui cookie saat kita menunggu lock.
        const current = await currentEmployee();
        if (current) return current;

        const csrf = await getCsrfToken();
        const response = await rawFetch("auth/refresh.php", {
          method: "POST",
          credentials: "same-origin",
          headers: { Accept: "application/json", "X-CSRF-Token": csrf },
        });
        const data = await readJson(response);
        if (!response.ok || data?.status !== "success") return null;

        return await currentEmployee();
      },
    );
  }

  function landingPage(employee) {
    return employee?.employee_role === "kasir"
      ? "index.php?page=sales"
      : "index.php?page=dashboard";
  }

  async function makeRequest(input, init) {
    let request = new Request(input, {
      ...init,
      credentials: init?.credentials ?? "same-origin",
    });
    const method = request.method.toUpperCase();
    if (!["POST", "PUT", "PATCH", "DELETE"].includes(method)) return request;

    let csrf = readCookie("csrf_token");
    if (!csrf) csrf = await getCsrfToken();
    const headers = new Headers(request.headers);
    headers.set("X-CSRF-Token", csrf);
    request = new Request(request, { headers });
    return request;
  }

  async function apiFetch(input, init) {
    const request = await makeRequest(input, init);
    const url = new URL(request.url, window.location.href);
    if (!/(^|\/)api\//.test(url.pathname)) return rawFetch(request);

    const response = await rawFetch(request.clone());
    if (response.status !== 401) return response;

    const employee = await refreshSession().catch(() => null);
    if (!employee) {
      window.location.replace("login.php?reason=session");
      return response;
    }

    // Rebuild the request so mutating calls use the CSRF cookie rotated by refresh.
    const retry = await makeRequest(input, init);
    return rawFetch(retry);
  }

  window.fetch = apiFetch;

  window.posAuth = {
    apiFetch,
    getCsrfToken,
    landingPage,
    restoreSession: refreshSession,
  };
})();
