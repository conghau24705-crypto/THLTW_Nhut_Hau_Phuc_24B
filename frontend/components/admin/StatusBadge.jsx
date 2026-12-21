import { orderStatuses } from "@/data/admin-demo";

export default function StatusBadge({ status }) {
  const badge = typeof status === "string" ? orderStatuses[status] : status;
  return (
    <span className={`order-badge tone-${badge.tone}`}>
      <i className="status-dot" aria-hidden="true" />{badge.label}
    </span>
  );
}
