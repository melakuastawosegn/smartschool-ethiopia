import React, { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { techApi } from '../../api/financeApi';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function CrossAuditView() {
  const { i18n, t } = useTranslation();
  const [logs, setLogs] = useState([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;
    techApi.auditLogs()
      .then((res) => active && setLogs(res.data || []))
      .catch((err) => active && setError(err.message))
      .finally(() => active && setLoading(false));
    return () => { active = false; };
  }, []);

  if (loading) return <div className="card"><div className="card__body">{t('app.loading')}</div></div>;
  if (error) return <div className="banner banner--danger">{error}</div>;

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">{t('nav.crossAudit')}</h2>
          <p className="card__subtitle">G8 append-only cross-system audit trail (sensitive fields redacted)</p>
        </div>
      </div>
      <div className="card__body table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Group</th>
              <th>Action</th>
              <th>Actor</th>
              <th>Role</th>
              <th>Entity</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            {logs.length === 0 ? (
              <tr><td colSpan="6" className="text-muted">No audit events recorded yet.</td></tr>
            ) : logs.map((row) => (
              <tr key={row.id}>
                <td><span className="pill pill--info">{row.group_code}</span></td>
                <td><code>{row.action}</code></td>
                <td>{row.actor_name || 'System'}</td>
                <td>{row.actor_role || 'system'}</td>
                <td>{row.entity_type} {row.entity_id ? `#${row.entity_id}` : ''}</td>
                <td>{formatDualDate(row.created_at, i18n.language)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
