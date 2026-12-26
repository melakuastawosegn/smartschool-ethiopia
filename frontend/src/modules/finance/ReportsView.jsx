import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Download, Printer } from 'lucide-react';
import { formatETB, downloadCSV, daysOverdueFrom, agingBucket } from '../../utils/format';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function ReportsView({ metrics, invoices, payments, expenses }) {
  const { i18n } = useTranslation();
  const [tab, setTab] = useState('income');

  const exportCurrent = () => {
    if (tab === 'cashbook') {
      downloadCSV(
        'daily_cashbook.csv',
        ['Receipt No', 'Date', 'Student', 'Method', 'Reference', 'Amount (ETB)'],
        payments.map((p) => [p.receiptNo, p.paymentDate, p.studentName, p.paymentMethod, p.referenceNo, p.amountPaid.toFixed(2)])
      );
    } else if (tab === 'aging') {
      downloadCSV(
        'aging_balance.csv',
        ['Invoice No', 'Student', 'Grade', 'Due Date', 'Days Overdue', 'Bucket', 'Balance Due (ETB)'],
        invoices.filter((i) => i.balanceDue > 0).map((i) => {
          const d = daysOverdueFrom(i.dueDate, i.balanceDue);
          return [i.invoiceNo, i.studentName, i.grade, i.dueDate, d, agingBucket(d), i.balanceDue.toFixed(2)];
        })
      );
    } else if (tab === 'expenses') {
      downloadCSV(
        'expense_ledger.csv',
        ['Voucher', 'Date', 'Department', 'Vendor', 'Category', 'Status', 'Amount (ETB)'],
        expenses.map((e) => [e.voucherNo, e.date, e.department, e.vendor, e.category, e.status, e.amount.toFixed(2)])
      );
    } else {
      downloadCSV(
        'income_and_expenditure.csv',
        ['Line Item', 'Amount (ETB)'],
        [
          ['Net Fee Collections', metrics.netCollected.toFixed(2)],
          ['Outstanding Receivables', metrics.totalOutstanding.toFixed(2)],
          ['Approved / Disbursed Expenses', metrics.totalExpenses.toFixed(2)],
          ['Net Operating Surplus', (metrics.netCollected - metrics.totalExpenses).toFixed(2)],
        ]
      );
    }
  };

  return (
    <div className="card">
      <div className="card__header">
        <div>
          <h2 className="card__title">Accounting & Financial Reports</h2>
          <p className="card__subtitle">Exportable CSV & printable management statements</p>
        </div>
        <div className="toolbar no-print">
          <button className="btn btn--secondary" onClick={exportCurrent}><Download size={14} /> Export CSV</button>
          <button className="btn btn--primary" onClick={() => window.print()}><Printer size={14} /> Print PDF</button>
        </div>
      </div>

      <div className="tabs no-print" style={{ padding: '0 20px' }}>
        <button className={`tabs__btn ${tab === 'income' ? 'tabs__btn--active' : ''}`} onClick={() => setTab('income')}>Income & Expenditure</button>
        <button className={`tabs__btn ${tab === 'cashbook' ? 'tabs__btn--active' : ''}`} onClick={() => setTab('cashbook')}>Daily Cashbook</button>
        <button className={`tabs__btn ${tab === 'aging' ? 'tabs__btn--active' : ''}`} onClick={() => setTab('aging')}>Aging Balance</button>
        <button className={`tabs__btn ${tab === 'expenses' ? 'tabs__btn--active' : ''}`} onClick={() => setTab('expenses')}>Expense Ledger</button>
      </div>

      <div className="card__body">
        {tab === 'income' && (
          <table className="table">
            <thead><tr><th>Account Line</th><th style={{ textAlign: 'right' }}>Amount (ETB)</th></tr></thead>
            <tbody>
              <tr><td>Total Fee Collections (Net of Approved Refunds)</td><td className="table__num text-success"><strong>{formatETB(metrics.netCollected)}</strong></td></tr>
              <tr><td>Total Operating Expenses (Approved / Disbursed)</td><td className="table__num text-danger"><strong>{formatETB(metrics.totalExpenses)}</strong></td></tr>
              <tr><td>Outstanding Student Receivables</td><td className="table__num">{formatETB(metrics.totalOutstanding)}</td></tr>
              <tr><td><strong>Net Operating Surplus / (Deficit)</strong></td><td className="table__num"><strong>{formatETB(metrics.netCollected - metrics.totalExpenses)}</strong></td></tr>
            </tbody>
          </table>
        )}

        {tab === 'cashbook' && (
          <table className="table">
            <thead><tr><th>Receipt</th><th>Date</th><th>Student</th><th>Method</th><th style={{ textAlign: 'right' }}>Amount</th></tr></thead>
            <tbody>
              {payments.map((p) => (
                <tr key={p.id}>
                  <td className="mono">{p.receiptNo}</td>
                  <td>{formatDualDate(p.paymentDate, i18n.language)}</td>
                  <td>{p.studentName}</td>
                  <td>{p.paymentMethod}</td>
                  <td className="table__num">{formatETB(p.amountPaid)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}

        {tab === 'aging' && (
          <table className="table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Due Date</th><th>Bucket</th><th style={{ textAlign: 'right' }}>Balance Due</th></tr></thead>
            <tbody>
              {invoices.filter((i) => i.balanceDue > 0 && i.status !== 'voided').map((i) => {
                const days = daysOverdueFrom(i.dueDate, i.balanceDue);
                return (
                  <tr key={i.id}>
                    <td className="mono">{i.invoiceNo}</td>
                    <td>{i.studentName}</td>
                    <td>{i.dueDate}</td>
                    <td>{agingBucket(days)}</td>
                    <td className="table__num">{formatETB(i.balanceDue)}</td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        )}

        {tab === 'expenses' && (
          <table className="table">
            <thead><tr><th>Voucher</th><th>Date</th><th>Department</th><th>Vendor</th><th>Status</th><th style={{ textAlign: 'right' }}>Amount</th></tr></thead>
            <tbody>
              {expenses.map((e) => (
                <tr key={e.id}>
                  <td className="mono">{e.voucherNo}</td>
                  <td>{e.date}</td>
                  <td>{e.department}</td>
                  <td>{e.vendor}</td>
                  <td>{e.status}</td>
                  <td className="table__num">{formatETB(e.amount)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
}
