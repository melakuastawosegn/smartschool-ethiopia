import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Send, CreditCard, CalendarPlus } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import Modal from '../../components/Modal';
import { formatETB, daysOverdueFrom, agingBucket } from '../../utils/format';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function DebtsView({ invoices, paymentPlans, canCollect, canManage, onCollect, onSendReminder, onCreatePlan }) {
  const { i18n } = useTranslation();
  const [planInvoice, setPlanInvoice] = useState(null);
  const [months, setMonths] = useState(2);

  const openInvoices = invoices.filter((i) => i.balanceDue > 0 && i.status !== 'voided');

  const buckets = { 'Current': 0, '1–30 Days': 0, '31–60 Days': 0, '61–90 Days': 0, '90+ Days': 0 };
  openInvoices.forEach((inv) => {
    const bucket = agingBucket(daysOverdueFrom(inv.dueDate, inv.balanceDue));
    buckets[bucket] += inv.balanceDue;
  });

  const handleCreatePlan = () => {
    if (!planInvoice) return;
    onCreatePlan(planInvoice, months);
    setPlanInvoice(null);
  };

  return (
    <div className="stack-md">
      <div className="grid grid--kpis">
        {Object.entries(buckets).map(([label, amount]) => (
          <div className="kpi" key={label}>
            <span className="kpi__label">{label}</span>
            <span className={`kpi__value ${label === '90+ Days' || label === '61–90 Days' ? 'text-danger' : ''}`}>
              {formatETB(amount)}
            </span>
          </div>
        ))}
      </div>

      <div className="card">
        <div className="card__header">
          <div>
            <h2 className="card__title">Outstanding Fee Balances & Follow-Up Queue</h2>
            <p className="card__subtitle">30 / 60 / 90+ day aging buckets, payment plans & guardian reminders</p>
          </div>
        </div>
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Invoice</th>
                <th>Student</th>
                <th>Due Date</th>
                <th>Aging</th>
                <th style={{ textAlign: 'right' }}>Balance Due</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              {openInvoices.map((inv) => {
                const days = daysOverdueFrom(inv.dueDate, inv.balanceDue);
                const bucket = agingBucket(days);
                return (
                  <tr key={inv.id}>
                    <td className="mono"><strong>{inv.invoiceNo}</strong></td>
                    <td>{inv.studentName}<div className="text-muted">{inv.grade}</div></td>
                    <td>{formatDualDate(inv.dueDate, i18n.language)}</td>
                    <td>
                      <StatusPill status={days > 60 ? 'overdue' : days > 0 ? 'warning' : 'issued'} label={days > 0 ? `${days}d (${bucket})` : 'Current'} />
                    </td>
                    <td className="table__num"><strong>{formatETB(inv.balanceDue)}</strong></td>
                    <td><StatusPill status={inv.status} /></td>
                    <td className="table__actions">
                      {canManage && (
                        <>
                          <button className="btn btn--secondary btn--sm" onClick={() => onSendReminder(inv)}>
                            <Send size={13} /> Remind
                          </button>
                          <button className="btn btn--secondary btn--sm" onClick={() => setPlanInvoice(inv)}>
                            <CalendarPlus size={13} /> Plan
                          </button>
                        </>
                      )}
                      {canCollect && (
                        <button className="btn btn--accent btn--sm" onClick={() => onCollect(inv)}>
                          <CreditCard size={13} /> Pay
                        </button>
                      )}
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </div>

      <div className="card">
        <div className="card__header">
          <h3 className="card__title">Active Payment Plans</h3>
        </div>
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr><th>Plan ID</th><th>Invoice</th><th>Student</th><th>Installments</th><th style={{ textAlign: 'right' }}>Total</th><th>Status</th></tr>
            </thead>
            <tbody>
              {paymentPlans.map((pp) => (
                <tr key={pp.id}>
                  <td className="mono">{pp.id}</td>
                  <td className="mono">{pp.invoiceNo}</td>
                  <td>{pp.studentName}</td>
                  <td>{pp.installments.map((i) => `${i.label}: ${formatETB(i.amount)} (${i.dueDate})`).join(' · ')}</td>
                  <td className="table__num">{formatETB(pp.totalDue)}</td>
                  <td><StatusPill status={pp.status} /></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      {planInvoice && (
        <Modal
          title={`Create Payment Plan — ${planInvoice.invoiceNo}`}
          subtitle={`${planInvoice.studentName} · Balance: ${formatETB(planInvoice.balanceDue)}`}
          onClose={() => setPlanInvoice(null)}
          footer={
            <>
              <button className="btn btn--secondary" onClick={() => setPlanInvoice(null)}>Cancel</button>
              <button className="btn btn--primary" onClick={handleCreatePlan}>Save Payment Plan</button>
            </>
          }
        >
          <label className="field">
            <span className="field__label">Split Into Monthly Installments</span>
            <select className="select" value={months} onChange={(e) => setMonths(Number(e.target.value))}>
              <option value={2}>2 Installments ({formatETB(planInvoice.balanceDue / 2)} each)</option>
              <option value={3}>3 Installments ({formatETB(planInvoice.balanceDue / 3)} each)</option>
              <option value={4}>4 Installments ({formatETB(planInvoice.balanceDue / 4)} each)</option>
            </select>
          </label>
        </Modal>
      )}
    </div>
  );
}
