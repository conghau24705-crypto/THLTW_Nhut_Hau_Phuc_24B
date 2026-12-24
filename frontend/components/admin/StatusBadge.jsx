export default function StatusBadge({ status: badge }) {
  return (
    <span className={`order-badge tone-${badge.tone}`}>
      <i className="status-dot" aria-hidden="true" />{badge.label}
    </span>
  );
}
