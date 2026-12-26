import React from 'react';
import { Printer, CheckCircle2 } from 'lucide-react';
import Modal from './Modal';
import { formatETB } from '../utils/format';

export default function ReceiptModal({ payment, school, onClose }) {
  if (!payment) return null;

  return (
    <Modal
      title={`Official Payment Receipt — ${payment.receiptNo}`}
      subtitle="Verifiable institutional payment record"
      onClose={onClose}
      footer={
        <>
          <button className="btn btn--secondary" onClick={onClose}>Close</button>
          <button className="btn btn--primary" onClick={() => window.print()}>
            <Printer size={15} /> Print Receipt
          </button>
        </>
      }
    >
      <div className="receipt">
        <div className="receipt__header">
          <div style={{ fontWeight: 700, fontSize: 16 }}>{school.name}</div>
          <div className="text-muted">{school.address} · Tel: {school.phone}</div>
          <div className="text-muted">TIN: {school.tinNumber}</div>
          <div style={{ marginTop: 8, fontWeight: 700, letterSpacing: '0.06em', fontSize: 12 }}>
            OFFICIAL FEE RECEIPT
          </div>
        </div>

        <div className="receipt__row">
          <span className="text-muted">Receipt No</span>
          <strong className="mono">{payment.receiptNo}</strong>
        </div>
        <div className="receipt__row">
          <span className="text-muted">Invoice No</span>
          <span className="mono">{payment.invoiceNo}</span>
        </div>
        <div className="receipt__row">
          <span className="text-muted">Student</span>
          <strong>{payment.studentName} ({payment.grade})</strong>
        </div>
        <div className="receipt__row">
          <span className="text-muted">Payment Date</span>
          <span>{payment.paymentDate}</span>
        </div>
        <div className="receipt__row">
          <span className="text-muted">Payment Method</span>
          <span>{payment.paymentMethod}</span>
        </div>
        <div className="receipt__row">
          <span className="text-muted">Reference No</span>
          <span className="mono">{payment.referenceNo}</span>
        </div>
        <div className="receipt__row">
          <span className="text-muted">Recorded By</span>
          <span>{payment.recordedBy}</span>
        </div>

        <div className="receipt__row receipt__total">
          <span>Amount Paid</span>
          <span className="mono">{formatETB(payment.amountPaid)}</span>
        </div>

        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 6, color: 'var(--color-success)', fontSize: 12, fontWeight: 600 }}>
          <CheckCircle2 size={14} /> Verified Transaction · Immutable Ledger Copy
        </div>
      </div>
    </Modal>
  );
}
