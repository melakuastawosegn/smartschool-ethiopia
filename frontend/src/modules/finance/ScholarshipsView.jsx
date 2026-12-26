import React, { useState } from 'react';
import { Plus, Check, X } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import Modal from '../../components/Modal';
import { formatETB } from '../../utils/format';

export default function ScholarshipsView({ scholarships, students, canManage, canApprove, onCreate, onDecide }) {
  const [open, setOpen] = useState(false);
  const [form, setForm] = useState({
    studentId: students[0]?.id || '',
    type: 'Merit Scholarship',
    discountType: 'percent',
    value: 15,
    reason: '',
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    onCreate(form);
    setOpen(false);
    setForm({ ...form, reason: '' });
  };

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">Scholarship & Financial Aid</h2>
          <p className="card__subtitle">Merit scholarships, sibling discounts, staff-child waivers & subsidies with approvals</p>
        </div>
        {canManage && (
          <button className="btn btn--primary" onClick={() => setOpen(true)}>
            <Plus size={15} /> Add Scholarship / Waiver
          </button>
        )}
      </div>

      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Student</th>
              <th>Type</th>
              <th>Discount</th>
              <th>Justification</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {scholarships.map((s) => (
              <tr key={s.id}>
                <td className="mono">{s.code || s.id}</td>
                <td><strong>{s.studentName}</strong><div className="text-muted">{s.grade}</div></td>
                <td>{s.type}</td>
                <td className="mono">
                  {s.discountType === 'percent' ? `${s.value}%` : formatETB(s.value)}
                </td>
                <td style={{ maxWidth: 260 }}>{s.reason}</td>
                <td><StatusPill status={s.status} /></td>
                <td className="table__actions">
                  {canApprove && s.status === 'pending' && (
                    <>
                      <button className="btn btn--accent btn--sm" onClick={() => onDecide(s.id, 'approved')}>
                        <Check size={13} /> Approve
                      </button>
                      <button className="btn btn--danger btn--sm" onClick={() => onDecide(s.id, 'rejected')}>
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
          title="Submit Scholarship / Fee Waiver"
          onClose={() => setOpen(false)}
          footer={
            <>
              <button className="btn btn--secondary" onClick={() => setOpen(false)}>Cancel</button>
              <button className="btn btn--primary" onClick={handleSubmit}>Submit for Approval</button>
            </>
          }
        >
          <form className="stack-md" onSubmit={handleSubmit}>
            <label className="field">
              <span className="field__label">Student</span>
              <select className="select" value={form.studentId} onChange={(e) => setForm({ ...form, studentId: Number(e.target.value) })}>
                {students.map((st) => <option key={st.id} value={st.id}>{st.name} ({st.grade})</option>)}
              </select>
            </label>
            <div className="grid grid--2">
              <label className="field">
                <span className="field__label">Aid Type</span>
                <select className="select" value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
                  <option>Merit Scholarship</option>
                  <option>Sibling Discount</option>
                  <option>Staff-Child Waiver</option>
                  <option>Need-Based Subsidy</option>
                </select>
              </label>
              <label className="field">
                <span className="field__label">Rule</span>
                <select className="select" value={form.discountType} onChange={(e) => setForm({ ...form, discountType: e.target.value })}>
                  <option value="percent">Percentage (%)</option>
                  <option value="fixed">Fixed Amount (ETB)</option>
                </select>
              </label>
            </div>
            <label className="field">
              <span className="field__label">Value ({form.discountType === 'percent' ? '%' : 'ETB'})</span>
              <input type="number" min="1" step="0.01" className="input mono" value={form.value} onChange={(e) => setForm({ ...form, value: Number(e.target.value) })} />
            </label>
            <label className="field">
              <span className="field__label">Justification</span>
              <textarea className="textarea" placeholder="Reason or eligibility note..." value={form.reason} onChange={(e) => setForm({ ...form, reason: e.target.value })} required />
            </label>
          </form>
        </Modal>
      )}
    </div>
  );
}
