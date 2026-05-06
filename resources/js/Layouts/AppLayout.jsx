import { Link, usePage } from "@inertiajs/react";

export default function AppLayout({ children }) {
const { url } = usePage();


const navItem = (href, label) => {
    const active = url.startsWith(href);

    return (
        <Link
            href={href}
            className={`block px-3 py-2 rounded-lg text-sm transition ${
                active
                    ? "bg-blue-600 text-white"
                    : "text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
            }`}
        >
            {label}
        </Link>
    );
};

return (
    <div className="min-h-screen flex bg-gray-100 dark:bg-gray-900">

        {/* SIDEBAR */}
        <aside className="w-64 bg-white dark:bg-gray-800 border-r dark:border-gray-700 flex flex-col">

            {/* Brand */}
            <div className="p-5 text-xl font-bold text-gray-900 dark:text-white">
                InvoiceFlow
            </div>

            {/* Nav */}
            <nav className="flex-1 px-3 space-y-1">
                {navItem("/dashboard", "Dashboard")}
                {navItem("/invoices/create", "Create Invoice")}
                {navItem("/clients", "Clients")}
                {navItem("/reports", "Reports")}
            </nav>

            {/* Footer (future: user section) */}
            <div className="p-4 border-t dark:border-gray-700 text-xs text-gray-500">
                SaaS v1.0
            </div>
        </aside>

        {/* MAIN AREA */}
        <div className="flex-1 flex flex-col">

            {/* TOPBAR */}
            <header className="h-14 bg-white dark:bg-gray-800 border-b dark:border-gray-700 flex items-center justify-between px-6">

                <div className="text-sm text-gray-600 dark:text-gray-300">
                    Dashboard
                </div>

                <div className="flex items-center gap-3">
                    {/* Placeholder for future user dropdown */}
                    <div className="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs">
                        U
                    </div>
                </div>

            </header>

            {/* PAGE CONTENT */}
            <main className="flex-1 p-6">
                {children}
            </main>

        </div>

    </div>
);
}
