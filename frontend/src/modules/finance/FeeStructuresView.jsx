import React, { useState } from 'react';
import { Plus } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import Modal from '../../components/Modal';
import { formatETB } from '../../utils/format';

export default function FeeStructuresView({ feeStructures, canManage, onCreate, onToggleStatus }) {
  const [open, setOpen] = useState(false);
  const [form, setForm] = useState({
    academicYear: '2026/2027',
    gradeLevel: '',
    tuition: 15000,
    registration: 1000,
    exam: 800,
    lab: 1000,
    sports: 400,
    transport: 3500,
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    if (!form.gradeLevel.trim()) return;
    onCreate(form);
    setOpen(false);
    setForm({ ...form, gradeLevel: '' });
  };

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">Fee Structure Management</h2>
          <p className="card__subtitle">Tuition, registration, exam, lab, sports & transport fees by grade level</p>
        </div>
        {canManage && (
          <button className="btn btn--primary" onClick={() => setOpen(true)}>
            <Plus size={16} /> New Fee Structure
          </button>
        )}
      </div>

      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Grade Level</th>
              <th style={{ textAlign: 'right' }}>Tuition</th>
              <th style={{ textAlign: 'right' }}>Reg.</th>
              <th style={{ textAlign: 'right' }}>Exam</th>
              <th style={{ textAlign: 'right' }}>Lab</th>
              <th style={{ textAlign: 'right' }}>Sports</th>
              <th style={{ textAlign: 'right' }}>Transport</th>
              <th style={{ textAlign: 'right' }}>Total Base</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {feeStructures.map((fs) => {
              const total = fs.tuition + fs.registration + fs.exam + fs.lab + fs.sports + fs.transport;
              return (
                <tr key={fs.id}>
                  <td className="mono">{fs.id}</td>
                  <td><strong>{fs.gradeLevel}</strong><div className="text-muted">{fs.academicYear} · {fs.students} students</div></td>
                  <td className="table__num">{formatETB(fs.tuition)}</td>
                  <td className="table__num">{formatETB(fs.registration)}</td>
                  <td className="table__num">{formatETB(fs.exam)}</td>
                  <td className="table__num">{formatETB(fs.lab)}</td>
                  <td className="table__num">{formatETB(fs.sports)}</td>
                  <td className="table__num">{formatETB(fs.transport)}</td>
                  <td className="table__num"><strong>{formatETB(total)}</strong></td>
                  <td><StatusPill status={fs.status} /></td>
                  <td className="table__actions">
                    {canManage && (
                      <button className="btn btn--secondary btn--sm" onClick={() => onToggleStatus(fs.id)}>
                        {fs.status === 'active' ? 'Archive' : 'Activate'}
                      </button>
                    )}
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      {open && (
        <Modal
          title="Create Fee Structure"
          onClose={() => setOpen(false)}
          footer={
            <>
              <button className="btn btn--secondary" onClick={() => setOpen(false)}>Cancel</button>
              <button className="btn btn--primary" onClick={handleSubmit}>Save Fee Structure</button>
            </>
          }
        >
          <form className="grid grid--2" onSubmit={handleSubmit}>
            <label className="field" style={{ gridColumn: '1 / -1' }}>
              <span className="field__label">Grade Level / Program Name</span>
              <input className="input" placeholder="e.g., Grade 7 - Grade 8" value={form.gradeLevel} onChange={(e) => setForm({ ...form, gradeLevel: e.target.value })} required />
            </label>
            {['tuition', 'registration', 'exam', 'lab', 'sports', 'transport'].map((key) => (
              <label className="field" key={key}>
                <span className="field__label">{key.charAt(0).toUpperCase() + key.slice(1)} Fee (ETB)</span>
                <input
                  type="number"
                  min="0"
                  step="0.01"
                  className="input mono"
                  value={form[key]}
                  onChange={(e) => setForm({ ...form, [key]: Number(e.target.value) })}
                />
              </label>
            ))}
          </form>
        </Modal>
      )}
    </div>
  );
}
