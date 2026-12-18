import { createContext, useContext, useEffect, useMemo, useState } from "react";
import { projects as fallbackProjects } from "../data/projects";
import { portfolioApi } from "../api/portfolioApi";

const ProjectsContext = createContext(null);

export function ProjectsProvider({ children }) {
  const initialProject = window.__PORTFOLIO_INITIAL_PROJECT__;
  const initialProjects = initialProject && !fallbackProjects.some((project) => project.id === initialProject.id)
    ? [initialProject, ...fallbackProjects]
    : fallbackProjects;
  const [projects, setProjects] = useState(initialProjects);
  const [loading, setLoading] = useState(true);
  const [usingFallback, setUsingFallback] = useState(false);

  useEffect(() => {
    let active = true;

    portfolioApi
      .getProjects()
      .then((result) => {
        if (!active) return;
        setProjects(result.projects);
        setUsingFallback(false);
      })
      .catch(() => {
        if (!active) return;
        setUsingFallback(true);
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, []);

  const value = useMemo(
    () => ({ projects, loading, usingFallback }),
    [projects, loading, usingFallback],
  );

  return <ProjectsContext.Provider value={value}>{children}</ProjectsContext.Provider>;
}

// eslint-disable-next-line react-refresh/only-export-components
export function useProjects() {
  const context = useContext(ProjectsContext);
  if (!context) throw new Error("useProjects must be used inside ProjectsProvider");
  return context;
}
