const HOME_TITLE = "Дмитрий Внуков — Fullstack JavaScript-разработчик";

export function setProjectBrowserTitle(project) {
  document.title = project.seoTitle || `${project.title} — проект Дмитрия Внукова`;
}

export function setHomeBrowserTitle() {
  document.title = HOME_TITLE;
}
