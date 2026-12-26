import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Plus, Check, X, AlertTriangle } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import Modal from '../../components/Modal';
import { formatETB } from '../../utils/format';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function ExpensesView({ expenses, budgets, canSubmit, canApprove, onCreate, onApprove, onReject }) {
  const { i18n } = useTranslation();
  const [open, setOpen] = useState(false);
  const [form, setForm] = useState({
    department: budgets[0]?.department || 'Academics',
    category: 'Supplies',
    vendor: '',
    description: '',
    amount: 5000,
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    if (!form.description.trim() || !form.vendor.trim()) return;
    onCreate(form);
    setOpen(false);
    setForm({ ...form, vendor: '', description: '' });
  };

  const deptBudget = budgets.find((b) => b.department === form.department);
  const projectedPct = deptBudget ? ((deptBudget.actualAmount + Number(form.amount || 0)) / deptBudget.plannedAmount) * 100 : 0;

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">Expense & Purchase Management</h2>
          <p className="card__subtitle">Requisitions, vendor records, Bursar/Director approval & automatic 80%/100% budget check</p>
        </div>
        {canSubmit && (
          <button className="btn btn--primary" onClick={() => setOpen(true)}>
            <Plus size={15} /> Submit Requisition / Expense
          </button>
        )}
      </div>

      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Voucher / Ref</th>
              <th>Date</th>
              <th>Department</th>
              <th>Vendor & Description</th>
              <th style={{ textAlign: 'right' }}>Amount</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {expenses.map((exp) => (
              <tr key={exp.id}>
                <td className="mono"><strong>{exp.voucherNo}</strong><div className="text-muted">{exp.id}</div></td>
                <td>{formatDualDate(exp.date, i18n.language)}</td>
                <td>{exp.department}<div className="text-muted">{exp.category}</div></td>
                <td><strong>{exp.vendor}</strong><div className="text-muted">{exp.description}</div></td>
                <td className="table__num"><strong>{formatETB(exp.amount)}</strong></td>
                <td><StatusPill status={exp.status} /></td>
                <td className="table__actions">
                  {canApprove && exp.status === 'pending' && (
                    <>
                      <button className="btn btn--accent btn--sm" onClick={() => onApprove(exp.id)}>
                        <Check size={13} /> Approve & Disburse
                      </button>
                      <button className="btn btn--danger btn--sm" onClick={() => onReject(exp.id)}>
                        <X size={13} /> Reject
                      </button>
                    </>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {open && (
        <Modal
          title="Submit Purchase Request / Operating Expense"
          onClose={() => setOpen(false)}
          footer={
            <>
              <button className="btn btn--secondary" onClick={() => setOpen(false)}>Cancel</button>
              <button className="btn btn--primary" onClick={handleSubmit}>Submit Request</button>
            </>
          }
        >
          <form className="stack-md" onSubmit={handleSubmit}>
            <div className="grid grid--2">
              <label className="field">
                <span className="field__label">Department</span>
                <select className="select" value={form.department} onChange={(e) => setForm({ ...form, department: e.target.value })}>
                  {budgets.map((b) => <option key={b.id} value={b.department}>{b.department}</option>)}
                </select>
              </label>
              <label className="field">
                <span className="field__label">Category</span>
                <select className="select" value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })}>
                  <option>Supplies</option>
                  <option>Utilities</option>
                  <option>Fuel</option>
                  <option>Maintenance</option>
                  <option>ICT & Lab</option>
                  <option>Salary / Payroll</option>
                </select>
              </label>
            </div>
            <label className="field">
              <span className="field__label">Vendor / Supplier Name</span>
              <input className="input" placeholder="e.g., Addis Stationery PLC" value={form.vendor} onChange={(e) => setForm({ ...form, vendor: e.target.value })} required />
            </label>
            <label className="field">
              <span className="field__label">Amount (ETB)</span>
              <input type="number" min="1" step="0.01" className="input mono" value={form.amount} onChange={(e) => setForm({ ...form, amount: Number(e.target.value) })} required />
            </label>
            {projectedPct > 100 ? (
              <div className="banner banner--danger"><AlertTriangle size={16} /> <span>Hard limit reached! Projected budget use: <strong>{projectedPct.toFixed(1)}%</strong> (approval will be blocked above 100%).</span></div>
            ) : projectedPct >= 80 ? (
              <div className="banner banner--warning"><AlertTriangle size={16} /> <span>Warning: projected budget use will reach <strong>{projectedPct.toFixed(1)}%</strong>.</span></div>
            ) : null}
            <label className="field">
              <span className="field__label">Description & Justification</span>
              <textarea className="textarea" placeholder="Purpose, quotation reference, or TIN/receipt note..." value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} required />
            </label>
          </form>
        </Modal>
      )}
    </div>
  );
}
