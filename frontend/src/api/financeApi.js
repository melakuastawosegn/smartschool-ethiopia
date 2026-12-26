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
  invoices: () => apiFetch('/finance/invoices'),
  batchGenerateInvoices: (body) =>
    apiFetch('/finance/invoices/batch-generate', { method: 'POST', body: JSON.stringify(body) }),
  payments: () => apiFetch('/finance/payments'),
  collectPayment: (body) =>
    apiFetch('/finance/payments', { method: 'POST', body: JSON.stringify(body) }),
  scholarships: () => apiFetch('/finance/scholarships'),
  budgets: () => apiFetch('/finance/budgets'),
  expenses: () => apiFetch('/finance/expenses'),
  createExpense: (body) =>
    apiFetch('/finance/expenses', { method: 'POST', body: JSON.stringify(body) }),
  approveExpense: (id) =>
    apiFetch(`/finance/expenses/${id}/approve`, { method: 'POST' }),
  adjustments: () => apiFetch('/finance/adjustments'),
  createAdjustment: (body) =>
    apiFetch('/finance/adjustments', { method: 'POST', body: JSON.stringify(body) }),
  debts: () => apiFetch('/finance/debts'),
  auditLogs: () => apiFetch('/finance/audit-logs'),
  studentStatement: (studentId) => apiFetch(`/finance/external/students/${studentId}/statement`),
};

export const techApi = {
  auditLogs: (params = '') => apiFetch(`/tech/audit-logs${params}`),
  health: () => apiFetch('/tech/ops/health'),
  ready: () => apiFetch('/tech/ops/ready'),
};
