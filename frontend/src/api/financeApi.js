/**
 * Typed API helpers wired directly to Laravel 11 REST endpoints.
 * Backend database is the single source of truth (no client-side mock arrays).
 */
import { apiFetch, checkApiHealth } from './client';

export const checkBackendHealth = checkApiHealth;

export const authApi = {
  login: (email, password) =>
    apiFetch('/platform/auth/login', {
      method: 'POST',
      body: JSON.stringify({ email, password, device_name: 'SmartSchool Web SPA' }),
    }),
  me: () => apiFetch('/platform/auth/me'),
  logout: () => apiFetch('/platform/auth/logout', { method: 'POST' }),
  sessions: () => apiFetch('/platform/sessions'),
  revokeSession: (id) => apiFetch(`/platform/sessions/${id}`, { method: 'DELETE' }),
};

export const platformApi = {
  schoolProfile: () => apiFetch('/platform/school/profile'),
  academicYears: () => apiFetch('/platform/academic-years'),
  holidays: () => apiFetch('/platform/holidays'),
  departments: () => apiFetch('/platform/departments'),
};

export const studentsApi = {
  list: (params = '') => apiFetch(`/students/profiles${params}`),
  show: (id) => apiFetch(`/students/profiles/${id}`),
};

export const financeApi = {
  dashboard: () => apiFetch('/finance/dashboard'),
  students: () => apiFetch('/finance/students'),
  departments: () => apiFetch('/finance/departments'),
  feeStructures: () => apiFetch('/finance/fee-structures'),
  createFeeStructure: (body) =>
    apiFetch('/finance/fee-structures', { method: 'POST', body: JSON.stringify(body) }),
  toggleFeeStructureStatus: (id) =>
    apiFetch(`/finance/fee-structures/${id}/toggle-status`, { method: 'POST' }),
  invoices: () => apiFetch('/finance/invoices'),
  voidInvoice: (id, reason = '') =>
    apiFetch(`/finance/invoices/${id}/void`, { method: 'POST', body: JSON.stringify({ reason }) }),
  batchGenerateInvoices: (body) =>
    apiFetch('/finance/invoices/batch-generate', { method: 'POST', body: JSON.stringify(body) }),
  payments: () => apiFetch('/finance/payments'),
  receipt: (receiptNo) => apiFetch(`/finance/receipts/${encodeURIComponent(receiptNo)}`),
  collectPayment: (body) =>
    apiFetch('/finance/payments', { method: 'POST', body: JSON.stringify(body) }),
  scholarships: () => apiFetch('/finance/scholarships'),
  createScholarship: (body) =>
    apiFetch('/finance/scholarships', { method: 'POST', body: JSON.stringify(body) }),
  decideScholarship: (id, status) =>
    apiFetch(`/finance/scholarships/${id}/decide`, { method: 'POST', body: JSON.stringify({ status }) }),
  budgets: () => apiFetch('/finance/budgets'),
  updateBudget: (id, plannedAmount) =>
    apiFetch(`/finance/budgets/${id}`, { method: 'PUT', body: JSON.stringify({ planned_amount: plannedAmount }) }),
  expenses: () => apiFetch('/finance/expenses'),
  createExpense: (body) =>
    apiFetch('/finance/expenses', { method: 'POST', body: JSON.stringify(body) }),
  approveExpense: (id) =>
    apiFetch(`/finance/expenses/${id}/approve`, { method: 'POST' }),
  rejectExpense: (id) =>
    apiFetch(`/finance/expenses/${id}/reject`, { method: 'POST' }),
  paymentPlans: () => apiFetch('/finance/payment-plans'),
  createPaymentPlan: (invoiceId, months) =>
    apiFetch('/finance/payment-plans', { method: 'POST', body: JSON.stringify({ invoice_id: invoiceId, months }) }),
  adjustments: () => apiFetch('/finance/adjustments'),
  createAdjustment: (body) =>
    apiFetch('/finance/adjustments', { method: 'POST', body: JSON.stringify(body) }),
  decideAdjustment: (id, status) =>
    apiFetch(`/finance/adjustments/${id}/decide`, { method: 'POST', body: JSON.stringify({ status }) }),
  debts: () => apiFetch('/finance/debts'),
  reconciliations: () => apiFetch('/finance/reconciliations'),
  closeDay: (body) =>
    apiFetch('/finance/reconciliations/close-day', { method: 'POST', body: JSON.stringify(body) }),
  reportsSummary: () => apiFetch('/finance/reports/summary'),
  reportsCashbook: (params = '') => apiFetch(`/finance/reports/cashbook${params}`),
  auditLogs: () => apiFetch('/finance/audit-logs'),
  studentStatement: (studentId) => apiFetch(`/finance/external/students/${studentId}/statement`),
};

export const techApi = {
  auditLogs: (params = '') => apiFetch(`/tech/audit-logs${params}`),
  health: () => apiFetch('/tech/ops/health'),
  ready: () => apiFetch('/tech/ops/ready'),
};
