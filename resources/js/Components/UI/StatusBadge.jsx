export default function StatusBadge({ status }) {
  const statusClasses = {
    paid:
      "bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200",
    overdue:
      "bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-200",
    sent:
      "bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-200",
    draft:
      "bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200",
  };

  const baseClasses =
    "px-2 py-1 text-xs font-medium rounded capitalize";

  const normalized = (status || "").toLowerCase();

  return (
    <span
      className={`${baseClasses} ${
        statusClasses[normalized] ||
        "bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200"
      }`}
    >
      {status}
    </span>
  );
}