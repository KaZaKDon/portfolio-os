import "./project-window.css";
import { useProjects } from "../../../context/ProjectsContext";

export default function ProjectsWindow({ onOpenProject }) {
    const { projects, loading, usingFallback } = useProjects();

    const handleOpenProject = (project) => {
        onOpenProject?.(project);
    };

    return (
        <div className="projects-window">
            <h1 className="pw-projects-title">Проекты</h1>
            <div className="pw-projects-sub">
                {loading ? "Загружаем проекты…" : "Основные проекты портфолио"}
            </div>

            {usingFallback && (
                <div className="projects-notice" role="status">
                    Показана встроенная копия проектов. Серверное обновление временно недоступно.
                </div>
            )}

            <div className="projects-list">
                {projects.map((project) => (
                    <article className="project-card" key={project.id}>
                        {project.preview ? (
                            <img
                                src={project.preview}
                                className="project-preview"
                                alt={project.imageAlt || `Главный экран проекта ${project.title}`}
                                loading="lazy"
                                decoding="async"
                            />
                        ) : (
                            <div className="project-preview project-preview--empty">
                                Нет preview
                            </div>
                        )}

                        <div className="project-card-head">
                            <h2 className="project-card-title">
                                {project.title}
                            </h2>

                            <div className="project-card-tags">
                                {project.stack?.map((tag) => (
                                    <span key={tag}>{tag}</span>
                                ))}
                            </div>
                        </div>

                        <div className="project-card-text">
                            {project.shortDescription}
                        </div>

                        <div className="project-card-actions">
                            <a
                                className="project-btn primary"
                                href={`/projects/${project.slug || project.id}/`}
                                onClick={(event) => {
                                    event.preventDefault();
                                    handleOpenProject(project);
                                }}
                            >
                                Открыть
                            </a>

                            {project.demoUrl && (
                                <a
                                    href={project.demoUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="project-btn"
                                >
                                    Demo
                                </a>
                            )}

                            {project.githubUrl && (
                                <a
                                    href={project.githubUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="project-btn"
                                >
                                    GitHub
                                </a>
                            )}
                        </div>
                    </article>
                ))}
            </div>
        </div>
    );
}
