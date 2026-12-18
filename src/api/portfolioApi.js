const API_BASE = "/api";

async function request(path, options = {}) {
  const response = await fetch(`${API_BASE}/${path}`, {
    credentials: "same-origin",
    ...options,
    headers: {
      ...(options.body instanceof FormData ? {} : { "Content-Type": "application/json" }),
      ...options.headers,
    },
  });

  const payload = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new Error(payload.error || "Не удалось выполнить запрос");
  }

  return payload;
}

export const portfolioApi = {
  getProjects: ({ admin = false } = {}) =>
    request(`projects.php${admin ? "?admin=1" : ""}`),
  getAuth: () => request("auth.php"),
  getRates: () => request("rates.php"),
  setup: (credentials) =>
    request("auth.php", { method: "POST", body: JSON.stringify({ action: "setup", ...credentials }) }),
  login: (credentials) =>
    request("auth.php", { method: "POST", body: JSON.stringify({ action: "login", ...credentials }) }),
  logout: (csrfToken) =>
    request("auth.php", {
      method: "POST",
      headers: { "X-CSRF-Token": csrfToken },
      body: JSON.stringify({ action: "logout" }),
    }),
  saveProject: (project, csrfToken) =>
    request("projects.php", {
      method: project.id ? "PUT" : "POST",
      headers: { "X-CSRF-Token": csrfToken },
      body: JSON.stringify(project),
    }),
  deleteProject: (id, csrfToken) =>
    request("projects.php", {
      method: "DELETE",
      headers: { "X-CSRF-Token": csrfToken },
      body: JSON.stringify({ id }),
    }),
  uploadImages: (files, csrfToken) => {
    const body = new FormData();
    [...files].forEach((file) => body.append("images[]", file));
    return request("upload.php", {
      method: "POST",
      headers: { "X-CSRF-Token": csrfToken },
      body,
    });
  },
  saveRates: (profiles, csrfToken) =>
    request("rates.php", {
      method: "PUT",
      headers: { "X-CSRF-Token": csrfToken },
      body: JSON.stringify({ profiles }),
    }),
};
