import React, { useState } from 'react';
import { Plus, Check, X } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import Modal from '../../components/Modal';
import { formatETB } from '../../utils/format';

export default function RefundsView({ refunds, invoices, canRequest, canApprove, onRequest, onDecide }) {
  const [open, setOpen] = useState(false);
  const [form, setForm] = useState({
    invoiceId: invoices[0]?.id || '',
    type: 'refund',
    amount: 1000,
    method: 'Bank Transfer',
    reason: '',
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    if (!form.reason.trim()) return;
    onRequest(form);
    setOpen(false);
    setForm({ ...form, reason: '' });
  };

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">Refunds & Adjustments (Credit / Debit Memos)</h2>
          <p className="card__subtitle">Original invoices and payment history are never deleted — adjustments preserve a full audit trail</p>
        </div>
        {canRequest && (
          <button className="btn btn--primary" onClick={() => setOpen(true)}>
            <Plus size={15} /> Request Adjustment
          </button>
        )}
      </div>

      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Memo No</th>
              <th>Invoice</th>
              <th>Student</th>
              <th>Type</th>
              <th>Method</th>
              <th>Reason</th>
              <th style={{ textAlign: 'right' }}>Amount</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {refunds.map((r) => (
              <tr key={r.id}>
                <td className="mono"><strong>{r.memoNo || r.id}</strong></td>
                <td className="mono">{r.invoiceNo}</td>
                <td>{r.studentName}</td>
                <td>{r.type === 'credit_memo' ? 'Credit Memo' : r.type === 'debit_memo' ? 'Debit Memo' : 'Refund'}</td>
                <td>{r.method}</td>
                <td style={{ maxWidth: 220 }}>{r.reason}</td>
                <td className="table__num"><strong>{formatETB(r.amount)}</strong></td>
                <td><StatusPill status={r.status} /></td>
                <td className="table__actions">
                  {canApprove && r.status === 'pending' && (
                    <>
                      <button className="btn btn--accent btn--sm" onClick={() => onDecide(r.id, 'approved')}>
                        <Check size={13} /> Approve
                      </button>
                      <button className="btn btn--danger btn--sm" onClick={() => onDecide(r.id, 'rejected')}>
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
          title="Request Refund / Credit or Debit Memo"
          onClose={() => setOpen(false)}
          footer={
            <>
              <button className="btn btn--secondary" onClick={() => setOpen(false)}>Cancel</button>
              <button className="btn btn--primary" onClick={handleSubmit}>Submit Request</button>
            </>
          }
        >
          <form className="stack-md" onSubmit={handleSubmit}>
            <label className="field">
              <span className="field__label">Invoice</span>
              <select className="select" value={form.invoiceId} onChange={(e) => setForm({ ...form, invoiceId: Number(e.target.value) })}>
                {invoices.map((inv) => <option key={inv.id} value={inv.id}>{inv.invoiceNo} — {inv.studentName}</option>)}
              </select>
            </label>
            <div className="grid grid--2">
              <label className="field">
                <span className="field__label">Adjustment Type</span>
                <select className="select" value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
                  <option value="refund">Cash / Digital Refund</option>
                  <option value="credit_memo">Credit Memo</option>
                  <option value="debit_memo">Debit Memo</option>
                </select>
              </label>
              <label className="field">
                <span className="field__label">Method</span>
                <select className="select" value={form.method} onChange={(e) => setForm({ ...form, method: e.target.value })}>
                  <option>Bank Transfer</option>
                  <option>Telebirr Reversal</option>
                  <option>CBE Birr Reversal</option>
                  <option>Chapa Refund</option>
                  <option>Account Credit</option>
                </select>
              </label>
            </div>
            <label className="field">
              <span className="field__label">Amount (ETB)</span>
              <input type="number" min="1" step="0.01" className="input mono" value={form.amount} onChange={(e) => setForm({ ...form, amount: Number(e.target.value) })} required />
            </label>
            <label className="field">
              <span className="field__label">Justification</span>
              <textarea className="textarea" placeholder="e.g., Transport cancellation, withdrawal, or overcharge correction..." value={form.reason} onChange={(e) => setForm({ ...form, reason: e.target.value })} required />
            </label>
          </form>
        </Modal>
      )}
    </div>
  );
}
