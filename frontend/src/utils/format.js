/**
 * Formatting helpers — strict ETB two-decimal display and CSV export.
 */
export function formatETB(value) {
  const num = Number(value) || 0;
  return `${num.toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })} ETB`;
}

export function formatCompactETB(value) {
  const num = Number(value) || 0;
  if (Math.abs(num) >= 1_000_000) return `${(num / 1_000_000).toFixed(2)}M ETB`;
  if (Math.abs(num) >= 1_000) return `${(num / 1_000).toFixed(1)}K ETB`;
  return formatETB(num);
}

export function todayISO() {
  return new Date().toISOString().slice(0, 10);
}

export function nowDisplay() {
  return new Date().toLocaleString('en-US', {
    month: 'short',
    day: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function daysOverdueFrom(dueDate, balanceDue) {
  if ((Number(balanceDue) || 0) <= 0) return 0;
  const due = new Date(`${dueDate}T00:00:00`);
  const now = new Date();
  const diff = Math.floor((now - due) / (1000 * 60 * 60 * 24));
  return diff > 0 ? diff : 0;
}

export function agingBucket(days) {
  if (days <= 0) return 'Current';
  if (days <= 30) return '1–30 Days';
  if (days <= 60) return '31–60 Days';
  if (days <= 90) return '61–90 Days';
  return '90+ Days';
}

export function downloadCSV(filename, headers, rows) {
  const escape = (val) => {
    const str = String(val ?? '');
    return /[",\n]/.test(str) ? `"${str.replace(/"/g, '""')}"` : str;
  };
  const csv = [
    headers.map(escape).join(','),
    ...rows.map((r) => r.map(escape).join(',')),
  ].join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
}
