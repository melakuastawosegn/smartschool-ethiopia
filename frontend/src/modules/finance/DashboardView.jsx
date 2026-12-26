import React from 'react';
import { Wallet, AlertTriangle, TrendingDown, PieChart, ArrowRight, FileText } from 'lucide-react';
import StatusPill from '../../components/StatusPill';
import { formatETB, formatCompactETB } from '../../utils/format';

export default function DashboardView({ metrics, cashflow, budgets, invoices = [], payments, onNavigate, onOpenReceipt }) {
  const maxCashflow = Math.max(...cashflow.map((c) => Math.max(c.income, c.expenses)), 1);
  const budgetAlerts = budgets.filter((b) => (b.actualAmount / b.plannedAmount) * 100 >= 80);

  // Fee Collection Donut Chart slices (Collected / Pending / Overdue)
  const activeInvoices = invoices.filter((i) => i.status !== 'voided');
  const collectedSlice = activeInvoices.reduce((s, i) => s + i.paidAmount, 0);
  const overdueSlice = activeInvoices.filter((i) => i.status === 'overdue').reduce((s, i) => s + i.balanceDue, 0);
  const pendingSlice = activeInvoices.filter((i) => i.status !== 'overdue').reduce((s, i) => s + i.balanceDue, 0);
  const donutTotal = Math.max(collectedSlice + overdueSlice + pendingSlice, 1);

  const collectedPct = Math.round((collectedSlice / donutTotal) * 100);
  const pendingPct = Math.round((pendingSlice / donutTotal) * 100);
  const overduePct = Math.max(0, 100 - collectedPct - pendingPct);

  const donutBg = `conic-gradient(
    var(--color-deep-green) 0% ${collectedPct}%,
    var(--color-sage-green) ${collectedPct}% ${collectedPct + pendingPct}%,
    var(--color-danger-strong) ${collectedPct + pendingPct}% 100%
  )`;

  return (
    <div className="stack-md">
      {/* 4 Signature KPI Cards with circular badges & View all -> */}
      <div className="grid grid--kpis">
        <div className="kpi">
          <span className="kpi__icon kpi__icon--success"><Wallet size={20} /></span>
          <div className="kpi__content">
            <span className="kpi__label">Net Collected</span>
            <span className="kpi__value">{formatCompactETB(metrics.netCollected)}</span>
            <button type="button" className="kpi__link" onClick={() => onNavigate('payments')}>
              View all <ArrowRight size={13} />
            </button>
          </div>
        </div>

        <div className="kpi kpi--warm">
          <span className="kpi__icon kpi__icon--warning"><FileText size={20} /></span>
          <div className="kpi__content">
            <span className="kpi__label">Outstanding Fees</span>
            <span className="kpi__value">{formatCompactETB(metrics.totalOutstanding)}</span>
            <button type="button" className="kpi__link" onClick={() => onNavigate('debts')}>
              {metrics.overdueCount} overdue <ArrowRight size={13} />
            </button>
          </div>
        </div>

        <div className="kpi">
          <span className="kpi__icon kpi__icon--danger"><TrendingDown size={20} /></span>
          <div className="kpi__content">
            <span className="kpi__label">Total Expenses</span>
            <span className="kpi__value">{formatCompactETB(metrics.totalExpenses)}</span>
            <button type="button" className="kpi__link" onClick={() => onNavigate('expenses')}>
              {metrics.pendingExpenses} pending POs <ArrowRight size={13} />
            </button>
          </div>
        </div>

        <div className="kpi">
          <span className="kpi__icon kpi__icon--accent"><PieChart size={20} /></span>
          <div className="kpi__content">
            <span className="kpi__label">Budget Utilization</span>
            <span className="kpi__value">{metrics.budgetUtilization.toFixed(1)}%</span>
            <button type="button" className="kpi__link" onClick={() => onNavigate('budgets')}>
              {budgetAlerts.length} alert(s) <ArrowRight size={13} />
            </button>
          </div>
        </div>
      </div>

      {/* Fee Collection Donut + Cash Flow Chart */}
      <div className="grid grid--2">
        <div className="card">
          <div className="card__header">
            <div>
              <h2 className="card__title">Cash Flow Overview</h2>
              <p className="card__subtitle">Income vs. operating expenses (months with * are projected)</p>
            </div>
            <div style={{ display: 'flex', gap: 12, fontSize: 12, color: 'var(--color-text-secondary)' }}>
              <span style={{ display: 'flex', alignItems: 'center', gap: 5 }}>
                <span style={{ width: 10, height: 10, borderRadius: 2, background: 'var(--color-forest-green)' }} /> Income
              </span>
              <span style={{ display: 'flex', alignItems: 'center', gap: 5 }}>
                <span style={{ width: 10, height: 10, borderRadius: 2, background: 'var(--color-sage-green)' }} /> Expenses
              </span>
            </div>
          </div>
          <div className="card__body">
            <div className="chart">
              {cashflow.map((item) => (
                <div className="chart__col" key={item.month}>
                  <div className="chart__bars">
                    <div
                      className="chart__bar chart__bar--income"
                      style={{ height: `${Math.round((item.income / maxCashflow) * 100)}%` }}
                      title={`Income: ${formatCompactETB(item.income)}`}
                    />
                    <div
                      className="chart__bar chart__bar--expense"
                      style={{ height: `${Math.round((item.expenses / maxCashflow) * 100)}%` }}
                      title={`Expenses: ${formatCompactETB(item.expenses)}`}
                    />
                  </div>
                  <span className="chart__label">{item.month}</span>
                </div>
              ))}
            </div>
          </div>
        </div>

        <div className="card">
          <div className="card__header">
            <div>
              <h2 className="card__title">Fee Collection Breakdown</h2>
              <p className="card__subtitle">Current term invoice ledger status</p>
            </div>
            <button type="button" className="kpi__link" onClick={() => onNavigate('invoices')}>
              View all <ArrowRight size={13} />
            </button>
          </div>
          <div className="card__body" style={{ display: 'flex', alignItems: 'center', minHeight: 220 }}>
            <div className="donut-wrap" style={{ width: '100%' }}>
              <div className="donut" style={{ background: donutBg }}>
                <div className="donut__hole">
                  <span className="text-muted">Total</span>
                  <strong className="mono" style={{ fontSize: 13, color: 'var(--color-deep-green)' }}>
                    {formatCompactETB(collectedSlice + pendingSlice + overdueSlice)}
                  </strong>
                </div>
              </div>
              <div className="donut__legend">
                <div className="donut__item">
                  <span className="donut__dot" style={{ background: 'var(--color-deep-green)' }} />
                  <div>
                    <div style={{ fontWeight: 600 }}>Collected</div>
                    <div className="mono text-muted">{formatETB(collectedSlice)} ({collectedPct}%)</div>
                  </div>
                </div>
                <div className="donut__item">
                  <span className="donut__dot" style={{ background: 'var(--color-sage-green)' }} />
                  <div>
                    <div style={{ fontWeight: 600 }}>Pending</div>
                    <div className="mono text-muted">{formatETB(pendingSlice)} ({pendingPct}%)</div>
                  </div>
                </div>
                <div className="donut__item">
                  <span className="donut__dot" style={{ background: 'var(--color-danger-strong)' }} />
                  <div>
                    <div style={{ fontWeight: 600 }}>Overdue</div>
                    <div className="mono text-muted">{formatETB(overdueSlice)} ({overduePct}%)</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Budget Alerts + Recent Receipts */}
      <div className="grid grid--2">
        <div className="card">
          <div className="card__header">
            <div>
              <h2 className="card__title">Budget Control Alerts</h2>
              <p className="card__subtitle">80% warning &bull; 100% hard limit</p>
            </div>
            <button type="button" className="btn btn--secondary btn--sm" onClick={() => onNavigate('budgets')}>
              Open Budgets
            </button>
          </div>
          <div className="card__body stack-md">
            {budgets.map((b) => {
              const pct = b.plannedAmount > 0 ? (b.actualAmount / b.plannedAmount) * 100 : 0;
              const barCls = pct >= 100 ? 'progress__bar--danger' : pct >= 80 ? 'progress__bar--warning' : 'progress__bar--ok';
              return (
                <div key={b.id} className="stack-sm">
                  <div className="row-between">
                    <strong style={{ fontSize: 13 }}>{b.department}</strong>
                    <span className="mono" style={{ fontSize: 11.5, color: 'var(--color-text-secondary)' }}>
                      {formatCompactETB(b.actualAmount)} / {formatCompactETB(b.plannedAmount)} ({pct.toFixed(0)}%)
                    </span>
                  </div>
                  <div className="progress">
                    <div className={`progress__bar ${barCls}`} style={{ width: `${Math.min(100, pct)}%` }} />
                  </div>
                </div>
              );
            })}
            {budgetAlerts.length > 0 && (
              <div className="banner banner--warning">
                <AlertTriangle size={16} />
                <span>
                  Alert on: <strong>{budgetAlerts.map((b) => b.department).join(', ')}</strong>.
                </span>
              </div>
            )}
          </div>
        </div>

        <div className="card">
          <div className="card__header">
            <div>
              <h2 className="card__title">Recent Payment Receipts</h2>
              <p className="card__subtitle">Verified transactions with sequential receipt numbers</p>
            </div>
            <button type="button" className="btn btn--secondary btn--sm" onClick={() => onNavigate('payments')}>
              View Ledger
            </button>
          </div>
          <div className="table-wrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Receipt No</th>
                  <th>Student</th>
                  <th>Method</th>
                  <th style={{ textAlign: 'right' }}>Amount</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                {payments.slice(0, 5).map((p) => (
                  <tr key={p.id}>
                    <td className="mono"><strong>{p.receiptNo}</strong></td>
                    <td>{p.studentName}<div className="text-muted">{p.grade}</div></td>
                    <td><StatusPill status="paid" label={p.paymentMethod} /></td>
                    <td className="table__num">{formatETB(p.amountPaid)}</td>
                    <td className="table__actions">
                      <button type="button" className="btn btn--secondary btn--sm" onClick={() => onOpenReceipt(p)}>
                        Receipt
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  );
}
