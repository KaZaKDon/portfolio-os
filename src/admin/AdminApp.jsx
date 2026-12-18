import { useCallback, useEffect, useMemo, useState } from "react";
import { portfolioApi } from "../api/portfolioApi";
import "./admin.css";

const emptyProject = {
  id: "",
  slug: "",
  title: "",
  shortDescription: "",
  description: "",
  seoTitle: "",
  seoDescription: "",
  imageAlt: "",
  stackText: "",
  featuresText: "",
  preview: "",
  screenshots: [],
  demoUrl: "",
  githubUrl: "",
  published: true,
  order: 0,
};

const rateProfiles = [
  { key: "junior", label: "Junior" },
  { key: "middle", label: "Middle" },
  { key: "senior", label: "Senior" },
];

const rateComplexities = [
  { key: "simple", label: "Простая" },
  { key: "medium", label: "Средняя" },
  { key: "hard", label: "Сложная" },
  { key: "pro", label: "Pro" },
];

function projectToForm(project) {
  return {
    ...emptyProject,
    ...project,
    stackText: (project.stack || []).join(", "),
    featuresText: (project.features || []).join("\n"),
    screenshots: project.screenshots || [],
  };
}

function AuthScreen({ mode, busy, error, onSubmit }) {
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [confirmation, setConfirmation] = useState("");
  const [setupKey, setSetupKey] = useState("");
  const isSetup = mode === "setup";

  function handleSubmit(event) {
    event.preventDefault();
    onSubmit({ username, password, confirmation, setupKey });
  }

  return (
    <main className="admin-auth-shell">
      <form className="admin-auth-card" onSubmit={handleSubmit}>
        <div className="admin-brand">VKazakDon Portfolio</div>
        <h1>{isSetup ? "Первичная настройка" : "Вход в админку"}</h1>
        <p>
          {isSetup
            ? "Создайте владельца админки. Сделать это нужно сразу после загрузки сайта."
            : "Введите данные администратора для управления проектами."}
        </p>

        {error && <div className="admin-alert admin-alert--error">{error}</div>}

        <label>
          Логин
          <input
            value={username}
            onChange={(event) => setUsername(event.target.value)}
            autoComplete="username"
            required
            minLength={3}
          />
        </label>

        <label>
          Пароль
          <input
            type="password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            autoComplete={isSetup ? "new-password" : "current-password"}
            required
            minLength={isSetup ? 12 : 1}
          />
        </label>

        {isSetup && (
          <>
            <label>
              Повторите пароль
              <input
                type="password"
                value={confirmation}
                onChange={(event) => setConfirmation(event.target.value)}
                autoComplete="new-password"
                required
                minLength={12}
              />
            </label>
            <label>
              Одноразовый ключ установки
              <input
                type="password"
                value={setupKey}
                onChange={(event) => setSetupKey(event.target.value)}
                autoComplete="off"
                required
              />
            </label>
          </>
        )}

        <button className="admin-primary" type="submit" disabled={busy}>
          {busy ? "Подождите…" : isSetup ? "Создать администратора" : "Войти"}
        </button>
        <a href="/">← Вернуться в портфолио</a>
      </form>
    </main>
  );
}

function ProjectEditor({ project, csrfToken, onCancel, onSaved }) {
  const [form, setForm] = useState(() => projectToForm(project));
  const [busy, setBusy] = useState(false);
  const [uploading, setUploading] = useState(false);
  const [error, setError] = useState("");
  const isNew = !project.id;

  function setField(field, value) {
    setForm((current) => ({ ...current, [field]: value }));
  }

  async function upload(files) {
    if (!files?.length) return;
    setUploading(true);
    setError("");
    try {
      const result = await portfolioApi.uploadImages(files, csrfToken);
      setForm((current) => ({
        ...current,
        preview: current.preview || result.images[0]?.url || "",
        screenshots: [...current.screenshots, ...result.images.map((image) => image.url)],
      }));
    } catch (uploadError) {
      setError(uploadError.message);
    } finally {
      setUploading(false);
    }
  }

  function removeScreenshot(url) {
    setForm((current) => ({
      ...current,
      preview: current.preview === url ? "" : current.preview,
      screenshots: current.screenshots.filter((item) => item !== url),
    }));
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setBusy(true);
    setError("");

    const payload = {
      ...form,
      id: project.id || undefined,
      stack: form.stackText.split(",").map((item) => item.trim()).filter(Boolean),
      features: form.featuresText.split("\n").map((item) => item.trim()).filter(Boolean),
      order: Number(form.order) || 0,
    };
    delete payload.stackText;
    delete payload.featuresText;

    try {
      await portfolioApi.saveProject(payload, csrfToken);
      onSaved();
    } catch (saveError) {
      setError(saveError.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <form className="project-editor" onSubmit={handleSubmit}>
      <div className="admin-section-head">
        <div>
          <span className="admin-eyebrow">{isNew ? "Новый проект" : "Редактирование"}</span>
          <h2>{isNew ? "Добавление проекта" : form.title}</h2>
        </div>
        <button className="admin-secondary" type="button" onClick={onCancel}>Закрыть</button>
      </div>

      {error && <div className="admin-alert admin-alert--error">{error}</div>}

      <div className="admin-form-grid">
        <label className="admin-field--wide">
          Название проекта *
          <input value={form.title} onChange={(e) => setField("title", e.target.value)} required />
        </label>

        <label className="admin-field--wide">
          Адрес SEO-страницы
          <input
            value={form.slug}
            onChange={(e) => setField("slug", e.target.value)}
            placeholder="gostudy или kazachiy-krug"
            pattern="[a-z0-9-]*"
          />
          <small>Латиница, цифры и дефисы. Если оставить пустым, адрес создастся из названия.</small>
        </label>

        <label>
          Порядок показа
          <input type="number" min="0" value={form.order} onChange={(e) => setField("order", e.target.value)} />
        </label>

        <label className="admin-check">
          <input type="checkbox" checked={form.published} onChange={(e) => setField("published", e.target.checked)} />
          Опубликован
        </label>

        <label className="admin-field--wide">
          Короткое описание *
          <textarea rows="3" value={form.shortDescription} onChange={(e) => setField("shortDescription", e.target.value)} required />
        </label>

        <label className="admin-field--wide">
          Полное описание
          <textarea rows="5" value={form.description} onChange={(e) => setField("description", e.target.value)} />
        </label>

        <div className="admin-field--wide seo-fields">
          <strong>SEO проекта</strong>
          <span>Пустые поля автоматически заполнятся из названия и короткого описания.</span>
          <label>
            SEO-заголовок
            <input maxLength="80" value={form.seoTitle} onChange={(e) => setField("seoTitle", e.target.value)} placeholder={`${form.title || "Название"} — проект Дмитрия Внукова`} />
          </label>
          <label>
            SEO-описание
            <textarea maxLength="200" rows="3" value={form.seoDescription} onChange={(e) => setField("seoDescription", e.target.value)} />
          </label>
          <label>
            Описание главного изображения
            <input maxLength="200" value={form.imageAlt} onChange={(e) => setField("imageAlt", e.target.value)} placeholder={`Главный экран проекта ${form.title || ""}`} />
          </label>
        </div>

        <label className="admin-field--wide">
          Технологии через запятую
          <input value={form.stackText} onChange={(e) => setField("stackText", e.target.value)} placeholder="React, Node.js, PostgreSQL" />
        </label>

        <label className="admin-field--wide">
          Возможности проекта — каждая с новой строки
          <textarea rows="6" value={form.featuresText} onChange={(e) => setField("featuresText", e.target.value)} />
        </label>

        <label>
          Ссылка на сайт
          <input type="url" value={form.demoUrl} onChange={(e) => setField("demoUrl", e.target.value)} placeholder="https://example.ru" />
        </label>

        <label>
          Ссылка на GitHub
          <input type="url" value={form.githubUrl} onChange={(e) => setField("githubUrl", e.target.value)} placeholder="https://github.com/..." />
        </label>

        <div className="admin-field--wide image-manager">
          <div className="image-manager__head">
            <div>
              <strong>Изображения проекта</strong>
              <span>JPEG, PNG или WebP, до 8 МБ каждое</span>
            </div>
            <label className="admin-upload">
              {uploading ? "Загрузка…" : "Добавить изображения"}
              <input type="file" accept="image/jpeg,image/png,image/webp" multiple disabled={uploading} onChange={(e) => upload(e.target.files)} />
            </label>
          </div>

          {form.screenshots.length === 0 ? (
            <div className="image-manager__empty">Изображения пока не добавлены</div>
          ) : (
            <div className="image-grid">
              {form.screenshots.map((url) => (
                <div className={`image-card ${form.preview === url ? "is-preview" : ""}`} key={url}>
                  <img src={url} alt="Скриншот проекта" />
                  <div className="image-card__actions">
                    <button type="button" onClick={() => setField("preview", url)}>
                      {form.preview === url ? "Главное" : "Сделать главным"}
                    </button>
                    <button type="button" className="danger-link" onClick={() => removeScreenshot(url)}>Убрать</button>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>

      <div className="admin-form-actions">
        <button className="admin-primary" type="submit" disabled={busy || uploading}>
          {busy ? "Сохраняем…" : "Сохранить проект"}
        </button>
        <button className="admin-secondary" type="button" onClick={onCancel}>Отмена</button>
      </div>
    </form>
  );
}

function RatesEditor({ rates, csrfToken, onSaved }) {
  const [profiles, setProfiles] = useState(() => structuredClone(rates.profiles));
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  function setRate(profile, complexity, value) {
    setProfiles((current) => ({
      ...current,
      [profile]: {
        ...current[profile],
        [complexity]: value,
      },
    }));
    setSuccess("");
  }

  async function handleSubmit(event) {
    event.preventDefault();
    setBusy(true);
    setError("");
    setSuccess("");

    const normalized = Object.fromEntries(
      rateProfiles.map(({ key: profile }) => [
        profile,
        Object.fromEntries(
          rateComplexities.map(({ key: complexity }) => [
            complexity,
            Math.max(0, Math.round(Number(profiles[profile][complexity]) || 0)),
          ]),
        ),
      ]),
    );

    try {
      const result = await portfolioApi.saveRates(normalized, csrfToken);
      setProfiles(structuredClone(result.profiles));
      setSuccess("Ставки сохранены. Калькулятор получит их при следующем открытии страницы.");
      onSaved(result);
    } catch (saveError) {
      setError(saveError.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <form className="admin-panel rates-editor" onSubmit={handleSubmit}>
      <div className="admin-section-head">
        <div>
          <span className="admin-eyebrow">Калькулятор стоимости</span>
          <h1>Ставки разработчиков</h1>
        </div>
        <button className="admin-primary" type="submit" disabled={busy}>
          {busy ? "Сохраняем…" : "Сохранить ставки"}
        </button>
      </div>

      <p className="rates-description">
        Стоимость одного экрана в зависимости от уровня разработчика и сложности. Изменения применяются ко всем новым расчётам.
      </p>

      {error && <div className="admin-alert admin-alert--error">{error}</div>}
      {success && <div className="admin-alert admin-alert--success">{success}</div>}

      <div className="rates-table-wrap">
        <table className="rates-table">
          <thead>
            <tr>
              <th>Уровень</th>
              {rateComplexities.map(({ key, label }) => <th key={key}>{label}</th>)}
            </tr>
          </thead>
          <tbody>
            {rateProfiles.map(({ key: profile, label }) => (
              <tr key={profile}>
                <th>{label}</th>
                {rateComplexities.map(({ key: complexity }) => (
                  <td key={complexity}>
                    <div className="rate-input">
                      <input
                        type="number"
                        min="0"
                        max="10000000"
                        step="100"
                        value={profiles[profile][complexity]}
                        onChange={(event) => setRate(profile, complexity, event.target.value)}
                        aria-label={`${label}, ${complexity}`}
                        required
                      />
                      <span>₽</span>
                    </div>
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <div className="rates-hint">
        Проверка не позволит случайно поставить сложный экран дешевле простого или Junior дороже Senior.
      </div>
    </form>
  );
}

export default function AdminApp() {
  const [auth, setAuth] = useState({ loading: true, authenticated: false, setupRequired: false, csrfToken: "" });
  const [projects, setProjects] = useState([]);
  const [rates, setRates] = useState(null);
  const [section, setSection] = useState("projects");
  const [editing, setEditing] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const sortedProjects = useMemo(() => [...projects].sort((a, b) => a.order - b.order), [projects]);

  const refreshProjects = useCallback(async () => {
    const result = await portfolioApi.getProjects({ admin: true });
    setProjects(result.projects);
  }, []);

  const refreshRates = useCallback(async () => {
    const result = await portfolioApi.getRates();
    setRates(result);
  }, []);

  const refreshAdminData = useCallback(async () => {
    await Promise.all([refreshProjects(), refreshRates()]);
  }, [refreshProjects, refreshRates]);

  useEffect(() => {
    portfolioApi.getAuth()
      .then(async (result) => {
        setAuth({ loading: false, ...result });
        if (result.authenticated) await refreshAdminData();
      })
      .catch((loadError) => {
        setAuth((current) => ({ ...current, loading: false }));
        setError(loadError.message);
      });
  }, [refreshAdminData]);

  async function authenticate(credentials) {
    setBusy(true);
    setError("");
    try {
      const result = auth.setupRequired
        ? await portfolioApi.setup(credentials)
        : await portfolioApi.login(credentials);
      setAuth({ loading: false, ...result });
      await refreshAdminData();
    } catch (authError) {
      setError(authError.message);
    } finally {
      setBusy(false);
    }
  }

  async function logout() {
    await portfolioApi.logout(auth.csrfToken);
    setAuth({ loading: false, authenticated: false, setupRequired: false, csrfToken: "" });
    setProjects([]);
    setRates(null);
  }

  async function deleteProject(project) {
    if (!window.confirm(`Удалить проект «${project.title}»? Изображения на сервере останутся.`)) return;
    setError("");
    try {
      await portfolioApi.deleteProject(project.id, auth.csrfToken);
      await refreshProjects();
    } catch (deleteError) {
      setError(deleteError.message);
    }
  }

  if (auth.loading) return <div className="admin-loading">Загружаем админку…</div>;

  if (!auth.authenticated) {
    return <AuthScreen mode={auth.setupRequired ? "setup" : "login"} busy={busy} error={error} onSubmit={authenticate} />;
  }

  return (
    <div className="admin-shell">
      <header className="admin-header">
        <div>
          <span>VKazakDon Portfolio</span>
          <strong>Панель управления</strong>
        </div>
        <nav>
          <button
            type="button"
            className={section === "projects" ? "is-active" : ""}
            onClick={() => { setSection("projects"); setEditing(null); }}
          >
            Проекты
          </button>
          <button
            type="button"
            className={section === "rates" ? "is-active" : ""}
            onClick={() => { setSection("rates"); setEditing(null); }}
          >
            Калькулятор
          </button>
          <a href="/" target="_blank" rel="noreferrer">Открыть портфолио ↗</a>
          <button type="button" onClick={logout}>Выйти</button>
        </nav>
      </header>

      <main className="admin-main">
        {section === "rates" ? (
          rates
            ? <RatesEditor rates={rates} csrfToken={auth.csrfToken} onSaved={setRates} />
            : <div className="admin-panel admin-loading-panel">Загружаем ставки…</div>
        ) : editing ? (
          <ProjectEditor
            project={editing}
            csrfToken={auth.csrfToken}
            onCancel={() => setEditing(null)}
            onSaved={async () => { await refreshProjects(); setEditing(null); }}
          />
        ) : (
          <section className="admin-panel">
            <div className="admin-section-head">
              <div>
                <span className="admin-eyebrow">Портфолио</span>
                <h1>Проекты <small>{projects.length}</small></h1>
              </div>
              <button className="admin-primary" type="button" onClick={() => setEditing(emptyProject)}>+ Добавить проект</button>
            </div>

            {error && <div className="admin-alert admin-alert--error">{error}</div>}

            <div className="admin-project-list">
              {sortedProjects.map((project) => (
                <article className="admin-project-row" key={project.id}>
                  <div className="admin-project-thumb">
                    {project.preview ? <img src={project.preview} alt="" /> : <span>Нет фото</span>}
                  </div>
                  <div className="admin-project-info">
                    <div>
                      <h2>{project.title}</h2>
                      <span className={project.published ? "status-live" : "status-draft"}>
                        {project.published ? "Опубликован" : "Черновик"}
                      </span>
                    </div>
                    <p>{project.shortDescription}</p>
                    <small>Позиция: {project.order}</small>
                  </div>
                  <div className="admin-project-actions">
                    <button type="button" onClick={() => setEditing(project)}>Изменить</button>
                    <button type="button" className="danger-link" onClick={() => deleteProject(project)}>Удалить</button>
                  </div>
                </article>
              ))}
            </div>
          </section>
        )}
      </main>
    </div>
  );
}
