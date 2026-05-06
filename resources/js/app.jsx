import "../css/app.css";
import "./bootstrap";

import { createInertiaApp } from "@inertiajs/react";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { createRoot } from "react-dom/client";

const appName = import.meta.env.VITE_APP_NAME || "InvoiceFlow";

/* =============================
   APP
============================== */
createInertiaApp({
    title: (title) =>
        title ? `${title} - ${appName}` : appName,

    resolve: async (name) => {
        const page = await resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob("./Pages/**/*.jsx")
        );

        // Attach SaaS layout safely (SYNC WRAPPER)
        if (!page.default.layout) {
            const { default: AppLayout } = await import("./Layouts/AppLayout.jsx");

            page.default.layout = (pageContent) => (
                <AppLayout>{pageContent}</AppLayout>
            );
        }

        return page;
    },

    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },

    progress: {
        color: "#2563eb",
        showSpinner: true,
    },
});