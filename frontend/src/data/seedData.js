/**
 * Seed data for Group 5 Finance Module (Ethiopian School Context — 2026/2027).
 * Used immediately in Demo Mode and mirrored by backend DatabaseSeeder.
 */
export const SCHOOL_PROFILE = {
  name: 'Wachemo Model Secondary & Preparatory School',
  address: 'Hossana, Hadiya Zone, Ethiopia',
  phone: '+251 46 555 1234',
  email: 'finance@wachemoschool.edu.et',
  tinNumber: '0012345678',
  academicYear: '2026/2027',
  currentTerm: 'Term 1',
  currency: 'ETB',
};

export const INITIAL_STUDENTS = [
  { id: 1042, admissionNo: 'STU-2026-1042', name: 'Biniam Hailemariam', grade: 'Grade 10', section: '10-A', guardian: 'Hailemariam Bekele', phone: '+251 911 248 910', status: 'active' },
  { id: 1089, admissionNo: 'STU-2026-1089', name: 'Hanna Mekonnen', grade: 'Grade 8', section: '8-B', guardian: 'Mekonnen Desta', phone: '+251 911 673 402', status: 'active' },
  { id: 1124, admissionNo: 'STU-2026-1124', name: 'Dawit Tadesse', grade: 'Grade 12', section: '12-A', guardian: 'Tadesse Worku', phone: '+251 912 889 114', status: 'active' },
  { id: 1156, admissionNo: 'STU-2026-1156', name: 'Kidist Girma', grade: 'Grade 4', section: '4-A', guardian: 'Girma Assefa', phone: '+251 913 405 772', status: 'active' },
  { id: 1198, admissionNo: 'STU-2026-1198', name: 'Yohannes Solomon', grade: 'Grade 6', section: '6-C', guardian: 'Solomon Abera', phone: '+251 911 902 331', status: 'active' },
  { id: 1205, admissionNo: 'STU-2026-1205', name: 'Meron Tesfaye', grade: 'KG-2', section: 'KG2-A', guardian: 'Tesfaye Lemma', phone: '+251 920 114 895', status: 'active' },
  { id: 1241, admissionNo: 'STU-2026-1241', name: 'Nahom Fikru', grade: 'Grade 9', section: '9-B', guardian: 'Fikru Mengistu', phone: '+251 911 532 619', status: 'active' },
  { id: 1267, admissionNo: 'STU-2026-1267', name: 'Bethlehem Kassahun', grade: 'Grade 11', section: '11-A', guardian: 'Kassahun Negash', phone: '+251 911 774 098', status: 'active' },
];

export const INITIAL_FEE_STRUCTURES = [
  { id: 'FS-2026-01', academicYear: '2026/2027', gradeLevel: 'KG-1 to KG-3', tuition: 12500, registration: 1000, exam: 400, lab: 0, sports: 300, transport: 3500, status: 'active', students: 145 },
  { id: 'FS-2026-02', academicYear: '2026/2027', gradeLevel: 'Grade 1 - Grade 4', tuition: 14800, registration: 1200, exam: 600, lab: 650, sports: 400, transport: 3800, status: 'active', students: 280 },
  { id: 'FS-2026-03', academicYear: '2026/2027', gradeLevel: 'Grade 5 - Grade 8', tuition: 16500, registration: 1200, exam: 800, lab: 1000, sports: 400, transport: 3800, status: 'active', students: 264 },
  { id: 'FS-2026-04', academicYear: '2026/2027', gradeLevel: 'Grade 9 - Grade 10', tuition: 19000, registration: 1500, exam: 1000, lab: 1400, sports: 400, transport: 4000, status: 'active', students: 192 },
  { id: 'FS-2026-05', academicYear: '2026/2027', gradeLevel: 'Grade 11 - Grade 12', tuition: 21500, registration: 1500, exam: 1500, lab: 1600, sports: 400, transport: 4000, status: 'active', students: 168 },
  { id: 'FS-2026-06', academicYear: '2026/2027', gradeLevel: 'STEM Summer Program', tuition: 6500, registration: 500, exam: 300, lab: 700, sports: 0, transport: 1500, status: 'draft', students: 0 },
];

export const INITIAL_SCHOLARSHIPS = [
  { id: 'SCH-001', studentId: 1089, studentName: 'Hanna Mekonnen', grade: 'Grade 8', type: 'Sibling Discount', discountType: 'percent', value: 10, calculatedAmount: 2250, status: 'approved', approvedBy: 'Selamawit Tadesse', reason: 'Second enrolled sibling in Primary/Middle division' },
  { id: 'SCH-002', studentId: 1241, studentName: 'Nahom Fikru', grade: 'Grade 9', type: 'Merit Scholarship', discountType: 'percent', value: 15, calculatedAmount: 3870, status: 'approved', approvedBy: 'Selamawit Tadesse', reason: 'Top 5% academic average in Grade 8 national exam' },
  { id: 'SCH-003', studentId: 1205, studentName: 'Meron Tesfaye', grade: 'KG-2', type: 'Staff-Child Waiver', discountType: 'fixed', value: 1720, calculatedAmount: 1720, status: 'pending', approvedBy: null, reason: 'Dependent of permanent faculty member (pending verification)' },
  { id: 'SCH-004', studentId: 1156, studentName: 'Kidist Girma', grade: 'Grade 4', type: 'Need-Based Subsidy', discountType: 'fixed', value: 4000, calculatedAmount: 4000, status: 'pending', approvedBy: null, reason: 'Community hardship assistance request for Term 1' },
];

export const INITIAL_INVOICES = [
  { id: 411, invoiceNo: 'INV-2026-00411', studentId: 1042, studentName: 'Biniam Hailemariam', grade: 'Grade 10', term: 'Term 1 (2026/27)', subtotal: 25800, discount: 0, totalAmount: 25800, paidAmount: 25800, balanceDue: 0, dueDate: '2026-10-15', status: 'paid', items: [{ label: 'Tuition Fee', amount: 19000 }, { label: 'Lab & Exam Fees', amount: 2800 }, { label: 'School Transport', amount: 4000 }] },
  { id: 412, invoiceNo: 'INV-2026-00412', studentId: 1089, studentName: 'Hanna Mekonnen', grade: 'Grade 8', term: 'Term 1 (2026/27)', subtotal: 22500, discount: 2250, totalAmount: 20250, paidAmount: 12000, balanceDue: 8250, dueDate: '2027-01-20', status: 'partially_paid', items: [{ label: 'Tuition Fee', amount: 16500 }, { label: 'Lab & Library', amount: 2200 }, { label: 'School Transport', amount: 3800 }, { label: 'Sibling Discount (10%)', amount: -2250 }] },
  { id: 413, invoiceNo: 'INV-2026-00413', studentId: 1124, studentName: 'Dawit Tadesse', grade: 'Grade 12', term: 'Term 1 (2026/27)', subtotal: 29000, discount: 0, totalAmount: 29000, paidAmount: 14500, balanceDue: 14500, dueDate: '2026-10-20', status: 'overdue', items: [{ label: 'Tuition Fee', amount: 21500 }, { label: 'Exam & Lab Prep', amount: 3500 }, { label: 'School Transport', amount: 4000 }] },
  { id: 414, invoiceNo: 'INV-2026-00414', studentId: 1156, studentName: 'Kidist Girma', grade: 'Grade 4', term: 'Term 1 (2026/27)', subtotal: 20250, discount: 0, totalAmount: 20250, paidAmount: 0, balanceDue: 20250, dueDate: '2026-09-25', status: 'overdue', items: [{ label: 'Tuition Fee', amount: 14800 }, { label: 'Lab & Library', amount: 1650 }, { label: 'School Transport', amount: 3800 }] },
  { id: 415, invoiceNo: 'INV-2026-00415', studentId: 1198, studentName: 'Yohannes Solomon', grade: 'Grade 6', term: 'Term 1 (2026/27)', subtotal: 18700, discount: 0, totalAmount: 18700, paidAmount: 18700, balanceDue: 0, dueDate: '2026-10-15', status: 'paid', items: [{ label: 'Tuition Fee', amount: 16500 }, { label: 'Lab & Library', amount: 2200 }] },
  { id: 416, invoiceNo: 'INV-2026-00416', studentId: 1205, studentName: 'Meron Tesfaye', grade: 'KG-2', term: 'Term 1 (2026/27)', subtotal: 17200, discount: 0, totalAmount: 17200, paidAmount: 0, balanceDue: 17200, dueDate: '2027-01-10', status: 'issued', items: [{ label: 'Tuition Fee', amount: 12500 }, { label: 'Learning Kits', amount: 1200 }, { label: 'School Transport', amount: 3500 }] },
  { id: 417, invoiceNo: 'INV-2026-00417', studentId: 1241, studentName: 'Nahom Fikru', grade: 'Grade 9', term: 'Term 1 (2026/27)', subtotal: 25800, discount: 3870, totalAmount: 21930, paidAmount: 15000, balanceDue: 6930, dueDate: '2026-11-18', status: 'overdue', items: [{ label: 'Tuition Fee', amount: 19000 }, { label: 'Lab & Exam Fees', amount: 2800 }, { label: 'School Transport', amount: 4000 }, { label: 'Merit Scholarship (15%)', amount: -3870 }] },
  { id: 418, invoiceNo: 'INV-2026-00418', studentId: 1267, studentName: 'Bethlehem Kassahun', grade: 'Grade 11', term: 'Term 1 (2026/27)', subtotal: 29000, discount: 0, totalAmount: 29000, paidAmount: 29000, balanceDue: 0, dueDate: '2026-10-15', status: 'paid', items: [{ label: 'Tuition Fee', amount: 21500 }, { label: 'Exam & Lab Prep', amount: 3500 }, { label: 'School Transport', amount: 4000 }] },
];

export const INITIAL_PAYMENTS = [
  { id: 901, receiptNo: 'RCPT-2026-00124', invoiceNo: 'INV-2026-00411', studentId: 1042, studentName: 'Biniam Hailemariam', grade: 'Grade 10', amountPaid: 25800, paymentMethod: 'Telebirr', referenceNo: 'TLB-994827104', paymentDate: '2026-12-25', recordedBy: 'Tigist Alemu' },
  { id: 902, receiptNo: 'RCPT-2026-00123', invoiceNo: 'INV-2026-00412', studentId: 1089, studentName: 'Hanna Mekonnen', grade: 'Grade 8', amountPaid: 12000, paymentMethod: 'CBE Birr', referenceNo: 'CBEB-263259812', paymentDate: '2026-12-25', recordedBy: 'Tigist Alemu' },
  { id: 903, receiptNo: 'RCPT-2026-00122', invoiceNo: 'INV-2026-00415', studentId: 1198, studentName: 'Yohannes Solomon', grade: 'Grade 6', amountPaid: 18700, paymentMethod: 'Chapa', referenceNo: 'CHP-88412093', paymentDate: '2026-12-22', recordedBy: 'Abebe Kebede' },
  { id: 904, receiptNo: 'RCPT-2026-00121', invoiceNo: 'INV-2026-00418', studentId: 1267, studentName: 'Bethlehem Kassahun', grade: 'Grade 11', amountPaid: 29000, paymentMethod: 'Bank Transfer', referenceNo: 'FT-AWB-77412901', paymentDate: '2026-12-18', recordedBy: 'Abebe Kebede' },
  { id: 905, receiptNo: 'RCPT-2026-00120', invoiceNo: 'INV-2026-00417', studentId: 1241, studentName: 'Nahom Fikru', grade: 'Grade 9', amountPaid: 15000, paymentMethod: 'Cash', referenceNo: 'CASH-DESK-02', paymentDate: '2026-12-25', recordedBy: 'Tigist Alemu' },
  { id: 906, receiptNo: 'RCPT-2026-00119', invoiceNo: 'INV-2026-00413', studentId: 1124, studentName: 'Dawit Tadesse', grade: 'Grade 12', amountPaid: 14500, paymentMethod: 'POS', referenceNo: 'POS-88231104', paymentDate: '2026-11-28', recordedBy: 'Tigist Alemu' },
];

export const INITIAL_BUDGETS = [
  { id: 'BUD-01', department: 'Academics', code: 'DEPT-ACA', plannedAmount: 850000, actualAmount: 612400 },
  { id: 'BUD-02', department: 'Transport', code: 'DEPT-TRN', plannedAmount: 620000, actualAmount: 545600 }, // 88% -> warning >=80%
  { id: 'BUD-03', department: 'Maintenance', code: 'DEPT-MNT', plannedAmount: 320000, actualAmount: 320000 }, // 100% -> hard limit!
  { id: 'BUD-04', department: 'ICT & Laboratories', code: 'DEPT-ICT', plannedAmount: 450000, actualAmount: 318000 },
  { id: 'BUD-05', department: 'Administration', code: 'DEPT-ADM', plannedAmount: 540000, actualAmount: 389500 },
];

export const INITIAL_EXPENSES = [
  { id: 'EXP-089', voucherNo: 'PV-2026-0312', date: '2026-12-22', department: 'Administration', category: 'Utilities', vendor: 'Ethiopian Electric Utility', description: 'Main Campus & Lab Wing Electricity', amount: 42850, status: 'disbursed', approvedBy: 'Selamawit Tadesse', source: 'manual' },
  { id: 'EXP-088', voucherNo: 'PV-2026-0311', date: '2026-12-20', department: 'Transport', category: 'Fuel', vendor: 'NOC Fleet Ethiopia', description: '14 School Buses — December Fuel Cycle', amount: 168400, status: 'disbursed', approvedBy: 'Selamawit Tadesse', source: 'manual' },
  { id: 'EXP-087', voucherNo: 'PV-2026-0310', date: '2026-12-17', department: 'Academics', category: 'Supplies', vendor: 'Addis Stationery PLC', description: 'Exam Printing Paper & Toner Cartridges', amount: 64200, status: 'disbursed', approvedBy: 'Selamawit Tadesse', source: 'manual' },
  { id: 'PR-041',  voucherNo: 'PENDING',      date: '2026-12-24', department: 'ICT & Laboratories', category: 'ICT & Lab', vendor: 'Addis Science Supply PLC', description: 'Digital Microscopes (x6) & Glassware', amount: 84500, status: 'pending', approvedBy: null, source: 'manual' },
  { id: 'PR-042',  voucherNo: 'PENDING',      date: '2026-12-24', department: 'Transport', category: 'Maintenance', vendor: 'Hossana Auto Service', description: 'Bus #04 Brake Pads & Tire Set', amount: 52000, status: 'pending', approvedBy: null, source: 'manual' },
  { id: 'PR-043',  voucherNo: 'PENDING',      date: '2026-12-23', department: 'Maintenance', category: 'Repair', vendor: 'Central Plumbing Co.', description: 'Emergency Pipe Replacement — Block B', amount: 18500, status: 'pending', approvedBy: null, source: 'manual' },
];

export const INITIAL_PAYMENT_PLANS = [
  {
    id: 'PP-001',
    invoiceNo: 'INV-2026-00413',
    studentName: 'Dawit Tadesse',
    totalDue: 14500,
    status: 'active',
    installments: [
      { label: 'Installment 1', dueDate: '2027-01-10', amount: 7250, paid: false },
      { label: 'Installment 2', dueDate: '2027-02-10', amount: 7250, paid: false },
    ],
  },
];

export const INITIAL_REFUNDS = [
  { id: 'CRN-2026-018', invoiceNo: 'INV-2026-00394', studentName: 'Samson Gebremedhin', type: 'refund', amount: 3800, method: 'Bank Transfer', reason: 'Transport Cancellation', status: 'approved', requestedBy: 'Abebe Kebede', approvedBy: 'Selamawit Tadesse', date: '2026-12-14' },
  { id: 'CMN-2026-019', invoiceNo: 'INV-2026-00412', studentName: 'Hanna Mekonnen', type: 'credit_memo', amount: 1200, method: 'Account Credit', reason: 'Overcharged Lab Item Adjustment', status: 'pending', requestedBy: 'Abebe Kebede', approvedBy: null, date: '2026-12-24' },
];

export const INITIAL_AUDIT_LOGS = [
  { id: 1, timestamp: '2026-12-25 10:14', actor: 'Tigist Alemu', role: 'cashier', action: 'payment.recorded', entity: 'INV-2026-00411', summary: 'Recorded 25,800.00 ETB via Telebirr (RCPT-2026-00124). Balance 25,800.00 -> 0.00.' },
  { id: 2, timestamp: '2026-12-25 09:42', actor: 'Tigist Alemu', role: 'cashier', action: 'payment.recorded', entity: 'INV-2026-00412', summary: 'Recorded partial payment 12,000.00 ETB via CBE Birr (RCPT-2026-00123).' },
  { id: 3, timestamp: '2026-12-24 16:05', actor: 'Abebe Kebede', role: 'accountant', action: 'adjustment.requested', entity: 'CMN-2026-019', summary: 'Requested credit memo of 1,200.00 ETB on INV-2026-00412 pending Director approval.' },
  { id: 4, timestamp: '2026-12-22 14:20', actor: 'Selamawit Tadesse', role: 'finance_director', action: 'expense.approved', entity: 'EXP-089', summary: 'Approved Utilities voucher PV-2026-0312 (42,850.00 ETB).' },
];

export const INITIAL_CASHFLOW = [
  { month: 'Sep', income: 1840000, expenses: 690000 },
  { month: 'Oct', income: 1420000, expenses: 745000 },
  { month: 'Nov', income: 1185000, expenses: 682000 },
  { month: 'Dec', income: 1290000, expenses: 710000 },
  { month: 'Jan*', income: 1620000, expenses: 680000 },
  { month: 'Feb*', income: 1250000, expenses: 660000 },
];
