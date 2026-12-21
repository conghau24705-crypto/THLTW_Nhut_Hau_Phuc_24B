export default function AdminPageHeader({ title, description, action }) {
  return (
    <header className="dashboard-heading admin-page-heading">
      <div>
        <h1>{title}</h1>
        {description && <p>{description}</p>}
      </div>
      {action}
    </header>
  );
}
