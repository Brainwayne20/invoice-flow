import { Head } from "@inertiajs/react";
import {
  LineChart,
  Line,
  BarChart,
  Bar,
  PieChart,
  Pie,
  Cell,
  XAxis,
  YAxis,
  Tooltip,
  ResponsiveContainer,
} from "recharts";

export default function Reports({ revenue, expenses, statusBreakdown, topClients }) {
  return (
    <div className="p-8 min-h-screen bg-gray-100 dark:bg-gray-900">
      <Head title="Reports" />

      <h1 className="text-2xl font-bold mb-6 text-white">
        Financial Reports
      </h1>

      {/* =========================
          ROW 1 - REVENUE vs EXPENSES
      ========================== */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

        <div className="bg-white dark:bg-gray-800 p-6 rounded-xl border">
          <h2 className="mb-4 text-sm text-gray-500">Revenue</h2>

          <ResponsiveContainer width="100%" height={250}>
            <LineChart data={revenue}>
              <XAxis dataKey="month" />
              <YAxis />
              <Tooltip />
              <Line type="monotone" dataKey="total" strokeWidth={3} />
            </LineChart>
          </ResponsiveContainer>
        </div>

        <div className="bg-white dark:bg-gray-800 p-6 rounded-xl border">
          <h2 className="mb-4 text-sm text-gray-500">Expenses</h2>

          <ResponsiveContainer width="100%" height={250}>
            <BarChart data={expenses}>
              <XAxis dataKey="month" />
              <YAxis />
              <Tooltip />
              <Bar dataKey="total" />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </div>

      {/* =========================
          ROW 2 - STATUS + CLIENTS
      ========================== */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {/* STATUS PIE */}
        <div className="bg-white dark:bg-gray-800 p-6 rounded-xl border">
          <h2 className="mb-4 text-sm text-gray-500">Invoice Status</h2>

          <ResponsiveContainer width="100%" height={250}>
            <PieChart>
              <Pie
                data={statusBreakdown}
                dataKey="total"
                nameKey="status"
                outerRadius={90}
              >
                {statusBreakdown.map((entry, index) => (
                  <Cell key={index} />
                ))}
              </Pie>
              <Tooltip />
            </PieChart>
          </ResponsiveContainer>
        </div>

        {/* TOP CLIENTS */}
        <div className="bg-white dark:bg-gray-800 p-6 rounded-xl border">
          <h2 className="mb-4 text-sm text-gray-500">Top Clients</h2>

          <ul className="space-y-3">
            {topClients.map((client, i) => (
              <li key={i} className="flex justify-between text-white">
                <span>{client.name}</span>
                <span>${Number(client.total).toFixed(2)}</span>
              </li>
            ))}
          </ul>
        </div>

      </div>
    </div>
  );
}