import React, { useState } from 'react';
import { ShieldCheck, Send } from 'lucide-react';
import { formatETB } from '../../utils/format';

/**
 * Optional Module 10 — Payment Gateway Checkout & Signed Webhook Simulator.
 */
export default function GatewayView({ invoices, onSimulateWebhook }) {
  const payable = invoices.filter((i) => i.balanceDue > 0 && i.status !== 'voided');
  const [provider, setProvider] = useState('Telebirr');
  const [invoiceId, setInvoiceId] = useState(payable[0]?.id || '');
  const [amount, setAmount] = useState(payable[0]?.balanceDue || 0);
  const [ref, setRef] = useState(`TLB-${Math.floor(100000000 + Math.random() * 899999999)}`);

  const selectedInvoice = payable.find((i) => i.id === Number(invoiceId)) || payable[0];

  const handleSubmit = (e) => {
    e.preventDefault();
    if (!selectedInvoice) return;
    onSimulateWebhook({
      invoiceId: selectedInvoice.id,
      amountPaid: Number(amount),
      paymentMethod: provider,
      referenceNo: ref,
    });
    setRef(`${provider === 'Telebirr' ? 'TLB' : provider === 'Chapa' ? 'CHP' : 'CBEB'}-${Math.floor(100000000 + Math.random() * 899999999)}`);
  };

  return (
    <div className="stack-md">
      <div className="banner banner--info">
        <ShieldCheck size={16} />
        <span><strong>Optional Module 10 (Sandbox):</strong> Simulates signed HMAC SHA-256 webhook callbacks from Telebirr, CBE Birr, or Chapa with idempotent transaction references.</span>
      </div>

      <div className="grid grid--2">
        <div className="card">
          <div className="card__header"><h2 className="card__title">Online Payment Checkout</h2></div>
          <form className="card__body stack-md" onSubmit={handleSubmit}>
            <label className="field">
              <span className="field__label">Provider</span>
              <select className="select" value={provider} onChange={(e) => setProvider(e.target.value)}>
                <option value="Telebirr">Telebirr</option>
                <option value="CBE Birr">CBE Birr</option>
                <option value="Chapa">Chapa</option>
              </select>
            </label>
            <label className="field">
              <span className="field__label">Invoice</span>
              <select
                className="select"
                value={selectedInvoice?.id || ''}
                onChange={(e) => {
                  const inv = payable.find((i) => i.id === Number(e.target.value));
                  setInvoiceId(e.target.value);
                  if (inv) setAmount(inv.balanceDue);
                }}
              >
                {payable.map((i) => <option key={i.id} value={i.id}>{i.invoiceNo} — {i.studentName} ({formatETB(i.balanceDue)})</option>)}
              </select>
            </label>
            <label className="field">
              <span className="field__label">Amount (ETB)</span>
              <input type="number" min="1" max={selectedInvoice?.balanceDue || 999999} step="0.01" className="input mono" value={amount} onChange={(e) => setAmount(e.target.value)} required />
            </label>
            <label className="field">
              <span className="field__label">Idempotent Provider Reference</span>
              <input className="input mono" value={ref} onChange={(e) => setRef(e.target.value)} required />
            </label>
            <button type="submit" className="btn btn--accent" disabled={!selectedInvoice}>
              <Send size={15} /> Simulate Signed Webhook Payment
            </button>
          </form>
        </div>

        <div className="card">
          <div className="card__header"><h3 className="card__title">Webhook Contract Preview</h3></div>
          <div className="card__body stack-sm">
            <p className="text-muted">Laravel endpoint: <code className="mono">POST /api/v1/finance/gateway/webhook</code></p>
            <p className="text-muted">Header: <code className="mono">X-Signature: hmac_sha256(body, secret)</code></p>
            <pre style={{ background: 'var(--color-sidebar-bg)', color: 'var(--color-sidebar-text)', padding: 14, borderRadius: 8, fontSize: 12, overflowX: 'auto' }} className="mono">
{JSON.stringify({
  invoice_id: selectedInvoice?.id || null,
  amount_paid: Number(amount) || 0,
  payment_method: provider,
  reference_no: ref,
}, null, 2)}
            </pre>
          </div>
        </div>
      </div>
    </div>
  );
}
