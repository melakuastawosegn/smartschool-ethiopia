import React from 'react';
import { CheckCircle2, Clock, AlertCircle, Circle, Ban, FileText } from 'lucide-react';

const STATUS_MAP = {
  paid:           { cls: 'pill--success', icon: CheckCircle2, label: 'Paid' },
  active:         { cls: 'pill--success', icon: CheckCircle2, label: 'Active' },
  approved:       { cls: 'pill--success', icon: CheckCircle2, label: 'Approved' },
  disbursed:      { cls: 'pill--success', icon: CheckCircle2, label: 'Disbursed' },
  reconciled:     { cls: 'pill--success', icon: CheckCircle2, label: 'Reconciled' },
  issued:         { cls: 'pill--info',    icon: FileText,     label: 'Issued' },
  partially_paid: { cls: 'pill--warning', icon: Clock,        label: 'Partially Paid' },
  partial:        { cls: 'pill--warning', icon: Clock,        label: 'Partially Paid' },
  pending:        { cls: 'pill--warning', icon: Clock,        label: 'Pending' },
  warning:        { cls: 'pill--warning', icon: Clock,        label: 'Warning (>=80%)' },
  overdue:        { cls: 'pill--danger',  icon: AlertCircle,  label: 'Overdue' },
  rejected:       { cls: 'pill--danger',  icon: AlertCircle,  label: 'Rejected' },
  exceeded:       { cls: 'pill--danger',  icon: AlertCircle,  label: 'Limit Reached' },
  voided:         { cls: 'pill--neutral', icon: Ban,          label: 'Voided' },
  draft:          { cls: 'pill--neutral', icon: Circle,       label: 'Draft' },
  archived:       { cls: 'pill--neutral', icon: Circle,       label: 'Archived' },
};

export default function StatusPill({ status, label }) {
  const key = String(status || '').toLowerCase();
  const cfg = STATUS_MAP[key] || { cls: 'pill--neutral', icon: Circle, label: status || 'Unknown' };
  const Icon = cfg.icon;
  return (
    <span className={`pill ${cfg.cls}`}>
      <Icon size={12} strokeWidth={2.3} />
      <span>{label || cfg.label}</span>
    </span>
  );
}
