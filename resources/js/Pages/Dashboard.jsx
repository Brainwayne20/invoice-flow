import { useState, useMemo, useEffect } from "react";
import { Head, Link, usePage } from "@inertiajs/react";
import {
  LineChart,
  Line,
  XAxis,
  YAxis,
  Tooltip,
  ResponsiveContainer,
} from "recharts";
import StatusBadge from "@/Components/UI/StatusBadge";

export default function Dashboard({
  stats = {},
  invoices = [],
  revenueChart = [],
}) {
  const { auth } = usePage().props;

  const [search, setSearch] = useState("");
  const [selectedInvoice, setSelectedInvoice] = useState(null);

  /* =============================
     DARK MODE
  ============================== */
  const [darkMode, setDarkMode] = useState(false);

  useEffect(() => {
    const saved = localStorage.getItem("theme");
    const isDark = saved === "dark";

    document.documentElement.classList.toggle("dark", isDark);
    setDarkMode(isDark);
  }, []);

  const toggleDark = () => {
    const isDark = document.documentElement.classList.toggle("dark");
    setDarkMode(isDark);
    localStorage.setItem("theme", isDark ? "dark" : "light");
  };

  /* =============================
     FILTER INVOICES
  ============================== */
  const filteredInvoices = useMemo(() => {
    if (!Array.isArray(invoices)) return [];

    return invoices.filter((i) =>
      (i?.client ?? "").toLowerCase().includes(search.toLowerCase())
    );
  }, [invoices, search]);

  /* =============================
     SAFE STATS
  ============================== */
  const growth = Number(stats?.growth_rate ?? 0);
  const conversion = Number(stats?.conversion_rate ?? 0);
  const velocity = Number(stats?.invoice_velocity ?? 0);

  const arrow = (v) => (v > 0 ? "↑" : v < 0 ? "↓" : "→");

  const arrowColor = (v) =>
    v > 0
      ? "text-green-500"
      : v < 0
      ? "text-red-500"
      : "text-gray-400";

  return (
    <div className="min-h-screen bg-gray-100 dark:bg-gray-900 flex">
      <Head title="Dashboard" />

      {/* ================= SIDEBAR ================= */}
      <aside className="w-64 bg-white dark:bg-gray-800 border-r hidden md:flex flex-col">

        <div className="p-6 text-xl font-bold">
          InvoiceFlow
        </div>

        {/* USER */}
        <div className="px-6 pb-4 text-xs text-gray-500">
          {auth?.user?.name}
        </div>

        <nav className="px-4 space-y-2 text-sm">
          <Link href="/dashboard" className="block p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
            Dashboard
          </Link>
          <Link href="/invoices/create" className="block p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
            Create Invoice
          </Link>
          <Link href="/clients" className="block p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
            Clients
          </Link>
          <Link href="/reports" className="block p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
            Reports
          </Link>
        </nav>
      </aside>

      {/* ================= MAIN ================= */}
      <div className="flex-1 flex flex-col">

        {/* TOP BAR */}
        <header className="bg-white dark:bg-gray-800 border-b px-6 py-4 flex justify-between items-center">

          <h1 className="font-semibold text-gray-800 dark:text-white">
            Dashboard
          </h1>

          <div className="flex items-center gap-3">

            {/* USER */}
            <div className="text-sm text-gray-600 dark:text-gray-300">
              {auth?.user?.email}
            </div>

            {/* DARK MODE */}
            <button
              onClick={toggleDark}
              className="px-3 py-1 border rounded text-sm"
            >
              {darkMode ? "☀️" : "🌙"}
            </button>

            {/* SEARCH */}
            <input
              className="border rounded px-3 py-1 text-sm dark:bg-gray-700 dark:text-white"
              placeholder="Search invoices..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
            />
          </div>
        </header>

        {/* CONTENT */}
        <main className="p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">

          {/* LEFT */}
          <div className="lg:col-span-2 space-y-6">

            {/* KPI */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">

              <KPI title="Revenue" value={`$${Number(stats?.revenue ?? 0).toLocaleString()}`} sub={`${arrow(growth)} ${growth}%`} color={arrowColor(growth)} />
              <KPI title="Conversion" value={`${conversion}%`} />
              <KPI title="Velocity" value={`${velocity} days`} />
              <KPI title="Overdue" value={stats?.overdue ?? 0} />
              <KPI title="Clients" value={stats?.clients ?? 0} />

            </div>

            {/* CHART */}
            <div className="bg-white dark:bg-gray-800 p-6 rounded-xl border">

              <h3 className="mb-4 text-sm text-gray-500">
                Revenue
              </h3>

              <div className="h-64">
                <ResponsiveContainer width="100%" height="100%">
                  <LineChart data={revenueChart}>
                    <XAxis dataKey="month" />
                    <YAxis />
                    <Tooltip />
                    <Line type="monotone" dataKey="revenue" strokeWidth={3} />
                  </LineChart>
                </ResponsiveContainer>
              </div>

            </div>

            {/* TABLE */}
            <div className="bg-white dark:bg-gray-800 border rounded-xl overflow-hidden">

              <table className="w-full text-sm">

                <thead className="bg-gray-50 dark:bg-gray-700">
                  <tr>
                    <th className="p-4 text-left">Invoice</th>
                    <th className="p-4 text-left">Client</th>
                    <th className="p-4 text-left">Amount</th>
                    <th className="p-4 text-left">Status</th>
                  </tr>
                </thead>

                <tbody>
                  {filteredInvoices.length === 0 ? (
                    <tr>
                      <td colSpan="4" className="p-10 text-center text-gray-400">
                        No invoices found
                      </td>
                    </tr>
                  ) : (
                    filteredInvoices.map((inv) => (
                      <tr
                        key={inv.id}
                        onClick={() => setSelectedInvoice(inv)}
                        className="border-t hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer"
                      >
                        <td className="p-4">{inv.invoice_number}</td>
                        <td className="p-4">{inv.client ?? "—"}</td>
                        <td className="p-4">${Number(inv.total ?? 0).toFixed(2)}</td>
                        <td className="p-4">
                          <StatusBadge status={inv.status} />
                        </td>
                      </tr>
                    ))
                  )}
                </tbody>

              </table>

            </div>

          </div>

          {/* RIGHT PANEL */}
          <div className="bg-white dark:bg-gray-800 p-6 rounded-xl border h-fit sticky top-6">

            <h2 className="font-semibold mb-4">
              Invoice Preview
            </h2>

            {!selectedInvoice ? (
              <p className="text-gray-400 text-sm">
                Select an invoice
              </p>
            ) : (
              <div className="text-sm space-y-2">
                <p><b>Invoice:</b> {selectedInvoice.invoice_number}</p>
                <p><b>Client:</b> {selectedInvoice.client ?? "—"}</p>
                <p><b>Amount:</b> ${Number(selectedInvoice.total ?? 0).toFixed(2)}</p>
                <p><b>Status:</b> <StatusBadge status={selectedInvoice.status} /></p>
              </div>
            )}

          </div>

        </main>
      </div>
    </div>
  );
}

/* ================= KPI COMPONENT ================= */
function KPI({ title, value, sub, color }) {
  return (
    <div className="bg-white dark:bg-gray-800 p-5 rounded-xl border">
      <p className="text-xs text-gray-500">{title}</p>
      <p className="text-xl font-semibold">{value}</p>
      {sub && <p className={`text-xs mt-1 ${color}`}>{sub}</p>}
    </div>
  );
}