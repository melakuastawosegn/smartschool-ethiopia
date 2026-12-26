import React from 'react';
import { ShieldCheck } from 'lucide-react';
import StatusPill from '../../components/StatusPill';

export default function AuditLogView({ logs }) {
  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">Financial Audit Trail (Append-Only)</h2>
          <p className="card__subtitle">Immutable log of every invoice, payment, expense approval, budget update & adjustment</p>
        </div>
        <span className="pill pill--info"><ShieldCheck size={12} /> Read-Only Ledger</span>
      </div>
      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr><th>Timestamp</th><th>Actor</th><th>Role</th><th>Action</th><th>Entity</th><th>Details</th></tr>
          </thead>
          <tbody>
            {logs.map((log) => (
              <tr key={log.id}>
                <td className="mono" style={{ whiteSpace: 'nowrap' }}>{log.timestamp}</td>
                <td><strong>{log.actor}</strong></td>
                <td><StatusPill status="issued" label={log.role} /></td>
                <td className="mono">{log.action}</td>
                <td className="mono">{log.entity}</td>
                <td>{log.summary}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
