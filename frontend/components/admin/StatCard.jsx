export default function StatCard({ metric }) {
  return (
    <div className="dashboard-metric" id={metric.id}>
      <span className={`metric-mark tone-${metric.tone}`} aria-hidden="true">{metric.icon}</span>
      <dt>{metric.label}</dt>
      <dd>{metric.value}</dd>
    </div>
  );
}
