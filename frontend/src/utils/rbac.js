/**
 * Canonical 14 roles matching SSE-LARAVEL-v1.3 (`student` and `parent` split).
 * Server-side permission resolution is authoritative; client checks only drive UI visibility.
 */
export const ROLES = {
  SUPER_ADMIN: 'super_admin',
  SCHOOL_ADMIN: 'school_admin',
  PRINCIPAL: 'principal',
  REGISTRAR: 'registrar',
  TEACHER: 'teacher',
  CASHIER: 'cashier',
  ACCOUNTANT: 'accountant',
  DIRECTOR: 'finance_director',
  AUDITOR: 'school_auditor',
  LIBRARIAN: 'librarian',
  NURSE: 'nurse',
  STUDENT: 'student',
  PARENT: 'parent',
  SUPPORT: 'support_staff',
};

export const ROLE_LABELS = {
  [ROLES.SUPER_ADMIN]: 'Super Administrator',
  [ROLES.SCHOOL_ADMIN]: 'School Administrator',
  [ROLES.PRINCIPAL]: 'Principal',
  [ROLES.REGISTRAR]: 'Registrar',
  [ROLES.TEACHER]: 'Teacher',
  [ROLES.CASHIER]: 'Cashier',
  [ROLES.ACCOUNTANT]: 'Accountant / Bursar',
  [ROLES.DIRECTOR]: 'Finance Director',
  [ROLES.AUDITOR]: 'School Auditor (Read-Only)',
  [ROLES.LIBRARIAN]: 'Librarian',
  [ROLES.NURSE]: 'School Nurse',
  [ROLES.STUDENT]: 'Student',
  [ROLES.PARENT]: 'Parent / Guardian',
  [ROLES.SUPPORT]: 'Support Staff',
};

export function hasPermission(user, required) {
  if (!user || !Array.isArray(user.permissions)) return false;
  if (!required) return true;
  if (Array.isArray(required)) {
    return required.some((perm) => user.permissions.includes(perm));
  }
  return user.permissions.includes(required);
}

export function can(userOrRole, permission) {
  if (typeof userOrRole === 'object' && userOrRole !== null) {
    return hasPermission(userOrRole, permission);
  }
  return false;
}
