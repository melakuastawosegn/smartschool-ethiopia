import React, { useEffect, useState, useCallback, useMemo } from 'react';
import { Routes, Route, Navigate, NavLink, useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { Shield, Menu, X, LogOut, Globe, ShieldCheck, Calendar } from 'lucide-react';

import { setAppLanguage } from './i18n';
import { authApi, financeApi, checkBackendHealth } from './api/financeApi';
import { getStoredToken, setStoredToken } from './api/client';
import { hasPermission, ROLE_LABELS, ROLES } from './utils/rbac';
import { currentEthiopianDate } from './utils/ethiopianCalendar';
import { formatETB } from './utils/format';
import { MODULE_GROUPS } from './modules/registry';

import ModuleOverviewView from './components/ModuleOverviewView';
import CollectPaymentModal from './components/CollectPaymentModal';
import ReceiptModal from './components/ReceiptModal';

import LoginView from './modules/finance/LoginView';
import AcademicYearsView from './modules/platform/AcademicYearsView';
import StudentsView from './modules/students/StudentsView';
import CrossAuditView from './modules/tech/CrossAuditView';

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

const DEFAULT_SCHOOL = { name: 'Wachemo Model Secondary & Preparatory School', currency: 'ETB' };

function normalizeInvoice(inv) {
  return {
    id: inv.id,
    invoiceNo: inv.invoice_no,
    studentId: inv.student_id,
    studentName: inv.student_name || `Student #${inv.student_id}`,
    grade: inv.grade_level || '',
    term: inv.term || 'Term 1',
    subtotal: Number(inv.subtotal || 0),
    discount: Number(inv.discount_amount || 0),
    totalAmount: Number(inv.total_amount || 0),
    paidAmount: Number(inv.paid_amount || 0),
    balanceDue: Number(inv.balance_due || 0),
    dueDate: inv.due_date,
    status: inv.status,
    items: [],
  };
}

function normalizePayment(p) {
  return {
    id: p.id,
    receiptNo: p.receipt_no || '—',
    invoiceNo: p.invoice_no || `INV #${p.invoice_id}`,
    studentId: p.student_id,
    studentName: p.student_name || `Student #${p.student_id}`,
    grade: p.grade_level || '',
    amountPaid: Number(p.amount_paid || 0),
    paymentMethod: p.payment_method,
    referenceNo: p.reference_no,
    paymentDate: p.payment_date,
    recordedBy: p.recorded_by || 'Staff',
  };
}

function normalizeFee(f) {
  return {
    id: f.id,
    code: f.code,
    academicYear: f.academic_year,
    gradeLevel: f.grade_level,
    tuition: Number(f.tuition_fee || 0),
    registration: Number(f.registration_fee || 0),
    exam: Number(f.exam_fee || 0),
    lab: Number(f.lab_fee || 0),
    sports: Number(f.sports_fee || 0),
    transport: Number(f.transport_fee || 0),
    status: f.status,
    students: f.student_count || 0,
  };
}

function normalizeBudget(b) {
  return {
    id: b.id,
    departmentId: b.department_id,
    department: b.department_name || b.department_code || `Dept #${b.department_id}`,
    plannedAmount: Number(b.planned_amount || 0),
    actualAmount: Number(b.actual_amount || 0),
    warningPct: Number(b.warning_pct || 80),
    limitPct: Number(b.limit_pct || 100),
  };
}

function normalizeExpense(e) {
  return {
    id: e.id,
    voucherNo: e.voucher_no || 'PENDING',
    departmentId: e.department_id,
    department: e.department_name || `Dept #${e.department_id}`,
    vendor: e.vendor_name || e.category,
    category: e.category,
    description: e.description,
    amount: Number(e.amount || 0),
    date: e.expense_date,
    status: e.status,
    source: e.source,
  };
}

function FinanceWorkspace({ user, toast }) {
  const navigate = useNavigate();
  const { t } = useTranslation();

  const [students, setStudents] = useState([]);
  const [feeStructures, setFeeStructures] = useState([]);
  const [scholarships, setScholarships] = useState([]);
  const [invoices, setInvoices] = useState([]);
  const [payments, setPayments] = useState([]);
  const [budgets, setBudgets] = useState([]);
  const [expenses, setExpenses] = useState([]);
  const [paymentPlans, setPaymentPlans] = useState([]);
  const [reconciliations, setReconciliations] = useState([]);
  const [adjustments, setAdjustments] = useState([]);
  const [auditLogs, setAuditLogs] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [collectInvoice, setCollectInvoice] = useState(null);
  const [receiptPayment, setReceiptPayment] = useState(null);

  const canReadFinance = hasPermission(user, 'finance:read');
  const canAudit = hasPermission(user, ['finance:audit', 'audit:read']);

  const refreshFinance = useCallback(async () => {
    if (!canReadFinance) {
      setLoading(false);
      return;
    }
    setLoading(true);
    setError('');
    try {
      const [stRes, fsRes, invRes, payRes, schRes, bdgRes, expRes, adjRes, planRes, recRes] = await Promise.all([
        financeApi.students(),
        financeApi.feeStructures(),
        financeApi.invoices(),
        financeApi.payments(),
        financeApi.scholarships(),
        financeApi.budgets(),
        financeApi.expenses(),
        financeApi.adjustments(),
        financeApi.paymentPlans(),
        financeApi.reconciliations(),
      ]);
      setStudents((stRes.data || []).map((s) => ({ id: s.id, name: s.full_name, grade: s.grade_level, admissionNo: s.admission_no })));
      setFeeStructures((fsRes.data || []).map(normalizeFee));
      const invList = invRes.data?.data || invRes.data || [];
      setInvoices(invList.map(normalizeInvoice));
      setPayments((payRes.data || []).map(normalizePayment));
      setScholarships((schRes.data || []).map((s) => ({
        id: s.id,
        code: s.code || `SCH-${s.id}`,
        studentId: s.student_id,
        studentName: s.student_name || `Student #${s.student_id}`,
        grade: s.grade_level || '',
        type: s.type,
        discountType: s.discount_type,
        value: Number(s.value || 0),
        reason: s.reason || '',
        status: s.status,
      })));
      setBudgets((bdgRes.data || []).map(normalizeBudget));
      setExpenses((expRes.data || []).map(normalizeExpense));
      setAdjustments((adjRes.data || []).map((a) => ({
        id: a.id,
        memoNo: a.memo_no || `ADJ-${a.id}`,
        invoiceNo: a.invoice_no,
        type: a.type,
        amount: Number(a.amount || 0),
        method: a.method,
        reason: a.reason,
        status: a.status,
        date: a.created_at,
      })));
      setPaymentPlans((planRes.data || []).map((p) => ({
        id: p.code || p.id,
        invoiceNo: p.invoice_no,
        studentName: p.student_name,
        totalDue: Number(p.total_due || 0),
        status: p.status,
        installments: (p.installments || []).map((ins) => ({
          label: ins.label,
          dueDate: ins.due_date,
          amount: Number(ins.amount || 0),
          paid: Boolean(ins.paid),
        })),
      })));
      setReconciliations((recRes.data || []).map((r) => ({
        id: r.id,
        date: r.reconcile_date,
        cashier: r.cashier_name || 'Cashier',
        systemCash: Number(r.system_cash_total || 0),
        systemDigital: Number(r.system_digital_total || 0),
        countedCash: Number(r.counted_cash_total || 0),
        discrepancy: Number(r.discrepancy || 0),
        status: r.status === 'flagged' ? 'pending' : r.status,
      })));

      if (canAudit) {
        const logRes = await financeApi.auditLogs();
        setAuditLogs((logRes.data || []).map((l) => ({
          id: l.id,
          timestamp: l.created_at,
          actor: l.actor_name || 'System',
          role: l.actor_role || 'system',
          action: l.action,
          entity: `${l.entity_type} #${l.entity_id}`,
          summary: l.after_data ? String(l.after_data) : '',
        })));
      }
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [canReadFinance, canAudit]);

  useEffect(() => {
    refreshFinance();
  }, [refreshFinance]);

  const metrics = useMemo(() => {
    const netCollected = payments.reduce((sum, p) => sum + p.amountPaid, 0);
    const totalOutstanding = invoices.filter((i) => i.status !== 'voided').reduce((sum, i) => sum + i.balanceDue, 0);
    const overdueCount = invoices.filter((i) => i.status === 'overdue').length;
    const totalExpenses = expenses.filter((e) => e.status === 'disbursed' || e.status === 'approved').reduce((sum, e) => sum + e.amount, 0);
    const planned = budgets.reduce((sum, b) => sum + b.plannedAmount, 0);
    const actual = budgets.reduce((sum, b) => sum + b.actualAmount, 0);
    return {
      netCollected,
      totalOutstanding,
      overdueCount,
      totalExpenses,
      budgetUtilization: planned > 0 ? (actual / planned) * 100 : 0,
    };
  }, [payments, invoices, expenses, budgets]);

  const handleRecordPayment = async ({ invoiceId, amountPaid, paymentMethod, referenceNo, paymentDate }) => {
    try {
      const res = await financeApi.collectPayment({
        invoice_id: invoiceId,
        amount_paid: amountPaid,
        payment_method: paymentMethod,
        reference_no: referenceNo,
        payment_date: paymentDate,
      });
      setCollectInvoice(null);
      if (res.data?.receipt && res.data?.payment) {
        setReceiptPayment({
          receiptNo: res.data.receipt.receipt_no,
          invoiceNo: res.data.invoice?.invoice_no || '',
          amountPaid: Number(res.data.payment.amount_paid),
          paymentMethod: res.data.payment.payment_method,
          referenceNo: res.data.payment.reference_no,
          paymentDate: res.data.payment.payment_date,
          recordedBy: user.name,
        });
      }
      toast('Payment Recorded', `Collected ${formatETB(amountPaid)}.`);
      refreshFinance();
    } catch (err) {
      toast('Payment Failed', err.message, 'error');
    }
  };

  const handleApproveExpense = async (id) => {
    try {
      const res = await financeApi.approveExpense(id);
      toast('Expense Approved', `Voucher ${res.voucher_no || ''} disbursed.`);
      refreshFinance();
    } catch (err) {
      toast('Blocked', err.message, 'error');
    }
  };

  if (loading) {
    return <div className="card"><div className="card__body">{t('app.loading')}</div></div>;
  }

  return (
    <>
      {error && (
        <div className="banner banner--danger" style={{ marginBottom: 'var(--space-4)' }}>
          <span>{error}</span>
          <button type="button" className="btn btn--sm btn--secondary" onClick={refreshFinance}>{t('app.retry')}</button>
        </div>
      )}
      <Routes>
        <Route path="dashboard" element={
          <DashboardView
            metrics={metrics}
            cashflow={[]}
            budgets={budgets}
            invoices={invoices}
            payments={payments}
            onNavigate={(tab) => navigate(`/finance/${tab}`)}
            onOpenReceipt={setReceiptPayment}
          />
        } />
        <Route path="fee-structures" element={
          <FeeStructuresView
            feeStructures={feeStructures}
            canManage={hasPermission(user, ['finance:invoice', 'finance:write'])}
            onCreate={async (form) => {
              try {
                await financeApi.createFeeStructure({
                  academic_year: form.academicYear || '2026/2027',
                  grade_level: form.gradeLevel,
                  tuition_fee: form.tuition,
                  registration_fee: form.registration,
                  exam_fee: form.exam,
                  lab_fee: form.lab,
                  sports_fee: form.sports,
                  transport_fee: form.transport,
                });
                toast('Fee Structure Created', `${form.gradeLevel} saved.`);
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
            onToggleStatus={async (id) => {
              try {
                await financeApi.toggleFeeStructureStatus(id);
                toast('Status Updated', 'Fee structure status toggled.');
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
          />
        } />
        <Route path="invoices" element={
          <InvoicesView
            invoices={invoices}
            students={students}
            feeStructures={feeStructures}
            canManage={hasPermission(user, 'finance:invoice')}
            canCollect={hasPermission(user, 'finance:collect')}
            canVoid={hasPermission(user, 'finance:invoice')}
            onGenerateBatch={async ({ feeStructureId, term, dueDate }) => {
              try {
                await financeApi.batchGenerateInvoices({ fee_structure_id: feeStructureId, term, due_date: dueDate });
                toast('Batch Billing Complete', `Invoices issued for ${term}.`);
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
            onCollect={setCollectInvoice}
            onVoidInvoice={async (id) => {
              try {
                await financeApi.voidInvoice(id);
                toast('Invoice Voided', 'History preserved for audit.', 'warning');
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
          />
        } />
        <Route path="payments" element={
          <PaymentsView
            payments={payments}
            invoices={invoices}
            canCollect={hasPermission(user, 'finance:collect')}
            onCollect={setCollectInvoice}
            onOpenReceipt={setReceiptPayment}
          />
        } />
        <Route path="scholarships" element={
          <ScholarshipsView
            scholarships={scholarships}
            students={students}
            canManage={hasPermission(user, 'finance:invoice')}
            canApprove={hasPermission(user, 'finance:approve')}
            onCreate={async (form) => {
              try {
                await financeApi.createScholarship({
                  student_id: form.studentId,
                  type: form.type,
                  discount_type: form.discountType,
                  value: form.value,
                  reason: form.reason,
                });
                toast('Scholarship Submitted', 'Awaiting Director approval.');
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
            onDecide={async (id, status) => {
              try {
                await financeApi.decideScholarship(id, status);
                toast('Decision Saved', `Scholarship marked ${status}.`);
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
          />
        } />
        <Route path="expenses" element={
          <ExpensesView
            expenses={expenses}
            budgets={budgets}
            canSubmit={hasPermission(user, 'finance:expense')}
            canApprove={hasPermission(user, 'finance:approve')}
            onCreate={async (form) => {
              const dept = budgets.find((b) => b.department === form.department);
              try {
                await financeApi.createExpense({
                  department_id: dept?.departmentId || 1,
                  category: form.category,
                  description: form.description,
                  amount: form.amount,
                });
                toast('Expense Submitted', 'Sent for Director approval.');
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
            onApprove={handleApproveExpense}
            onReject={async (id) => {
              try {
                await financeApi.rejectExpense(id);
                toast('Expense Rejected', 'Requisition marked rejected.', 'warning');
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
          />
        } />
        <Route path="budgets" element={
          <BudgetsView
            budgets={budgets}
            canManage={hasPermission(user, 'finance:approve')}
            onUpdateBudget={async (id, plannedAmount) => {
              try {
                await financeApi.updateBudget(id, plannedAmount);
                toast('Budget Revised', `Planned cap updated to ${formatETB(plannedAmount)}.`);
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
          />
        } />
        <Route path="debts" element={
          <DebtsView
            invoices={invoices}
            paymentPlans={paymentPlans}
            canCollect={hasPermission(user, 'finance:collect')}
            canManage={hasPermission(user, 'finance:invoice')}
            onCollect={setCollectInvoice}
            onSendReminder={() => toast('Notice Queued', 'Overdue notice handed off to Group 6 notification API.', 'info')}
            onCreatePlan={async (inv, months) => {
              try {
                await financeApi.createPaymentPlan(inv.id, months);
                toast('Payment Plan Created', `${inv.invoiceNo} split into ${months} installments.`);
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
          />
        } />
        <Route path="refunds" element={
          <RefundsView
            refunds={adjustments}
            invoices={invoices}
            canRequest={hasPermission(user, 'finance:refund')}
            canApprove={hasPermission(user, ['finance:refund', 'finance:approve'])}
            onRequest={async (form) => {
              try {
                await financeApi.createAdjustment({
                  invoice_id: form.invoiceId,
                  type: form.type,
                  amount: form.amount,
                  method: form.method,
                  reason: form.reason,
                });
                toast('Adjustment Submitted', 'Awaiting approval.');
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
            onDecide={async (id, status) => {
              try {
                await financeApi.decideAdjustment(id, status);
                toast('Adjustment Updated', `Adjustment marked ${status}.`);
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
          />
        } />
        <Route path="reconciliation" element={
          <ReconciliationView
            payments={payments}
            reconciliations={reconciliations}
            onCloseDay={async (record) => {
              try {
                await financeApi.closeDay({
                  reconcile_date: record.date,
                  counted_cash_total: record.countedCash,
                  notes: record.notes,
                });
                toast('Daily Closing Saved', record.status === 'pending' ? 'Variance flagged for review.' : 'Cash drawer balanced.', record.status === 'pending' ? 'warning' : 'success');
                refreshFinance();
              } catch (err) {
                toast('Error', err.message, 'error');
              }
            }}
          />
        } />
        <Route path="reports" element={
          <ReportsView metrics={metrics} invoices={invoices} payments={payments} expenses={expenses} />
        } />
        <Route path="audit-log" element={<AuditLogView logs={auditLogs} />} />
        <Route path="gateway" element={<GatewayView invoices={invoices} onSimulateWebhook={handleRecordPayment} />} />
        <Route path="statement" element={
          <ParentPortalView
            studentId={user?.linked_student_id || 1}
            students={students}
            invoices={invoices}
            payments={payments}
            onOpenReceipt={setReceiptPayment}
          />
        } />
        <Route path="*" element={<Navigate to={canReadFinance ? '/finance/dashboard' : '/finance/statement'} replace />} />
      </Routes>

      {collectInvoice && (
        <CollectPaymentModal
          invoice={collectInvoice}
          onClose={() => setCollectInvoice(null)}
          onSubmit={handleRecordPayment}
        />
      )}
      {receiptPayment && (
        <ReceiptModal payment={receiptPayment} school={DEFAULT_SCHOOL} onClose={() => setReceiptPayment(null)} />
      )}
    </>
  );
}

export default function App() {
  const { t, i18n } = useTranslation();
  const [user, setUser] = useState(null);
  const [checkingAuth, setCheckingAuth] = useState(true);
  const [apiOnline, setApiOnline] = useState(false);
  const [mobileMenu, setMobileMenu] = useState(false);
  const [toasts, setToasts] = useState([]);

  const toast = useCallback((title, message, type = 'success') => {
    const id = Date.now() + Math.random();
    setToasts((prev) => [...prev, { id, title, message, type }]);
    setTimeout(() => setToasts((prev) => prev.filter((x) => x.id !== id)), 4500);
  }, []);

  useEffect(() => {
    checkBackendHealth().then(setApiOnline);
    const token = getStoredToken();
    if (!token) {
      setCheckingAuth(false);
      return;
    }
    authApi.me()
      .then((res) => setUser(res.data))
      .catch(() => setStoredToken(null))
      .finally(() => setCheckingAuth(false));
  }, []);

  const visibleGroups = useMemo(() => {
    if (!user) return [];
    return MODULE_GROUPS.map((g) => ({
      ...g,
      items: g.items.filter((item) => hasPermission(user, item.permission)),
    })).filter((g) => g.items.length > 0);
  }, [user]);

  const handleLogout = async () => {
    try {
      await authApi.logout();
    } catch {
      // Clear local session even if token already expired
    }
    setStoredToken(null);
    setUser(null);
  };

  if (checkingAuth) {
    return (
      <div className="login-page">
        <div className="card"><div className="card__body">{t('app.loading')}</div></div>
      </div>
    );
  }

  if (!user) {
    return <LoginView schoolName={DEFAULT_SCHOOL.name} onAuthenticated={setUser} />;
  }

  const defaultRoute = visibleGroups[0]?.items[0]?.path || '/platform/academic-years';

  return (
    <div className="smis-shell">
      {mobileMenu && <div className="smis-backdrop" onClick={() => setMobileMenu(false)} />}

      <aside className={`smis-sidebar ${mobileMenu ? 'smis-sidebar--mobile-open' : ''}`}>
        <div className="smis-sidebar__brand">
          <div className="smis-sidebar__logo"><Shield size={20} strokeWidth={2.1} /></div>
          <div>
            <div className="smis-sidebar__title">{t('app.title')}</div>
            <div className="smis-sidebar__subtitle">{ROLE_LABELS[user.role] || user.role}</div>
          </div>
          <button
            type="button"
            className="btn btn--ghost btn--icon"
            style={{ marginLeft: 'auto', color: 'var(--color-sidebar-text)' }}
            onClick={() => setMobileMenu(false)}
          >
            <X size={16} className="mobile-only-icon" />
          </button>
        </div>

        <nav className="smis-sidebar__nav">
          {visibleGroups.map((group) => (
            <React.Fragment key={group.key}>
              <div className="smis-sidebar__section">{group.code} · {t(group.titleKey)}</div>
              {group.items.map((item) => {
                const Icon = item.icon;
                return (
                  <NavLink
                    key={item.path}
                    to={item.path}
                    className={({ isActive }) => `smis-sidebar__link ${isActive ? 'smis-sidebar__link--active' : ''}`}
                    onClick={() => setMobileMenu(false)}
                  >
                    <Icon size={17} />
                    <span>{t(item.labelKey)}</span>
                  </NavLink>
                );
              })}
            </React.Fragment>
          ))}
        </nav>

        <div className="smis-sidebar__footer">
          <button type="button" className="smis-sidebar__link" style={{ padding: '7px 8px' }} onClick={handleLogout}>
            <LogOut size={15} />
            <span>{t('app.signOut')}</span>
          </button>
          <div>{user.name}</div>
          <div>{DEFAULT_SCHOOL.name}</div>
        </div>
      </aside>

      <div className="smis-main">
        <header className="smis-topbar">
          <div className="smis-topbar__left">
            <button type="button" className="btn btn--ghost btn--icon" onClick={() => setMobileMenu(!mobileMenu)} aria-label="Menu">
              <Menu size={19} />
            </button>
            <div>
              <h1 className="smis-topbar__page-title">{t('app.title')}</h1>
              <p className="smis-topbar__page-sub">
                <Calendar size={12} style={{ verticalAlign: 'middle', marginRight: 4 }} />
                {t('app.ethiopianDate')}: {currentEthiopianDate(i18n.language)}
              </p>
            </div>
          </div>

          <div className="smis-topbar__right">
            <span className={`pill ${apiOnline ? 'pill--success' : 'pill--danger'}`}>
              {apiOnline ? t('app.apiLive') : t('app.apiOffline')}
            </span>
            <div style={{ display: 'flex', alignItems: 'center', gap: 5 }}>
              <Globe size={14} color="var(--color-text-muted)" />
              <select
                className="select"
                value={i18n.language}
                onChange={(e) => setAppLanguage(e.target.value)}
                aria-label={t('app.language')}
              >
                <option value="en">EN</option>
                <option value="am">አማ</option>
                <option value="om">OM</option>
              </select>
            </div>
          </div>
        </header>

        <main className="smis-content">
          {user.role === ROLES.AUDITOR && (
            <div className="banner banner--info no-print" style={{ marginBottom: 'var(--space-4)' }}>
              <ShieldCheck size={16} />
              <span>{t('app.readOnlyAuditor')}</span>
            </div>
          )}

          <Routes>
            <Route path="/platform/academic-years" element={<AcademicYearsView />} />
            <Route path="/students" element={<StudentsView />} />
            <Route path="/academics/*" element={<ModuleOverviewView groupCode="G3" titleKey="nav.academics" apiPrefix="/api/v1/academics" dbPrefix="acd_" />} />
            <Route path="/hr/*" element={<ModuleOverviewView groupCode="G4" titleKey="nav.hr" apiPrefix="/api/v1/hr" dbPrefix="hr_" />} />
            <Route path="/finance/*" element={<FinanceWorkspace user={user} toast={toast} />} />
            <Route path="/portals/*" element={<ModuleOverviewView groupCode="G6" titleKey="nav.portals" apiPrefix="/api/v1/portals" dbPrefix="ptl_" />} />
            <Route path="/operations/*" element={<ModuleOverviewView groupCode="G7" titleKey="nav.operations" apiPrefix="/api/v1/operations" dbPrefix="ops_" />} />
            <Route path="/tech/audit-logs" element={<CrossAuditView />} />
            <Route path="*" element={<Navigate to={defaultRoute} replace />} />
          </Routes>
        </main>
      </div>

      <div className="toast-stack no-print">
        {toasts.map((item) => (
          <div key={item.id} className={`toast toast--${item.type}`}>
            <div className="toast__title">{item.title}</div>
            <div className="toast__message">{item.message}</div>
          </div>
        ))}
      </div>
    </div>
  );
}
