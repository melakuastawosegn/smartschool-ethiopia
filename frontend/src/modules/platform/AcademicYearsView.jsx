import React, { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Calendar } from 'lucide-react';
import { platformApi } from '../../api/financeApi';
import { formatDualDate } from '../../utils/ethiopianCalendar';

export default function AcademicYearsView() {
  const { i18n, t } = useTranslation();
  const [years, setYears] = useState([]);
  const [holidays, setHolidays] = useState([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;
    Promise.all([platformApi.academicYears(), platformApi.holidays()])
      .then(([yRes, hRes]) => {
        if (!active) return;
        setYears(yRes.data || []);
        setHolidays(hRes.data || []);
      })
      .catch((err) => active && setError(err.message))
      .finally(() => active && setLoading(false));
    return () => { active = false; };
  }, []);

  if (loading) return <div className="card"><div className="card__body">{t('app.loading')}</div></div>;
  if (error) return <div className="banner banner--danger">{error}</div>;

  return (
    <div className="stack-lg">
      <div className="card">
        <div className="card__header">
          <div>
            <h2 className="card__title">{t('nav.academicYears')}</h2>
            <p className="card__subtitle">Gregorian &amp; Ethiopian dual-calendar reference dates (G1 plt_academic_years)</p>
          </div>
          <Calendar size={18} color="var(--color-forest-green)" />
        </div>
        <div className="card__body table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Year</th>
                <th>Ethiopian</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Terms</th>
              </tr>
            </thead>
            <tbody>
              {years.map((y) => (
                <tr key={y.id}>
                  <td><strong>{y.name}</strong></td>
                  <td>{y.ethiopian_year || '—'}</td>
                  <td>{formatDualDate(y.start_date, i18n.language)}</td>
                  <td>{formatDualDate(y.end_date, i18n.language)}</td>
                  <td><span className={`pill ${y.is_active ? 'pill--success' : 'pill--neutral'}`}>{y.status}</span></td>
                  <td>{(y.terms || []).map((tm) => tm.name).join(', ')}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      <div className="card">
        <div className="card__header">
          <h3 className="card__title">School Holidays</h3>
        </div>
        <div className="card__body table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Holiday</th>
                <th>Gregorian / Ethiopian Date</th>
                <th>Calendar</th>
              </tr>
            </thead>
            <tbody>
              {holidays.map((h) => (
                <tr key={h.id}>
                  <td><strong>{h.title}</strong></td>
                  <td>{formatDualDate(h.holiday_date, i18n.language)}</td>
                  <td><span className="pill pill--info">{h.calendar}</span></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
