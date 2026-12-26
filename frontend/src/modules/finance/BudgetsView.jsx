import React, { useState } from 'react';
import { Edit3 } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import Modal from '../../components/Modal';
import { formatETB } from '../../utils/format';

export default function BudgetsView({ budgets, canManage, onUpdateBudget }) {
  const [editing, setEditing] = useState(null);
  const [newAmount, setNewAmount] = useState('');

  const openEdit = (b) => {
    setEditing(b);
    setNewAmount(String(b.plannedAmount));
  };

  const handleSave = () => {
    const val = Number(newAmount);
    if (!val || val < 0) return;
    onUpdateBudget(editing.id, val);
    setEditing(null);
  };

  return (
    <div className="stack-md">
      <div className="banner banner--info">
        <span><strong>Policy:</strong> Departments at <strong>≥ 80%</strong> trigger a warning badge. Departments at <strong>100%</strong> hit a hard limit — further expense approvals are blocked until the Finance Director revises the budget.</span>
      </div>

      <div className="grid grid--2">
        {budgets.map((b) => {
          const pct = b.plannedAmount > 0 ? (b.actualAmount / b.plannedAmount) * 100 : 0;
          const remaining = Math.max(0, b.plannedAmount - b.actualAmount);
          const status = pct >= 100 ? 'exceeded' : pct >= 80 ? 'warning' : 'active';
          const barCls = pct >= 100 ? 'progress__bar--danger' : pct >= 80 ? 'progress__bar--warning' : 'progress__bar--ok';

          return (
            <div className="card" key={b.id}>
              <div className="card__header">
                <div>
                  <h3 className="card__title">{b.department}</h3>
                  <p className="card__subtitle mono">{b.code}</p>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                  <StatusPill status={status} label={pct >= 100 ? '100% Hard Limit' : pct >= 80 ? `${pct.toFixed(0)}% Warning` : 'Healthy'} />
                  {canManage && (
                    <button className="btn btn--secondary btn--sm" onClick={() => openEdit(b)}>
                      <Edit3 size={13} /> Revise
                    </button>
                  )}
                </div>
              </div>
              <div className="card__body stack-sm">
                <div className="progress">
                  <div className={`progress__bar ${barCls}`} style={{ width: `${Math.min(100, pct)}%` }} />
                </div>
                <div className="row-between" style={{ fontSize: 12 }}>
                  <span>Spent: <strong className="mono">{formatETB(b.actualAmount)}</strong></span>
                  <span>Planned: <strong className="mono">{formatETB(b.plannedAmount)}</strong></span>
                </div>
                <div className="row-between text-muted">
                  <span>Utilization: <strong className="mono">{pct.toFixed(1)}%</strong></span>
                  <span>Remaining: <strong className="mono">{formatETB(remaining)}</strong></span>
                </div>
              </div>
            </div>
          );
        })}
      </div>

      {editing && (
        <Modal
          title={`Revise Budget — ${editing.department}`}
          subtitle={`Current actual expenditure: ${formatETB(editing.actualAmount)}`}
          onClose={() => setEditing(null)}
          footer={
            <>
              <button className="btn btn--secondary" onClick={() => setEditing(null)}>Cancel</button>
              <button className="btn btn--primary" onClick={handleSave}>Save Revision</button>
            </>
          }
        >
          <label className="field">
            <span className="field__label">New Planned Annual Budget (ETB)</span>
            <input type="number" min="0" step="0.01" className="input mono" value={newAmount} onChange={(e) => setNewAmount(e.target.value)} />
          </label>
        </Modal>
      )}
    </div>
  );
}
