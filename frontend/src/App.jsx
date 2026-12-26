import React, { useState, useMemo, useEffect } from 'react';
import {
  LayoutDashboard,
  Layers,
  FileText,
  CreditCard,
  Award,
  Receipt,
  PieChart,
  AlertTriangle,
  RotateCcw,
  Calculator,
  BarChart3,
  ShieldCheck,
  Globe,
  Menu,
  X,
  UserCheck,
  BookOpen,
  Shield,
  LogOut,
} from 'lucide-react';
import {
  SCHOOL_PROFILE,
  INITIAL_STUDENTS,
  INITIAL_FEE_STRUCTURES,
  INITIAL_SCHOLARSHIPS,
  INITIAL_INVOICES,
  INITIAL_PAYMENTS,
  INITIAL_BUDGETS,
  INITIAL_EXPENSES,
  INITIAL_PAYMENT_PLANS,
  INITIAL_REFUNDS,
  INITIAL_AUDIT_LOGS,
  INITIAL_CASHFLOW,
} from './data/seedData';
import { ROLES, ROLE_PROFILES, can } from './utils/rbac';
import { formatETB, nowDisplay, todayISO } from './utils/format';
import { checkBackendHealth } from './api/financeApi';

import DashboardView from './modules/finance/DashboardView';
import FeeStructuresView from './modules/finance/FeeStructuresView';
import InvoicesView from './modules/finance/InvoicesView';
import PaymentsView from './modules/finance/PaymentsView';
import ScholarshipsView from './modules/finance/ScholarshipsView';
import ExpensesView from './modules/finance/ExpensesView';
import BudgetsView from './modules/finance/BudgetsView';
import DebtsView from './modules/finance/DebtsView';
import RefundsView from './modules/finance/RefundsView';
import ReconciliationView from './modules/finance/ReconciliationView';
import ReportsView from './modules/finance/ReportsView';
import AuditLogView from './modules/finance/AuditLogView';
import GatewayView from './modules/finance/GatewayView';
import ParentPortalView from './modules/finance/ParentPortalView';
import LoginView from './modules/finance/LoginView';

import CollectPaymentModal from './components/CollectPaymentModal';
import ReceiptModal from './components/ReceiptModal';

const NAV_ITEMS = [
  { key: 'dashboard',        label: 'Dashboard',           icon: LayoutDashboard, section: 'Overview' },
  { key: 'portal-statement', label: 'My Fee Statement',    icon: BookOpen,        section: 'Portal' },
  { key: 'fee-structures',   label: 'Fee Structures',      icon: Layers,          section: 'Billing & Revenue' },
  { key: 'invoices',         label: 'Invoices & Billing',  icon: FileText,        section: 'Billing & Revenue' },
  { key: 'payments',         label: 'Payments & Receipts', icon: CreditCard,      section: 'Billing & Revenue' },
  { key: 'scholarships',     label: 'Scholarships & Aid',  icon: Award,           section: 'Billing & Revenue' },
  { key: 'debts',            label: 'Debts & Plans',       icon: AlertTriangle,   section: 'Billing & Revenue' },
  { key: 'expenses',         label: 'Expenses & POs',      icon: Receipt,         section: 'Spending & Control' },
  { key: 'budgets',          label: 'Budgets (80%/100%)',  icon: PieChart,        section: 'Spending & Control' },
  { key: 'refunds',          label: 'Refunds & Memos',     icon: RotateCcw,       section: 'Spending & Control' },
  { key: 'reconciliation',   label: 'Daily Closing',       icon: Calculator,      section: 'Spending & Control' },
  { key: 'reports',          label: 'Reports & Export',    icon: BarChart3,       section: 'Oversight' },
  { key: 'audit-log',        label: 'Audit Trail',         icon: ShieldCheck,     section: 'Oversight' },
  { key: 'gateway',          label: 'Payment Gateway',     icon: Globe,           section: 'Optional' },
];

export default function App() {
  const [role, setRole] = useState(ROLES.ACCOUNTANT);
  const [activeTab, setActiveTab] = useState('dashboard');
  const [showLogin, setShowLogin] = useState(false);
  const [mobileMenu, setMobileMenu] = useState(false);
  const [apiOnline, setApiOnline] = useState(false);

  const [students] = useState(INITIAL_STUDENTS);
  const [feeStructures, setFeeStructures] = useState(INITIAL_FEE_STRUCTURES);
  const [scholarships, setScholarships] = useState(INITIAL_SCHOLARSHIPS);
  const [invoices, setInvoices] = useState(INITIAL_INVOICES);
  const [payments, setPayments] = useState(INITIAL_PAYMENTS);
  const [budgets, setBudgets] = useState(INITIAL_BUDGETS);
  const [expenses, setExpenses] = useState(INITIAL_EXPENSES);
  const [paymentPlans, setPaymentPlans] = useState(INITIAL_PAYMENT_PLANS);
  const [refunds, setRefunds] = useState(INITIAL_REFUNDS);
  const [reconciliations, setReconciliations] = useState([]);
  const [auditLogs, setAuditLogs] = useState(INITIAL_AUDIT_LOGS);

  const [collectInvoice, setCollectInvoice] = useState(null);
  const [receiptPayment, setReceiptPayment] = useState(null);
  const [toasts, setToasts] = useState([]);

  const profile = ROLE_PROFILES[role];
  const visibleNav = NAV_ITEMS.filter((item) => profile.nav.includes(item.key));

  useEffect(() => {
    checkBackendHealth().then(setApiOnline);
  }, []);

  useEffect(() => {
    if (!profile.nav.includes(activeTab)) {
      setActiveTab(profile.nav[0]);
    }
  }, [role, activeTab, profile.nav]);

  const toast = (title, message, type = 'success') => {
    const id = Date.now() + Math.random();
    setToasts((prev) => [...prev, { id, title, message, type }]);
    setTimeout(() => setToasts((prev) => prev.filter((t) => t.id !== id)), 4500);
  };

  const logAudit = (action, entity, summary) => {
    setAuditLogs((prev) => [
      { id: prev.length + 1, timestamp: nowDisplay(), actor: profile.userName, role, action, entity, summary },
      ...prev,
    ]);
  };

  // Real-time financial KPIs
  const metrics = useMemo(() => {
    const baseCollected = 4125000;
    const livePaid = payments.reduce((sum, p) => sum + p.amountPaid, 0);
    const refunded = refunds.filter((r) => r.status === 'approved' && r.type === 'refund').reduce((sum, r) => sum + r.amount, 0);
    const netCollected = baseCollected + livePaid - refunded;

    const totalOutstanding = invoices.filter((i) => i.status !== 'voided').reduce((sum, i) => sum + i.balanceDue, 0);
    const overdueCount = invoices.filter((i) => i.status === 'overdue').length;

    const baseExpenses = 1910000;
    const liveExpenses = expenses.filter((e) => e.status === 'disbursed' || e.status === 'approved').reduce((sum, e) => sum + e.amount, 0);
    const pendingExpenses = expenses.filter((e) => e.status === 'pending').length;

    const planned = budgets.reduce((sum, b) => sum + b.plannedAmount, 0);
    const actual = budgets.reduce((sum, b) => sum + b.actualAmount, 0);

    return {
      netCollected,
      totalOutstanding,
      overdueCount,
      totalExpenses: baseExpenses + liveExpenses,
      pendingExpenses,
      budgetUtilization: planned > 0 ? (actual / planned) * 100 : 0,
    };
  }, [payments, refunds, invoices, expenses, budgets]);

  // Handlers
  const handleCreateFee = (form) => {
    const id = `FS-2026-${String(feeStructures.length + 1).padStart(2, '0')}`;
    setFeeStructures((prev) => [...prev, { id, ...form, status: 'active', students: 0 }]);
    logAudit('fee_structure.created', id, `Created fee structure for ${form.gradeLevel}.`);
    toast('Fee Structure Created', `${id} added for ${form.gradeLevel}.`);
  };

  const handleToggleFeeStatus = (id) => {
    setFeeStructures((prev) => prev.map((f) => (f.id === id ? { ...f, status: f.status === 'active' ? 'archived' : 'active' } : f)));
    logAudit('fee_structure.updated', id, 'Toggled fee structure status.');
  };

  const handleGenerateBatch = ({ feeStructureId, term, dueDate }) => {
    const fs = feeStructures.find((f) => f.id === feeStructureId);
    if (!fs) return;
    const base = fs.tuition + fs.registration + fs.exam + fs.lab + fs.sports + fs.transport;
    const startIdx = invoices.length + 411;
    const generated = students.map((st, idx) => {
      const sch = scholarships.find((s) => s.studentId === st.id && s.status === 'approved');
      const discount = sch ? (sch.discountType === 'percent' ? Math.round((base * sch.value) / 100) : Math.min(base, sch.value)) : 0;
      const total = Math.max(0, base - discount);
      return {
        id: startIdx + idx,
        invoiceNo: `INV-2026-00${startIdx + idx}`,
        studentId: st.id,
        studentName: st.name,
        grade: st.grade,
        term,
        subtotal: base,
        discount,
        totalAmount: total,
        paidAmount: 0,
        balanceDue: total,
        dueDate,
        status: 'issued',
        items: [
          { label: `Standard Fees (${fs.gradeLevel})`, amount: base },
          ...(discount > 0 ? [{ label: `Approved ${sch.type}`, amount: -discount }] : []),
        ],
      };
    });
    setInvoices((prev) => [...generated, ...prev]);
    logAudit('invoices.batch_generated', feeStructureId, `Generated ${generated.length} invoices for ${term}.`);
    toast('Batch Billing Complete', `${generated.length} invoices issued for ${term}.`);
  };

  const handleRecordPayment = ({ invoiceId, amountPaid, paymentMethod, referenceNo, paymentDate = todayISO() }) => {
    if (payments.some((p) => p.referenceNo.toLowerCase() === referenceNo.toLowerCase())) {
      toast('Duplicate Reference Blocked', `Reference ${referenceNo} already exists.`, 'error');
      return;
    }
    const target = invoices.find((i) => i.id === invoiceId);
    if (!target) return;
    if (amountPaid <= 0 || amountPaid > target.balanceDue) {
      toast('Invalid Amount', 'Payment must not exceed balance due.', 'error');
      return;
    }
    const receiptNo = `RCPT-2026-00${125 + payments.length}`;
    const newPayment = {
      id: 901 + payments.length,
      receiptNo,
      invoiceNo: target.invoiceNo,
      studentId: target.studentId,
      studentName: target.studentName,
      grade: target.grade,
      amountPaid,
      paymentMethod,
      referenceNo,
      paymentDate,
      recordedBy: profile.userName,
    };
    const newPaid = Number((target.paidAmount + amountPaid).toFixed(2));
    const newBalance = Number(Math.max(0, target.totalAmount - newPaid).toFixed(2));
    const newStatus = newBalance === 0 ? 'paid' : 'partially_paid';

    setPayments((prev) => [newPayment, ...prev]);
    setInvoices((prev) => prev.map((i) => (i.id === invoiceId ? { ...i, paidAmount: newPaid, balanceDue: newBalance, status: newStatus } : i)));
    setCollectInvoice(null);
    setReceiptPayment(newPayment);
    logAudit('payment.recorded', target.invoiceNo, `Collected ${formatETB(amountPaid)} via ${paymentMethod} (${receiptNo}).`);
    toast('Payment Recorded', `${receiptNo} issued for ${formatETB(amountPaid)}.`);
  };

  const handleVoidInvoice = (invoiceId) => {
    const target = invoices.find((i) => i.id === invoiceId);
    if (!target) return;
    setInvoices((prev) => prev.map((i) => (i.id === invoiceId ? { ...i, status: 'voided', balanceDue: 0 } : i)));
    logAudit('invoice.voided', target.invoiceNo, 'Voided unpaid invoice (history preserved).');
    toast('Invoice Voided', `${target.invoiceNo} marked voided (audit logged).`, 'warning');
  };

  const handleCreateScholarship = (form) => {
    const st = students.find((s) => s.id === form.studentId);
    const id = `SCH-${String(scholarships.length + 1).padStart(3, '0')}`;
    setScholarships((prev) => [
      { id, studentId: form.studentId, studentName: st?.name || '', grade: st?.grade || '', type: form.type, discountType: form.discountType, value: form.value, reason: form.reason, status: 'pending', approvedBy: null },
      ...prev,
    ]);
    logAudit('scholarship.requested', id, `Submitted ${form.type} for ${st?.name}.`);
    toast('Scholarship Submitted', `${id} awaiting Finance Director approval.`);
  };

  const handleDecideScholarship = (id, status) => {
    setScholarships((prev) => prev.map((s) => (s.id === id ? { ...s, status, approvedBy: profile.userName } : s)));
    logAudit(`scholarship.${status}`, id, `Scholarship marked ${status}.`);
    toast('Decision Saved', `${id} marked ${status}.`);
  };

  const handleCreateExpense = (form) => {
    const id = `PR-${String(expenses.length + 40).padStart(3, '0')}`;
    setExpenses((prev) => [
      { id, voucherNo: 'PENDING', date: todayISO(), ...form, status: 'pending', approvedBy: null, source: 'manual' },
      ...prev,
    ]);
    logAudit('expense.submitted', id, `Submitted ${form.department} request for ${formatETB(form.amount)}.`);
    toast('Requisition Submitted', `${id} sent for approval.`);
  };

  const handleApproveExpense = (id) => {
    const exp = expenses.find((e) => e.id === id);
    const budget = budgets.find((b) => b.department === exp.department);
    if (budget && ((budget.actualAmount + exp.amount) / budget.plannedAmount) * 100 > 100) {
      toast('Blocked by 100% Budget Limit', `${exp.department} budget exceeded. Revise budget first.`, 'error');
      return;
    }
    const voucherNo = `PV-2026-0${313 + expenses.length}`;
    setExpenses((prev) => prev.map((e) => (e.id === id ? { ...e, voucherNo, status: 'disbursed', approvedBy: profile.userName } : e)));
    setBudgets((prev) => prev.map((b) => (b.department === exp.department ? { ...b, actualAmount: b.actualAmount + exp.amount } : b)));
    logAudit('expense.approved', voucherNo, `Approved & disbursed ${formatETB(exp.amount)} to ${exp.vendor}.`);
    toast('Expense Disbursed', `Voucher ${voucherNo} posted.`);
  };

  const handleRejectExpense = (id) => {
    setExpenses((prev) => prev.map((e) => (e.id === id ? { ...e, status: 'rejected' } : e)));
    logAudit('expense.rejected', id, 'Purchase request rejected.');
    toast('Request Rejected', `${id} rejected.`, 'warning');
  };

  const handleUpdateBudget = (id, plannedAmount) => {
    const b = budgets.find((x) => x.id === id);
    setBudgets((prev) => prev.map((x) => (x.id === id ? { ...x, plannedAmount } : x)));
    logAudit('budget.revised', b.department, `Budget updated from ${formatETB(b.plannedAmount)} to ${formatETB(plannedAmount)}.`);
    toast('Budget Revised', `${b.department} cap updated to ${formatETB(plannedAmount)}.`);
  };

  const handleSendReminder = (inv) => {
    logAudit('debt.reminder_queued', inv.invoiceNo, `Queued overdue reminder for ${inv.studentName} (${formatETB(inv.balanceDue)}).`);
    toast('Reminder Queued', `Notice queued for ${inv.studentName}'s guardian.`, 'info');
  };

  const handleCreatePlan = (inv, months) => {
    const chunk = Number((inv.balanceDue / months).toFixed(2));
    const installments = Array.from({ length: months }, (_, i) => {
      const d = new Date();
      d.setMonth(d.getMonth() + i + 1);
      return { label: `Installment ${i + 1}`, dueDate: d.toISOString().slice(0, 10), amount: i === months - 1 ? Number((inv.balanceDue - chunk * (months - 1)).toFixed(2)) : chunk, paid: false };
    });
    const id = `PP-${String(paymentPlans.length + 1).padStart(3, '0')}`;
    setPaymentPlans((prev) => [{ id, invoiceNo: inv.invoiceNo, studentName: inv.studentName, totalDue: inv.balanceDue, status: 'active', installments }, ...prev]);
    logAudit('payment_plan.created', id, `Split ${inv.invoiceNo} into ${months} installments.`);
    toast('Payment Plan Created', `${id} saved for ${inv.studentName}.`);
  };

  const handleRequestRefund = (form) => {
    const inv = invoices.find((i) => i.id === form.invoiceId);
    const prefix = form.type === 'debit_memo' ? 'DMN' : form.type === 'credit_memo' ? 'CMN' : 'CRN';
    const id = `${prefix}-2026-0${20 + refunds.length}`;
    setRefunds((prev) => [{ id, invoiceNo: inv?.invoiceNo || '', studentName: inv?.studentName || '', type: form.type, amount: form.amount, method: form.method, reason: form.reason, status: 'pending', requestedBy: profile.userName, approvedBy: null, date: todayISO() }, ...prev]);
    logAudit('adjustment.requested', id, `Requested ${form.type} of ${formatETB(form.amount)} on ${inv?.invoiceNo}.`);
    toast('Adjustment Submitted', `${id} awaiting Director approval.`);
  };

  const handleDecideRefund = (id, status) => {
    setRefunds((prev) => prev.map((r) => (r.id === id ? { ...r, status, approvedBy: profile.userName } : r)));
    logAudit(`adjustment.${status}`, id, `Adjustment marked ${status} (original invoice retained).`);
    toast('Adjustment Updated', `${id} marked ${status}.`);
  };

  const handleCloseDay = (record) => {
    setReconciliations((prev) => [{ id: Date.now(), cashier: profile.userName, ...record }, ...prev]);
    logAudit('reconciliation.submitted', record.date, `Daily close: variance ${formatETB(record.discrepancy)}.`);
    toast('Daily Closing Saved', record.status === 'pending' ? 'Variance flagged for Bursar.' : 'Cash drawer balanced.', record.status === 'pending' ? 'warning' : 'success');
  };

  const activeNavObj = NAV_ITEMS.find((n) => n.key === activeTab) || NAV_ITEMS[0];

  // Group nav items by section
  const groupedNav = visibleNav.reduce((acc, item) => {
    (acc[item.section] = acc[item.section] || []).push(item);
    return acc;
  }, {});

  if (showLogin) {
    return (
      <LoginView
        school={SCHOOL_PROFILE}
        defaultRole={role}
        onSignIn={(chosenRole) => {
          setRole(chosenRole);
          setActiveTab(ROLE_PROFILES[chosenRole].nav[0]);
          setShowLogin(false);
        }}
      />
    );
  }

  return (
    <div className="smis-shell">
      {mobileMenu && <div className="smis-backdrop" onClick={() => setMobileMenu(false)} />}

      <aside className={`smis-sidebar ${mobileMenu ? 'smis-sidebar--mobile-open' : ''}`}>
        <div className="smis-sidebar__brand">
          <div className="smis-sidebar__logo"><Shield size={20} strokeWidth={2.1} /></div>
          <div>
            <div className="smis-sidebar__title">SmartSchool SMIS</div>
            <div className="smis-sidebar__subtitle">Finance & Accounting</div>
          </div>
          <button
            className="btn btn--ghost btn--icon"
            style={{ marginLeft: 'auto', color: 'var(--color-sidebar-text)' }}
            onClick={() => setMobileMenu(false)}
          >
            <X size={16} className="mobile-only-icon" />
          </button>
        </div>

        <nav className="smis-sidebar__nav">
          {Object.entries(groupedNav).map(([section, items]) => (
            <React.Fragment key={section}>
              <div className="smis-sidebar__section">{section}</div>
              {items.map((item) => {
                const Icon = item.icon;
                const badgeCount =
                  item.key === 'debts' ? metrics.overdueCount :
                  item.key === 'expenses' ? metrics.pendingExpenses : 0;
                return (
                  <button
                    key={item.key}
                    type="button"
                    className={`smis-sidebar__link ${activeTab === item.key ? 'smis-sidebar__link--active' : ''}`}
                    onClick={() => { setActiveTab(item.key); setMobileMenu(false); }}
                  >
                    <Icon size={17} />
                    <span>{item.label}</span>
                    {badgeCount > 0 && <span className="smis-sidebar__badge">{badgeCount}</span>}
                  </button>
                );
              })}
            </React.Fragment>
          ))}
        </nav>

        <div className="smis-sidebar__footer">
          <button
            type="button"
            className="smis-sidebar__link"
            style={{ padding: '7px 8px' }}
            onClick={() => setShowLogin(true)}
          >
            <LogOut size={15} />
            <span>Sign Out / Login View</span>
          </button>
          <div>{SCHOOL_PROFILE.academicYear} · {SCHOOL_PROFILE.currentTerm}</div>
          <div>Group 5 · React + Laravel + MySQL</div>
        </div>
      </aside>

      <div className="smis-main">
        <header className="smis-topbar">
          <div className="smis-topbar__left">
            <button className="btn btn--ghost btn--icon" onClick={() => setMobileMenu(!mobileMenu)} aria-label="Menu">
              <Menu size={19} />
            </button>
            <div>
              <h1 className="smis-topbar__page-title">{activeNavObj.label}</h1>
              <p className="smis-topbar__page-sub">{SCHOOL_PROFILE.name}</p>
            </div>
          </div>

          <div className="smis-topbar__right">
            <span className={`pill ${apiOnline ? 'pill--success' : 'pill--info'}`} title="Checks /api/v1/finance/external/dashboard-summary">
              {apiOnline ? 'Laravel API Live' : 'Interactive Demo Mode'}
            </span>
            <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
              <UserCheck size={15} color="var(--color-text-muted)" />
              <select className="select" value={role} onChange={(e) => setRole(e.target.value)} aria-label="Switch Role">
                {Object.entries(ROLE_PROFILES).map(([key, r]) => (
                  <option key={key} value={key}>{r.label}</option>
                ))}
              </select>
            </div>
          </div>
        </header>

        <main className="smis-content">
          {role === ROLES.AUDITOR && (
            <div className="banner banner--info no-print">
              <ShieldCheck size={16} />
              <span><strong>Read-Only Mode (School Auditor):</strong> You can inspect all financial records, reports, and audit logs. Mutation actions are disabled.</span>
            </div>
          )}

          {activeTab === 'dashboard' && (
            <DashboardView
              metrics={metrics}
              cashflow={INITIAL_CASHFLOW}
              budgets={budgets}
              invoices={invoices}
              payments={payments}
              onNavigate={setActiveTab}
              onOpenReceipt={setReceiptPayment}
            />
          )}
          {activeTab === 'fee-structures' && (
            <FeeStructuresView
              feeStructures={feeStructures}
              canManage={can(role, 'fees.manage')}
              onCreate={handleCreateFee}
              onToggleStatus={handleToggleFeeStatus}
            />
          )}
          {activeTab === 'invoices' && (
            <InvoicesView
              invoices={invoices}
              students={students}
              feeStructures={feeStructures}
              canManage={can(role, 'invoices.manage')}
              canCollect={can(role, 'payments.collect')}
              canVoid={can(role, 'invoices.void')}
              onGenerateBatch={handleGenerateBatch}
              onCollect={setCollectInvoice}
              onVoidInvoice={handleVoidInvoice}
            />
          )}
          {activeTab === 'payments' && (
            <PaymentsView
              payments={payments}
              invoices={invoices}
              canCollect={can(role, 'payments.collect')}
              onCollect={setCollectInvoice}
              onOpenReceipt={setReceiptPayment}
            />
          )}
          {activeTab === 'scholarships' && (
            <ScholarshipsView
              scholarships={scholarships}
              students={students}
              canManage={can(role, 'scholarships.manage')}
              canApprove={can(role, 'scholarships.approve')}
              onCreate={handleCreateScholarship}
              onDecide={handleDecideScholarship}
            />
          )}
          {activeTab === 'expenses' && (
            <ExpensesView
              expenses={expenses}
              budgets={budgets}
              canSubmit={can(role, 'expenses.submit')}
              canApprove={can(role, 'expenses.approve')}
              onCreate={handleCreateExpense}
              onApprove={handleApproveExpense}
              onReject={handleRejectExpense}
            />
          )}
          {activeTab === 'budgets' && (
            <BudgetsView
              budgets={budgets}
              canManage={can(role, 'budgets.manage')}
              onUpdateBudget={handleUpdateBudget}
            />
          )}
          {activeTab === 'debts' && (
            <DebtsView
              invoices={invoices}
              paymentPlans={paymentPlans}
              canCollect={can(role, 'payments.collect')}
              canManage={can(role, 'debts.manage')}
              onCollect={setCollectInvoice}
              onSendReminder={handleSendReminder}
              onCreatePlan={handleCreatePlan}
            />
          )}
          {activeTab === 'refunds' && (
            <RefundsView
              refunds={refunds}
              invoices={invoices}
              canRequest={can(role, 'refunds.request')}
              canApprove={can(role, 'refunds.approve')}
              onRequest={handleRequestRefund}
              onDecide={handleDecideRefund}
            />
          )}
          {activeTab === 'reconciliation' && (
            <ReconciliationView
              payments={payments}
              reconciliations={reconciliations}
              onCloseDay={handleCloseDay}
            />
          )}
          {activeTab === 'reports' && (
            <ReportsView
              metrics={metrics}
              invoices={invoices}
              payments={payments}
              expenses={expenses}
            />
          )}
          {activeTab === 'audit-log' && <AuditLogView logs={auditLogs} />}
          {activeTab === 'gateway' && (
            <GatewayView
              invoices={invoices}
              onSimulateWebhook={handleRecordPayment}
            />
          )}
          {activeTab === 'portal-statement' && (
            <ParentPortalView
              studentId={profile.linkedStudentId}
              students={students}
              invoices={invoices}
              payments={payments}
              onOpenReceipt={setReceiptPayment}
            />
          )}
        </main>
      </div>

      {collectInvoice && (
        <CollectPaymentModal
          invoice={collectInvoice}
          onClose={() => setCollectInvoice(null)}
          onSubmit={handleRecordPayment}
        />
      )}

      {receiptPayment && (
        <ReceiptModal
          payment={receiptPayment}
          school={SCHOOL_PROFILE}
          onClose={() => setReceiptPayment(null)}
        />
      )}

      <div className="toast-stack no-print">
        {toasts.map((t) => (
          <div key={t.id} className={`toast toast--${t.type}`}>
            <div className="toast__title">{t.title}</div>
            <div className="toast__message">{t.message}</div>
          </div>
        ))}
      </div>
    </div>
  );
}
