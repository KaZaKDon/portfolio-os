import { useEffect, useMemo, useReducer } from "react";
import Window from "../../components/Window/Window";
import Taskbar from "../../components/Taskbar/Taskbar";
import StartMenu from "../../components/StartMenu/StartMenu";
import DesktopIcons from "./components/DesktopIcons";

import { initialDesktopState, WINDOW_TYPES } from "./desktopState";
import { desktopReducer, DesktopActions } from "./desktopReducer";

import ProfileWindow from "./windows/ProfileWindow";
import ResumeWindow from "./windows/ResumeWindow";
import ContactWindow from "./windows/ContactWindow";
import ProjectsWindow from "./windows/ProjectsWindow";
import ProjectGallery from "./components/ProjectGallery";
import { setHomeBrowserTitle, setProjectBrowserTitle } from "../../seo/browserSeo";

import "./desktop.css";

function WelcomeContent({ onOpenProjects, onOpenResume, onOpenContact }) {
    return (
        <div className="welcome">
            <div className="w-top">
                <h1 className="w-title">Дмитрий Внуков — Fullstack-разработчик</h1>
                <div className="w-role">Fullstack JavaScript-разработчик</div>
                <div className="w-sub">React + Node.js • Приложения реального времени • Удалённая работа</div>
                <div className="w-badge">🟢 Доступен для удалённой работы</div>
            </div>

            <div className="w-actions">
                <button className="primary" onClick={onOpenProjects}>Проекты</button>
                <button onClick={onOpenResume}>Резюме</button>
                <button onClick={onOpenContact}>Контакт</button>
            </div>

            <div className="w-footer">
                Лучше всего начать с раздела «Проекты». Если вам нужны контакты — откройте раздел «Контакты».
            </div>
        </div>
    );
}

export default function Desktop() {
    const [state, dispatch] = useReducer(desktopReducer, null, initialDesktopState);

    const windows = useMemo(() => {
        return Object.values(state.windowsById)
            .filter((w) => w.isOpen)
            .sort((a, b) => a.z - b.z);
    }, [state.windowsById]);

    const visibleWindows = windows.filter((w) => !w.isMinimized);

    function openWindow(windowSpec) {
        dispatch({ type: DesktopActions.OPEN_WINDOW, windowSpec });
    }

    function handleSelectWindow(id) {
        const w = state.windowsById[id];
        if (!w) return;

        if (w.isMinimized) {
            dispatch({ type: DesktopActions.TOGGLE_MINIMIZE, id });
        }

        dispatch({ type: DesktopActions.FOCUS_WINDOW, id });
    }

    function openProjects() {
        openWindow({
            type: WINDOW_TYPES.PROJECTS,
            title: "Проекты",
            icon: "projects",
            x: 180,
            y: 90,
            w: 760,
            h: 560,
            singletonKey: "PROJECTS",
        });
    }

    function openProject(project) {
        const slug = project.slug || project.id;
        const path = `/projects/${slug}/`;
        if (window.location.pathname !== path) {
            window.history.pushState({ projectId: project.id }, "", path);
        }
        setProjectBrowserTitle(project);
        openWindow({
            type: WINDOW_TYPES.PROJECT,
            title: project.title,
            icon: "project",
            x: 240,
            y: 120,
            w: 720,
            h: 720,
            singletonKey: `PROJECT_${project.id}`,
            payload: { project },
        });
    }

    function openResume() {
        openWindow({
            type: WINDOW_TYPES.RESUME,
            title: "Резюме",
            icon: "resume",
            x: 280,
            y: 160,
            w: 720,
            h: 560,
            singletonKey: "RESUME",
        });
    }

    function openContact() {
        openWindow({
            type: WINDOW_TYPES.CONTACT,
            title: "Контакты",
            icon: "contact",
            x: 320,
            y: 190,
            w: 520,
            h: 340,
            singletonKey: "CONTACT",
        });
    }

    function openProfile(tab = "system") {
        openWindow({
            type: WINDOW_TYPES.PROFILE,
            title: "About Dmitry",
            icon: "profile",
            x: 260,
            y: 140,
            w: 640,
            h: 500,
            singletonKey: "PROFILE",
            payload: { tab },
        });
    }

    useEffect(() => {
        function onKeyDown(e) {
            if (e.key === "Escape") {
                dispatch({ type: DesktopActions.CLOSE_ALL_MENUS });
            }
        }

        window.addEventListener("keydown", onKeyDown);
        const reloadOnHistoryNavigation = () => window.location.reload();
        window.addEventListener("popstate", reloadOnHistoryNavigation);
        return () => {
            window.removeEventListener("keydown", onKeyDown);
            window.removeEventListener("popstate", reloadOnHistoryNavigation);
        };
    }, []);

    function closeWindow(win) {
        dispatch({ type: DesktopActions.CLOSE_WINDOW, id: win.id });
        if (win.type === WINDOW_TYPES.PROJECT && window.location.pathname.startsWith("/projects/")) {
            if (window.__PORTFOLIO_INITIAL_PROJECT__) {
                window.location.assign("/");
                return;
            }
            window.history.pushState({}, "", "/");
            setHomeBrowserTitle();
        }
    }

    return (
        <main
            className="desktop"
            onMouseDown={() => dispatch({ type: DesktopActions.CLOSE_ALL_MENUS })}
        >
            <div className="wallpaper" />

            <DesktopIcons
                onOpen={(id) => {
                    if (id === "projects") openProjects();
                    if (id === "estimator") {
                        window.open("https://vkazakdon.ru/calculator/", "_blank", "noopener,noreferrer");
                    }
                    if (id === "about") openProfile("system");
                    if (id === "resume") openResume();
                    if (id === "contact") openContact();
                }}
            />

            <StartMenu
                open={state.startMenuOpen}
                onClose={() => dispatch({ type: DesktopActions.SET_START_MENU, open: false })}
                onAction={(key) => {
                    if (key === "OVERVIEW") openProfile("system");
                    if (key === "SKILLS") openProfile("activity");
                    if (key === "STACK") openProfile("tech");
                    if (key === "EXPERIENCE") openProfile("goals");
                    if (key === "RESUME") openResume();
                    if (key === "CONTACT") openContact();
                    if (key === "PROJECTS") openProjects();
                }}
            />

            {visibleWindows.map((win) => {
                const isActive = state.activeId === win.id;
                let content = null;

                if (win.type === WINDOW_TYPES.WELCOME) {
                    content = (
                        <WelcomeContent
                            onOpenProjects={openProjects}
                            onOpenResume={openResume}
                            onOpenContact={openContact}
                        />
                    );
                } else if (win.type === WINDOW_TYPES.PROFILE) {
                    content = <ProfileWindow initialTab={win.payload?.tab ?? "system"} />;
                } else if (win.type === WINDOW_TYPES.RESUME) {
                    content = <ResumeWindow />;
                } else if (win.type === WINDOW_TYPES.CONTACT) {
                    content = <ContactWindow />;
                } else if (win.type === WINDOW_TYPES.PROJECTS) {
                    content = (
                        <ProjectsWindow onOpenProject={openProject} />
                    );
                } else if (win.type === WINDOW_TYPES.PROJECT) {
                    content = <ProjectGallery project={win.payload?.project} />;
                }

                return (
                    <Window
                        key={win.id}
                        win={win}
                        isActive={isActive}
                        onFocus={() =>
                            dispatch({ type: DesktopActions.FOCUS_WINDOW, id: win.id })
                        }
                        onClose={() => closeWindow(win)}
                        onMinimize={() =>
                            dispatch({ type: DesktopActions.TOGGLE_MINIMIZE, id: win.id })
                        }
                        onMaximize={() =>
                            dispatch({ type: DesktopActions.TOGGLE_MAXIMIZE, id: win.id })
                        }
                        onMove={(x, y) =>
                            dispatch({ type: DesktopActions.MOVE_WINDOW, id: win.id, x, y })
                        }
                    >
                        {content}
                    </Window>
                );
            })}

            <Taskbar
                windows={windows}
                activeId={state.activeId}
                startMenuOpen={state.startMenuOpen}
                onToggleStart={() =>
                    dispatch({
                        type: DesktopActions.SET_START_MENU,
                        open: !state.startMenuOpen,
                    })
                }
                onSelectWindow={handleSelectWindow}
            />
        </main>
    );
}
