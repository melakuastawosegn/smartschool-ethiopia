import React, { useState, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { Search, Plus, Eye, CreditCard, Ban } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import Modal from '../../components/Modal';
import { formatETB } from '../../utils/format';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function InvoicesView({
  invoices,
  students,
  feeStructures,
  canManage,
  canCollect,
  canVoid,
  onGenerateBatch,
  onCollect,
  onVoidInvoice,
}) {
  const { i18n } = useTranslation();
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('all');
  const [selected, setSelected] = useState(null);
  const [showBatch, setShowBatch] = useState(false);
  const [batchForm, setBatchForm] = useState({
    feeStructureId: feeStructures[0]?.id || '',
    term: 'Term 2 (2026/27)',
    dueDate: '2027-02-15',
  });

  const filtered = useMemo(() => {
    return invoices.filter((inv) => {
      const matchSearch =
        inv.invoiceNo.toLowerCase().includes(search.toLowerCase()) ||
        inv.studentName.toLowerCase().includes(search.toLowerCase()) ||
        inv.grade.toLowerCase().includes(search.toLowerCase());
      const matchStatus = statusFilter === 'all' || inv.status === statusFilter;
      return matchSearch && matchStatus;
    });
  }, [invoices, search, statusFilter]);

  const handleBatch = (e) => {
    e.preventDefault();
    onGenerateBatch(batchForm);
    setShowBatch(false);
  };

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">Student Billing & Invoicing</h2>
          <p className="card__subtitle">Single & batch billing with full lifecycle (draft → issued → partially paid → paid / overdue / voided)</p>
        </div>
        <div className="toolbar">
          <div className="search-box">
            <Search size={15} className="search-box__icon" />
            <input className="input" placeholder="Search invoice or student..." value={search} onChange={(e) => setSearch(e.target.value)} />
          </div>
          <select className="select" value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
            <option value="all">All Statuses</option>
            <option value="draft">Draft</option>
            <option value="issued">Issued</option>
            <option value="partially_paid">Partially Paid</option>
            <option value="paid">Paid</option>
            <option value="overdue">Overdue</option>
            <option value="voided">Voided</option>
          </select>
          {canManage && (
            <button className="btn btn--primary" onClick={() => setShowBatch(true)}>
              <Plus size={16} /> Batch Generate
            </button>
          )}
        </div>
      </div>

      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Invoice No</th>
              <th>Student</th>
              <th>Term</th>
              <th>Due Date</th>
              <th style={{ textAlign: 'right' }}>Total</th>
              <th style={{ textAlign: 'right' }}>Balance Due</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {filtered.map((inv) => (
              <tr key={inv.id}>
                <td className="mono"><strong>{inv.invoiceNo}</strong></td>
                <td>{inv.studentName} <div className="text-muted">{inv.grade}</div></td>
                <td>{inv.term}</td>
                <td>{formatDualDate(inv.dueDate, i18n.language)}</td>
                <td className="table__num">{formatETB(inv.totalAmount)}</td>
                <td className="table__num"><strong>{formatETB(inv.balanceDue)}</strong></td>
                <td><StatusPill status={inv.status} /></td>
                <td className="table__actions">
                  <button className="btn btn--secondary btn--sm" onClick={() => setSelected(inv)}>
                    <Eye size={13} /> View
                  </button>
                  {canCollect && inv.balanceDue > 0 && inv.status !== 'voided' && (
                    <button className="btn btn--accent btn--sm" onClick={() => onCollect(inv)}>
                      <CreditCard size={13} /> Pay
                    </button>
                  )}
                  {canVoid && inv.status !== 'voided' && inv.paidAmount === 0 && (
                    <button className="btn btn--danger btn--sm" onClick={() => onVoidInvoice(inv.id)}>
                      <Ban size={13} /> Void
                    </button>
                  )}
                </td>
              </tr>
            ))}
            {filtered.length === 0 && (
              <tr><td colSpan={8} className="empty">No matching invoices found.</td></tr>
            )}
          </tbody>
        </table>
      </div>

      {selected && (
        <Modal
          title={`Invoice Details — ${selected.invoiceNo}`}
          subtitle={`${selected.studentName} · ${selected.grade} · ${selected.term}`}
          onClose={() => setSelected(null)}
          footer={
            <>
              <button className="btn btn--secondary" onClick={() => setSelected(null)}>Close</button>
              {canCollect && selected.balanceDue > 0 && selected.status !== 'voided' && (
                <button className="btn btn--primary" onClick={() => { const inv = selected; setSelected(null); onCollect(inv); }}>
                  <CreditCard size={15} /> Record Payment
                </button>
              )}
            </>
          }
        >
          <div className="row-between">
            <StatusPill status={selected.status} />
            <span className="text-muted">Due Date: <strong>{selected.dueDate}</strong></span>
          </div>
          <div className="table-wrap">
            <table className="table">
              <thead>
                <tr><th>Line Item</th><th style={{ textAlign: 'right' }}>Amount</th></tr>
              </thead>
              <tbody>
                {selected.items.map((item, idx) => (
                  <tr key={idx}>
                    <td>{item.label}</td>
                    <td className="table__num">{formatETB(item.amount)}</td>
                  </tr>
                ))}
                <tr><td><strong>Net Total</strong></td><td className="table__num"><strong>{formatETB(selected.totalAmount)}</strong></td></tr>
                <tr><td>Paid to Date</td><td className="table__num text-success">{formatETB(selected.paidAmount)}</td></tr>
                <tr><td><strong>Remaining Balance</strong></td><td className="table__num text-danger"><strong>{formatETB(selected.balanceDue)}</strong></td></tr>
              </tbody>
            </table>
          </div>
        </Modal>
      )}

      {showBatch && (
        <Modal
          title="Batch Generate Term Invoices"
          subtitle="Automatically checks approved scholarships and generates itemized invoices in one batch"
          onClose={() => setShowBatch(false)}
          footer={
            <>
              <button className="btn btn--secondary" onClick={() => setShowBatch(false)}>Cancel</button>
              <button className="btn btn--primary" onClick={handleBatch}>Generate for {students.length} Students</button>
            </>
          }
        >
          <form className="stack-md" onSubmit={handleBatch}>
            <label className="field">
              <span className="field__label">Fee Structure</span>
              <select className="select" value={batchForm.feeStructureId} onChange={(e) => setBatchForm({ ...batchForm, feeStructureId: e.target.value })}>
                {feeStructures.filter((f) => f.status === 'active').map((f) => (
                  <option key={f.id} value={f.id}>{f.gradeLevel} ({f.id})</option>
                ))}
              </select>
            </label>
            <label className="field">
              <span className="field__label">Billing Term</span>
              <input className="input" value={batchForm.term} onChange={(e) => setBatchForm({ ...batchForm, term: e.target.value })} required />
            </label>
            <label className="field">
              <span className="field__label">Due Date</span>
              <input type="date" className="input" value={batchForm.dueDate} onChange={(e) => setBatchForm({ ...batchForm, dueDate: e.target.value })} required />
            </label>
          </form>
        </Modal>
      )}
    </div>
  );
}
