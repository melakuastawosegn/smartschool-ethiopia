import React, { useState, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { CheckCircle2, AlertTriangle } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import { formatETB, todayISO } from '../../utils/format';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function ReconciliationView({ payments, reconciliations, onCloseDay }) {
  const { i18n } = useTranslation();
  const [date, setDate] = useState(todayISO());
  const [countedCash, setCountedCash] = useState('');
  const [notes, setNotes] = useState('');

  const summary = useMemo(() => {
    const byMethod = {};
    let cashTotal = 0;
    let digitalTotal = 0;
    payments
      .filter((p) => p.paymentDate === date)
      .forEach((p) => {
        byMethod[p.paymentMethod] = (byMethod[p.paymentMethod] || 0) + p.amountPaid;
        if (p.paymentMethod === 'Cash') cashTotal += p.amountPaid;
        else digitalTotal += p.amountPaid;
      });
    return { byMethod, cashTotal, digitalTotal, grandTotal: cashTotal + digitalTotal };
  }, [payments, date]);

  const parsedCounted = countedCash === '' ? summary.cashTotal : Number(countedCash);
  const discrepancy = Number((parsedCounted - summary.cashTotal).toFixed(2));

  const handleSubmit = (e) => {
    e.preventDefault();
    onCloseDay({
      date,
      systemCash: summary.cashTotal,
      systemDigital: summary.digitalTotal,
      countedCash: parsedCounted,
      discrepancy,
      notes,
      status: Math.abs(discrepancy) < 0.01 ? 'reconciled' : 'pending',
    });
    setNotes('');
    setCountedCash('');
  };

  return (
    <div className="stack-md">
      <div className="grid grid--2">
        <div className="card">
          <div className="card__header">
            <div>
              <h2 className="card__title">End-of-Day Cashier Closing</h2>
              <p className="card__subtitle">Compare system receipts against physical cash drawer</p>
            </div>
            <input type="date" className="input" value={date} onChange={(e) => setDate(e.target.value)} />
          </div>
          <div className="card__body stack-sm">
            {Object.entries(summary.byMethod).length === 0 && (
              <p className="text-muted">No payments recorded for {date}.</p>
            )}
            {Object.entries(summary.byMethod).map(([m, total]) => (
              <div className="receipt__row" key={m}>
                <span>{m}</span>
                <strong className="mono">{formatETB(total)}</strong>
              </div>
            ))}
            <div className="receipt__row" style={{ borderTop: '1px solid var(--color-border)', paddingTop: 8 }}>
              <span>Expected Physical Cash</span>
              <strong className="mono">{formatETB(summary.cashTotal)}</strong>
            </div>
            <div className="receipt__row">
              <span>Digital / Bank / POS Total</span>
              <strong className="mono">{formatETB(summary.digitalTotal)}</strong>
            </div>
            <div className="receipt__row receipt__total">
              <span>Grand Total</span>
              <span className="mono">{formatETB(summary.grandTotal)}</span>
            </div>
          </div>
        </div>

        <div className="card">
          <div className="card__header">
            <h3 className="card__title">Declare Physical Cash Counted</h3>
          </div>
          <form className="card__body stack-md" onSubmit={handleSubmit}>
            <label className="field">
              <span className="field__label">Physical Cash in Drawer (ETB)</span>
              <input
                type="number"
                step="0.01"
                className="input mono"
                placeholder={String(summary.cashTotal)}
                value={countedCash}
                onChange={(e) => setCountedCash(e.target.value)}
              />
            </label>
            {Math.abs(discrepancy) < 0.01 ? (
              <div className="banner banner--success"><CheckCircle2 size={16} /> <span>Cash drawer balanced (0.00 ETB variance).</span></div>
            ) : (
              <div className="banner banner--danger"><AlertTriangle size={16} /> <span>Variance detected: <strong className="mono">{formatETB(discrepancy)}</strong> — will be flagged for Bursar review.</span></div>
            )}
            <label className="field">
              <span className="field__label">Notes / Variance Explanation</span>
              <textarea className="textarea" placeholder="Optional closing note..." value={notes} onChange={(e) => setNotes(e.target.value)} />
            </label>
            <button type="submit" className="btn btn--primary">Submit Daily Closing</button>
          </form>
        </div>
      </div>

      <div className="card">
        <div className="card__header"><h3 className="card__title">Closing History</h3></div>
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr><th>Date</th><th>Cashier</th><th style={{ textAlign: 'right' }}>System Cash</th><th style={{ textAlign: 'right' }}>Counted</th><th style={{ textAlign: 'right' }}>Variance</th><th>Status</th></tr>
            </thead>
            <tbody>
              {reconciliations.map((r) => (
                <tr key={r.id}>
                  <td>{formatDualDate(r.date, i18n.language)}</td>
                  <td>{r.cashier}</td>
                  <td className="table__num">{formatETB(r.systemCash)}</td>
                  <td className="table__num">{formatETB(r.countedCash)}</td>
                  <td className={`table__num ${Math.abs(r.discrepancy) > 0.01 ? 'text-danger' : 'text-success'}`}>{formatETB(r.discrepancy)}</td>
                  <td><StatusPill status={r.status} label={r.status === 'pending' ? 'Flagged' : 'Reconciled'} /></td>
                </tr>
              ))}
              {reconciliations.length === 0 && (
                <tr><td colSpan={6} className="empty">No daily closings submitted yet.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
