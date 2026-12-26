import React, { useState, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { Printer, CreditCard } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import { formatETB } from '../../utils/format';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function PaymentsView({ payments, invoices, canCollect, onCollect, onOpenReceipt }) {
  const { i18n } = useTranslation();
  const [method, setMethod] = useState('all');

  const filtered = useMemo(() => {
    return payments.filter((p) => method === 'all' || p.paymentMethod === method);
  }, [payments, method]);

  const firstPayable = invoices.find((i) => i.balanceDue > 0 && i.status !== 'voided');

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">Fee Collection & Receipts Ledger</h2>
          <p className="card__subtitle">Cash, Bank Transfer, POS, Telebirr, CBE Birr & Chapa with unique reference numbers</p>
        </div>
        <div className="toolbar">
          <select className="select" value={method} onChange={(e) => setMethod(e.target.value)}>
            <option value="all">All Methods</option>
            <option value="Cash">Cash</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="POS">POS</option>
            <option value="Telebirr">Telebirr</option>
            <option value="CBE Birr">CBE Birr</option>
            <option value="Chapa">Chapa</option>
          </select>
          {canCollect && firstPayable && (
            <button className="btn btn--primary" onClick={() => onCollect(firstPayable)}>
              <CreditCard size={15} /> Collect Payment
            </button>
          )}
        </div>
      </div>

      <div className="table-wrap">
        <table className="table">
          <thead>
            <tr>
              <th>Receipt No</th>
              <th>Invoice No</th>
              <th>Student</th>
              <th>Method</th>
              <th>Reference</th>
              <th>Date</th>
              <th>Recorded By</th>
              <th style={{ textAlign: 'right' }}>Amount</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {filtered.map((p) => (
              <tr key={p.id}>
                <td className="mono"><strong>{p.receiptNo}</strong></td>
                <td className="mono">{p.invoiceNo}</td>
                <td>{p.studentName} <div className="text-muted">{p.grade}</div></td>
                <td><StatusPill status="paid" label={p.paymentMethod} /></td>
                <td className="mono">{p.referenceNo}</td>
                <td>{formatDualDate(p.paymentDate, i18n.language)}</td>
                <td>{p.recordedBy}</td>
                <td className="table__num"><strong>{formatETB(p.amountPaid)}</strong></td>
                <td className="table__actions">
                  <button className="btn btn--secondary btn--sm" onClick={() => onOpenReceipt(p)}>
                    <Printer size={13} /> Receipt
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
