import Desktop from "../screens/Desktop/Desktop";
import AdminApp from "../admin/AdminApp";
import { ProjectsProvider } from "../context/ProjectsContext";

export default function App() {
    if (window.location.pathname.replace(/\/+$/, "") === "/admin") {
        return <AdminApp />;
    }

    return (
        <ProjectsProvider>
            <Desktop />
        </ProjectsProvider>
    );
}
