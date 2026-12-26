import React, { useState } from 'react';
import Modal from './Modal';
import { formatETB, todayISO } from '../utils/format';

export default function CollectPaymentModal({ invoice, onClose, onSubmit }) {
  const [amount, setAmount] = useState(String(invoice?.balanceDue || 0));
  const [method, setMethod] = useState('Telebirr');
  const [ref, setRef] = useState('');
  const [date, setDate] = useState(todayISO());
  const [error, setError] = useState('');

  if (!invoice) return null;

  const handleSubmit = (e) => {
    e.preventDefault();
    const numeric = Number(amount);
    if (!numeric || numeric <= 0 || numeric > invoice.balanceDue) {
      setError(`Amount must be between 0.01 and ${formatETB(invoice.balanceDue)}.`);
      return;
    }
    if (method !== 'Cash' && !ref.trim()) {
      setError('Reference number is required for digital, POS, or bank payments.');
      return;
    }
    setError('');
    onSubmit({
      invoiceId: invoice.id,
      amountPaid: numeric,
      paymentMethod: method,
      referenceNo: ref.trim() || `CASH-${Date.now().toString().slice(-6)}`,
      paymentDate: date,
    });
  };

  return (
    <Modal
      title={`Collect Payment — ${invoice.invoiceNo}`}
      subtitle={`${invoice.studentName} · Balance due: ${formatETB(invoice.balanceDue)}`}
      onClose={onClose}
      footer={
        <>
          <button className="btn btn--secondary" onClick={onClose}>Cancel</button>
          <button className="btn btn--primary" onClick={handleSubmit}>Record Payment & Issue Receipt</button>
        </>
      }
    >
      <form className="stack-md" onSubmit={handleSubmit}>
        {error && <div className="banner banner--danger">{error}</div>}
        <label className="field">
          <span className="field__label">Amount Paid (ETB)</span>
          <input type="number" min="0.01" max={invoice.balanceDue} step="0.01" className="input mono" value={amount} onChange={(e) => setAmount(e.target.value)} required />
        </label>
        <div className="grid grid--2">
          <label className="field">
            <span className="field__label">Payment Method</span>
            <select className="select" value={method} onChange={(e) => setMethod(e.target.value)}>
              <option value="Cash">Cash</option>
              <option value="Bank Transfer">Bank Transfer</option>
              <option value="POS">POS</option>
              <option value="Telebirr">Telebirr</option>
              <option value="CBE Birr">CBE Birr</option>
              <option value="Chapa">Chapa</option>
            </select>
          </label>
          <label className="field">
            <span className="field__label">Payment Date</span>
            <input type="date" className="input" value={date} onChange={(e) => setDate(e.target.value)} required />
          </label>
        </div>
        <label className="field">
          <span className="field__label">Transaction / Reference No (must be unique)</span>
          <input className="input mono" placeholder={method === 'Cash' ? 'Optional for cash' : 'e.g., TLB-994827105'} value={ref} onChange={(e) => setRef(e.target.value)} />
        </label>
      </form>
    </Modal>
  );
}
