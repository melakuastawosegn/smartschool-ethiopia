import React from 'react';
import { Printer } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import { formatETB } from '../../utils/format';

/**
 * Restricted Student / Parent self-service view (own linked student only!).
 */
export default function ParentPortalView({ studentId, students, invoices, payments, onOpenReceipt }) {
  const student = students.find((s) => s.id === studentId);
  const myInvoices = invoices.filter((i) => i.studentId === studentId);
  const myPayments = payments.filter((p) => p.studentId === studentId);
  const totalDue = myInvoices.reduce((acc, i) => acc + i.balanceDue, 0);

  return (
    <div className="stack-md">
      <div className="grid grid--kpis">
        <div className="kpi">
          <span className="kpi__label">Student</span>
          <strong style={{ fontSize: 16 }}>{student?.name || 'Student'}</strong>
          <span className="text-muted">{student?.grade} · {student?.admissionNo}</span>
        </div>
        <div className="kpi">
          <span className="kpi__label">Total Balance Due</span>
          <span className={`kpi__value ${totalDue > 0 ? 'text-danger' : 'text-success'}`}>{formatETB(totalDue)}</span>
          <span className="text-muted">{totalDue === 0 ? 'Cleared for term' : 'Payment pending'}</span>
        </div>
      </div>

      <div className="card">
        <div className="card__header"><h2 className="card__title">My Invoices</h2></div>
        <div className="table-wrap">
          <table className="table">
            <thead><tr><th>Invoice</th><th>Term</th><th>Due Date</th><th style={{ textAlign: 'right' }}>Total</th><th style={{ textAlign: 'right' }}>Balance</th><th>Status</th></tr></thead>
            <tbody>
              {myInvoices.map((inv) => (
                <tr key={inv.id}>
                  <td className="mono">{inv.invoiceNo}</td>
                  <td>{inv.term}</td>
                  <td>{inv.dueDate}</td>
                  <td className="table__num">{formatETB(inv.totalAmount)}</td>
                  <td className="table__num">{formatETB(inv.balanceDue)}</td>
                  <td><StatusPill status={inv.status} /></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      <div className="card">
        <div className="card__header"><h3 className="card__title">My Payment Receipts</h3></div>
        <div className="table-wrap">
          <table className="table">
            <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th style={{ textAlign: 'right' }}>Amount</th><th></th></tr></thead>
            <tbody>
              {myPayments.map((p) => (
                <tr key={p.id}>
                  <td className="mono">{p.receiptNo}</td>
                  <td>{p.paymentDate}</td>
                  <td>{p.paymentMethod}</td>
                  <td className="table__num">{formatETB(p.amountPaid)}</td>
                  <td className="table__actions">
                    <button className="btn btn--secondary btn--sm" onClick={() => onOpenReceipt(p)}><Printer size={13} /> Receipt</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
