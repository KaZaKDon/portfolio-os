import seedProjects from "./projects.seed.json";

// Встроенная копия нужна для локального preview и на случай временной
// недоступности PHP API. На рабочем сайте данные приходят из админки.
export const projects = seedProjects;
